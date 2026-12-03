<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Division;
use App\Models\Team;
use App\Http\Requests\UserRequest;
use App\Helpers\ScopeHelper;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Helpers\FileUploadHelper;

class UserController extends Controller
{
    private function formatUserResponse(User $user, ?User $authUser = null): array
    {
        $certs = $user->certifications->map(function($c) {
            return [
                'id'          => $c->id,
                'name'        => $c->name,
                'file_path'   => $c->file_path,
                'status'      => $c->status,
                'uploaded_at' => $c->uploaded_at ? $c->uploaded_at->format('d M Y H:i') : ($c->created_at ? $c->created_at->format('d M Y H:i') : '-'),
                'is_pdf'      => str_ends_with(strtolower($c->file_path), '.pdf'),
            ];
        })->values()->toArray();

        $totalCerts = count($certs);
        $pendingCount = collect($certs)->where('status', 'pending')->count();
        $approvedCount = collect($certs)->where('status', 'approved')->count();

        $overallStatus = 'none';
        if ($totalCerts > 0) {
            if ($pendingCount > 0) {
                $overallStatus = 'pending';
            } elseif ($approvedCount > 0) {
                $overallStatus = 'approved';
            } else {
                $overallStatus = 'rejected';
            }
        }

        $canManage = $authUser ? ScopeHelper::canManageUser($authUser, $user) : false;
        $rawStatus = trim((string) ($user->status ?? ''));
        $normalizedStatus = strcasecmp($rawStatus, 'Active') === 0 ? 'Active' : 'Inactive';

        return [
            'id'                        => $user->id,
            'name'                      => $user->name,
            'email'                     => $user->email,
            'phone'                     => $user->phone,
            'position'                  => $user->position,
            'status'                    => $normalizedStatus,
            'level'                     => $user->level,
            'division_id'               => $user->division_id,
            'division_name'             => $user->division?->name ?? '-',
            'team_id'                   => $user->team_id,
            'team_name'                 => $user->team?->name ?? '-',
            'role_name'                 => $user->getRoleNames()->first() ?? 'Tidak Ada Role',
            'roles'                     => $user->getRoleNames()->toArray(),
            'certifications'            => $certs,
            'certifications_count'      => $totalCerts,
            'pending_certs_count'       => $pendingCount,
            'approved_certs_count'      => $approvedCount,
            'certification_status'      => $overallStatus,
            'has_certification'         => $totalCerts > 0,
            'can_manage'                => $canManage,
            'is_self'                   => $authUser ? ($authUser->id === $user->id) : false,
        ];
    }


    public function index()
    {
        $authUser  = auth()->user();
        abort_unless(ScopeHelper::isExecutive($authUser), 403, 'Akses terbatas: Hanya Head of Division dan Director yang memiliki akses ke Manajemen Pengguna.');

        $scopeIds  = ScopeHelper::getScopeUserIds($authUser);

        // Load users sesuai scope role yang login
        $query = User::with(['roles', 'certifications', 'division', 'team']);

        if ($scopeIds !== null) {
            // Non-global (Team Leader): filter user berdasarkan divisi/tim
            $query->whereIn('id', $scopeIds);
        }

        $users = $query->get()->map(function($user) use ($authUser) {
            return $this->formatUserResponse($user, $authUser);
        });

        // Ambil role filter dan role yang boleh dibuat sesuai hierarki wewenang
        $filterableRoles = ScopeHelper::getFilterableRoles($authUser);
        $creatableRoles  = ScopeHelper::getCreatableRoles($authUser);

        // Pembatasan Divisi: Jika Team Leader teknis, kunci hanya ke divisinya sendiri
        if (ScopeHelper::isTeamLeader($authUser) && $authUser->division_id) {
            $divisions = Division::where('id', $authUser->division_id)->get();
            $teams     = Team::where('division_id', $authUser->division_id)->orderBy('name')->get();
        } else {
            $divisions = Division::orderBy('name')->get();
            $teams     = Team::with('division')->orderBy('name')->get();
        }

        $isGlobal = ScopeHelper::isGlobal($authUser);
        $userDivisionId = $authUser->division_id;

        return view('users.index', compact('users', 'filterableRoles', 'creatableRoles', 'divisions', 'teams', 'isGlobal', 'userDivisionId'));
    }


    public function store(UserRequest $request)
    {
        $authUser = auth()->user();
        abort_unless(ScopeHelper::isExecutive($authUser), 403, 'Akses terbatas: Hanya Head of Division dan Director yang memiliki izin menambah pengguna.');

        $creatableRoles = ScopeHelper::getCreatableRoles($authUser);
        if (!in_array($request->role, $creatableRoles)) {
            if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
                return response()->json(['message' => 'Anda tidak memiliki wewenang untuk menetapkan role ' . $request->role], 403);
            }
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki wewenang untuk menetapkan role ' . $request->role);
        }

        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        // Jika Team Leader teknis, otomatis kunci penempatan ke divisinya sendiri
        if (ScopeHelper::isTeamLeader($authUser) && $authUser->division_id) {
            $data['division_id'] = $authUser->division_id;
        }

        // Otomatis tentukan jabatan / posisi jika tidak diisi manual
        if (empty($data['position'])) {
            $division = Division::find($data['division_id'] ?? null);
            $divName = $division ? str_replace('Divisi ', '', $division->name) : '';
            if ($data['role'] === 'Engineer') {
                $data['position'] = trim(($data['level'] ?? '') . ' ' . $divName . ' Engineer');
            } elseif ($data['role'] === 'Team Leader') {
                $data['position'] = trim($divName . ' Leader');
            } else {
                $data['position'] = $data['role'];
            }
        }
        
        if ($request->hasFile('certification_file')) {
            $file = $request->file('certification_file');
            $ext = strtolower($file->getClientOriginalExtension());
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                $fileName = time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $ext;
                
                $destPublic = public_path('storage/certifications');
                if (!file_exists($destPublic)) @mkdir($destPublic, 0755, true);

                $destAppPublic = storage_path('app/public/certifications');
                if (!file_exists($destAppPublic)) @mkdir($destAppPublic, 0755, true);

                $file->move($destPublic, $fileName);
                @copy($destPublic . '/' . $fileName, $destAppPublic . '/' . $fileName);

                $destPublicHtml = base_path('../public_html/storage/certifications');
                if (is_dir(base_path('../public_html'))) {
                    if (!file_exists($destPublicHtml)) @mkdir($destPublicHtml, 0755, true);
                    @copy($destPublic . '/' . $fileName, $destPublicHtml . '/' . $fileName);
                }

                $data['certification_file'] = 'certifications/' . $fileName;
                $data['certification_status'] = 'pending';
                $data['certification_uploaded_at'] = now();
            }
        }

        $user = User::create($data);
        $user->assignRole($data['role']);
        
        if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
            return response()->json($this->formatUserResponse($user, $authUser));
        }

        return redirect()->route('users.index')
            ->with('success', 'User berhasil ditambahkan!');
    }

    public function update(UserRequest $request, User $user)
    {
        $authUser = auth()->user();
        if (!ScopeHelper::canManageUser($authUser, $user)) {
            if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
                return response()->json(['message' => 'Anda tidak memiliki wewenang untuk mengubah data user ini.'], 403);
            }
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki wewenang untuk mengubah data user ini.');
        }

        $data = $request->validated();

        if (isset($data['role'])) {
            $creatableRoles = ScopeHelper::getCreatableRoles($authUser);
            if (!in_array($data['role'], $creatableRoles)) {
                if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
                    return response()->json(['message' => 'Anda tidak berhak menetapkan role ' . $data['role']], 403);
                }
                return redirect()->route('users.index')->with('error', 'Anda tidak berhak menetapkan role ' . $data['role']);
            }
        }
        
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if ($request->hasFile('certification_file')) {
            if ($user->certification_file) {
                $oldPath1 = public_path('storage/' . $user->certification_file);
                $oldPath2 = storage_path('app/public/' . $user->certification_file);
                $oldPath3 = base_path('../public_html/storage/' . $user->certification_file);

                foreach ([$oldPath1, $oldPath2, $oldPath3] as $oldPath) {
                    if (file_exists($oldPath) && is_file($oldPath)) @unlink($oldPath);
                }
            }

            $file = $request->file('certification_file');
            $ext = strtolower($file->getClientOriginalExtension());
            if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'])) {
                $fileName = time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $ext;
                
                $destPublic = public_path('storage/certifications');
                if (!file_exists($destPublic)) @mkdir($destPublic, 0755, true);

                $destAppPublic = storage_path('app/public/certifications');
                if (!file_exists($destAppPublic)) @mkdir($destAppPublic, 0755, true);

                $file->move($destPublic, $fileName);
                @copy($destPublic . '/' . $fileName, $destAppPublic . '/' . $fileName);

                $destPublicHtml = base_path('../public_html/storage/certifications');
                if (is_dir(base_path('../public_html'))) {
                    if (!file_exists($destPublicHtml)) @mkdir($destPublicHtml, 0755, true);
                    @copy($destPublic . '/' . $fileName, $destPublicHtml . '/' . $fileName);
                }

                $data['certification_file'] = 'certifications/' . $fileName;
                $data['certification_status'] = 'pending';
                $data['certification_uploaded_at'] = now();
            }
        }
        
        $user->update($data);
        if (isset($data['role'])) {
            $user->syncRoles([$data['role']]);
        }
        
        if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
            return response()->json($this->formatUserResponse($user, $authUser));
        }

        return redirect()->route('users.index')
            ->with('success', 'User berhasil diperbarui!');
    }

    public function destroy(User $user)
    {
        $authUser = auth()->user();
        if (!ScopeHelper::canManageUser($authUser, $user)) {
            if (request()->wantsJson() || request()->isJson() || request()->ajax()) {
                return response()->json(['error' => 'Anda tidak memiliki wewenang untuk menghapus akun ini.'], 403);
            }
            return redirect()->route('users.index')->with('error', 'Anda tidak memiliki wewenang untuk menghapus akun ini.');
        }

        if ($user->id === auth()->id()) {
            if (request()->wantsJson() || request()->isJson() || request()->ajax()) {
                return response()->json(['error' => 'Anda tidak dapat menghapus akun sendiri!'], 403);
            }
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun sendiri!');
        }
        
        $user->delete();

        if (request()->wantsJson() || request()->isJson() || request()->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('users.index')
            ->with('success', 'User berhasil dihapus!');
    }

    public function toggleStatus(User $user)
    {
        $authUser = auth()->user();
        if (!ScopeHelper::canManageUser($authUser, $user)) {
            return response()->json(['error' => 'Anda tidak memiliki wewenang untuk mengubah status akun ini.'], 403);
        }

        if ($user->id === auth()->id()) {
            return response()->json([
                'error' => 'Anda tidak dapat mengubah status akun sendiri!'
            ], 403);
        }

        $user->status = $user->status === 'Active' ? 'Inactive' : 'Active';
        $user->save();

        return response()->json([
            'success' => true,
            'status'  => $user->status,
            'message' => 'Status user berhasil diubah menjadi ' . $user->status,
            'user'    => $this->formatUserResponse($user, $authUser)
        ]);
    }

    public function approveCertification(Request $request, $id)
    {
        $authUser = auth()->user();
        if (!$authUser->hasAnyRole(['Group Leader', 'Lead Divisi', 'Team Leader', 'Lead Maintenance', 'Lead Engineer', 'Direktur', 'HD / Direktur'])) {
            return response()->json([
                'error' => 'Anda tidak memiliki wewenang untuk memverifikasi sertifikasi.'
            ], 403);
        }

        $certification = \App\Models\Certification::find($id);
        if (!$certification) {
            // Fallback: cek jika $id adalah User ID
            $user = User::find($id);
            if ($user) {
                $user->certification_status = 'approved';
                $user->save();
                \App\Models\Certification::where('user_id', $user->id)->update(['status' => 'approved']);
                $user->load(['roles', 'certifications']);

                return response()->json([
                    'success' => true,
                    'message' => 'Sertifikasi berhasil disetujui.',
                    'user'    => $this->formatUserResponse($user),
                ]);
            }
            return response()->json(['error' => 'Data sertifikasi tidak ditemukan.'], 404);
        }

        $certification->status = 'approved';
        $certification->save();

        $user = $certification->user;
        if ($user) {
            $user->certification_status = 'approved';
            $user->save();
            $user->load(['roles', 'certifications']);

            \App\Models\Notification::create([
                'user_id' => $user->id,
                'title'   => 'Sertifikasi Disetujui',
                'message' => 'Selamat! Sertifikasi "' . $certification->name . '" telah diverifikasi dan disetujui oleh ' . $authUser->name . '.',
                'url'     => route('profile.show'),
                'is_read' => false,
            ]);
        }

        return response()->json([
            'success'       => true,
            'message'       => 'Sertifikasi "' . $certification->name . '" berhasil disetujui.',
            'certification' => [
                'id'     => $certification->id,
                'status' => $certification->status,
            ],
            'user'          => $this->formatUserResponse($user),
        ]);
    }

    public function rejectCertification(Request $request, $id)
    {
        $authUser = auth()->user();
        if (!$authUser->hasAnyRole(['Group Leader', 'Lead Divisi', 'Team Leader', 'Lead Maintenance', 'Lead Engineer', 'Direktur', 'HD / Direktur'])) {
            return response()->json([
                'error' => 'Anda tidak memiliki wewenang untuk memverifikasi sertifikasi.'
            ], 403);
        }

        $certification = \App\Models\Certification::find($id);
        if (!$certification) {
            // Fallback: cek jika $id adalah User ID
            $user = User::find($id);
            if ($user) {
                // Hapus semua sertifikat pending milik user
                $certs = \App\Models\Certification::where('user_id', $user->id)->get();
                foreach ($certs as $c) {
                    if ($c->file_path) {
                        FileUploadHelper::delete($c->file_path);
                    }
                    $c->delete();
                }

                $user->certification_status = null;
                $user->certification_file = null;
                $user->save();
                $user->load(['roles', 'certifications']);

                \App\Models\Notification::create([
                    'user_id' => $user->id,
                    'title'   => 'Sertifikasi Ditolak',
                    'message' => 'Pengajuan sertifikasi Anda tidak disetujui / ditolak oleh ' . $authUser->name . '.',
                    'url'     => route('profile.show'),
                    'is_read' => false,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Sertifikasi berhasil ditolak dan dihapus.',
                    'user'    => $this->formatUserResponse($user),
                ]);
            }
            return response()->json(['error' => 'Data sertifikasi tidak ditemukan.'], 404);
        }

        $user = $certification->user;
        $certName = $certification->name;

        // Hapus file fisik jika ada
        if ($certification->file_path) {
            FileUploadHelper::delete($certification->file_path);
        }

        // Hapus record sertifikasi dari database
        $certification->delete();

        if ($user) {
            $hasOtherApproved = \App\Models\Certification::where('user_id', $user->id)->where('status', 'approved')->exists();
            $hasOtherPending = \App\Models\Certification::where('user_id', $user->id)->where('status', 'pending')->exists();
            $user->certification_status = $hasOtherApproved ? 'approved' : ($hasOtherPending ? 'pending' : null);
            $user->save();
            $user->load(['roles', 'certifications']);

            \App\Models\Notification::create([
                'user_id' => $user->id,
                'title'   => 'Sertifikasi Ditolak',
                'message' => 'Pengajuan sertifikasi "' . $certName . '" tidak disetujui / ditolak oleh ' . $authUser->name . '.',
                'url'     => route('profile.show'),
                'is_read' => false,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sertifikasi "' . $certName . '" ditolak dan dihapus.',
            'user'    => $this->formatUserResponse($user),
        ]);
    }
}