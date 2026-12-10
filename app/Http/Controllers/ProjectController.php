<?php
// app/Http/Controllers/ProjectController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\User;
use App\Models\Task;
use App\Http\Requests\ProjectRequest;
use App\Helpers\FileUploadHelper;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user         = auth()->user();
        if ($user && ($user->hasAnyRole(['Sales', 'Account Manager', 'Presales', 'Pre-Sales', 'Solution Architect', 'Solutions Architect', 'SA', 'BDM', 'BusDev', 'Business Development']) || \App\Helpers\ScopeHelper::isExecutive($user) || str_contains(strtolower($user->name ?? ''), 'nabylla') || str_contains(strtolower($user->name ?? ''), 'raiza'))) {
            return redirect()->route('sales.pipeline.index');
        }

        $isSusanto    = str_contains(strtolower($user->name ?? ''), 'susanto') || $user->hasAnyRole(['Division Head', 'Head Divisi', 'Group Leader', 'HD / Direktur', 'Group Leader Delivery & Operation', 'Group Leader Commercial & Solution']);
        $isHariyadi   = str_contains(strtolower($user->name ?? ''), 'hariyadi') || $user->hasAnyRole(['Director', 'Direktur', 'HD / Direktur']);
        $isExecutive  = $isSusanto || $isHariyadi || \App\Helpers\ScopeHelper::isExecutive($user) || \App\Helpers\ScopeHelper::isGroupLeader($user);

        $isLead       = \App\Helpers\ScopeHelper::isManagerial($user);
        $isDirektur   = $user->hasAnyRole(['Director', 'Direktur', 'HD / Direktur']) || $isHariyadi;
        $isSupervisor = \App\Helpers\ScopeHelper::isGroupLeader($user) || $isSusanto;
        $isSales      = $user->hasAnyRole(['Sales', 'BusDev', 'Account Manager', 'BDM']);
        $isPmo        = $user->hasAnyRole(['PMO', 'Project Manager']);

        // Redirect PMO / Project Manager ke Pusat Kendali Portofolio & Serah Terima Proyek PMO
        if ($isPmo) {
            return redirect()->route('pmo.implementations.index');
        }

        // Proyek dibuat oleh Sales / Commercial, PMO fokus pada serah terima & governance
        $canCreate       = !$isExecutive && !$isPmo && (\App\Helpers\ScopeHelper::canCreateProjects($user) || $isSales);
        $canDelete       = $isExecutive || $isSales || ($user && $user->hasAnyRole(['Super Admin', 'Admin', 'PMO', 'Project Manager']));
        $canManage       = !$isExecutive && (\App\Helpers\ScopeHelper::isManagerial($user) || $isSales);
        $canEditProgress = !$isExecutive && (\App\Helpers\ScopeHelper::isTeamLeader($user) || \App\Helpers\ScopeHelper::isManagerial($user));
        $scopeIds        = \App\Helpers\ScopeHelper::getScopeUserIds($user);

        $projectRelations = ['tasks.engineer:id,name', 'creator:id,name', 'division:id,name', 'pm:id,name', 'msAcceptedBy:id,name'];
        if (\Illuminate\Support\Facades\Schema::hasTable('managed_service_pm_cycles')) {
            $projectRelations[] = 'pmCycles.assignedEngineer:id,name';
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('managed_service_tickets')) {
            $projectRelations[] = 'managedServiceTickets.assignedEngineer:id,name';
        }
        $baseQuery = Project::with($projectRelations)
            ->whereNotIn('name', [
                'DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti',
                'SLA aa', 'SLA a', 'Layanan SLA & Maintenance Support', 'Cisco Training', 'Internal / Umum'
            ])
            ->where(function($q) {
                $q->whereNull('client')->orWhere('client', '!=', 'Internal / Umum');
            })
            ->where(function($q) {
                $q->whereNull('project_type')->orWhere('project_type', '!=', 'Meeting / Internal');
            });

        // JIKA USER ADALAH DIREKTUR / DIVISION HEAD (HARIYADI & SUSANTO): HANYA TAMPILKAN PROYEK SALES (PUTUS DARI ENGINEER / MAINTENANCE)
        if ($isExecutive) {
            $validSalesNames = ['Raiza', 'Nabylla Berlianita', 'Nabylla', 'raiza', 'nabylla'];
            $baseQuery->whereNotIn('name', ['DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti'])
                ->where('client', '!=', 'Internal / Umum')
                ->where('name', 'not like', '%Preventive Maintenance%')
                ->where('name', 'not like', '%Corrective Maintenance%')
                ->where('name', 'not like', '%SLA%')
                ->where('name', 'not like', '%Training%')
                ->where('name', 'not like', '%Meeting%')
                ->where('name', 'not like', '%On Going Project%')
                ->where('name', 'not like', '%Closed Project%')
                ->where(function($q) use ($validSalesNames) {
                    $q->whereIn('sales_name', $validSalesNames)
                      ->orWhere('sales_name', 'like', '%Raiza%')
                      ->orWhere('sales_name', 'like', '%Nabylla%')
                      ->orWhereHas('creator', function($c) {
                          $c->where('name', 'like', '%Raiza%')
                            ->orWhere('name', 'like', '%Nabylla%')
                            ->orWhere('email', 'like', '%raiza%')
                            ->orWhere('email', 'like', '%nabylla%');
                      });
                })
                ->where(function ($sn) {
                    $sn->where('sales_name', 'not like', '%Sales Team%')
                       ->where('sales_name', 'not like', '%Via%')
                       ->where('sales_name', 'not like', '%Widodo%')
                       ->where('sales_name', 'not like', '%widodo%')
                       ->where('sales_name', 'not like', '%Donny%')
                       ->where('sales_name', 'not like', '%donny%')
                       ->where('sales_name', 'not like', '%Dony%')
                       ->where('sales_name', 'not like', '%dony%')
                       ->where('sales_name', 'not like', '%Erie%')
                       ->where('sales_name', 'not like', '%Hendry%')
                       ->where('sales_name', 'not like', '%Nelvia%')
                       ->where('sales_name', 'not like', '%Ribka%')
                       ->where('sales_name', 'not like', '%Sabar%')
                       ->where('sales_name', 'not like', '%Antonius%')
                       ->where('sales_name', 'not like', '%antonius%')
                       ->where('sales_name', 'not like', '%Nugraha%')
                       ->where('sales_name', 'not like', '%nugraha%');
                })
                ->whereDoesntHave('creator', function($c) {
                    $c->where('name', 'like', '%Widodo%')
                      ->orWhere('name', 'like', '%widodo%')
                      ->orWhere('name', 'like', '%Donny%')
                      ->orWhere('name', 'like', '%donny%')
                      ->orWhere('name', 'like', '%Dony%')
                      ->orWhere('name', 'like', '%dony%')
                      ->orWhere('name', 'like', '%Antonius%')
                      ->orWhere('name', 'like', '%antonius%')
                      ->orWhere('name', 'like', '%Nugraha%')
                      ->orWhere('name', 'like', '%nugraha%')
                      ->orWhereHas('roles', function($r) {
                          $r->whereIn('name', ['Engineer', 'Field Engineer', 'Lead Maintenance', 'Maintenance', 'Lead Engineer', 'Network Engineer', 'Security Engineer', 'Managed Service', 'Team Leader Engineering', 'Team Leader', 'Lead Divisi', 'BDM', 'BusDev', 'Business Development']);
                      });
                });
        } elseif (!$isSales && !$isDirektur && !$isSupervisor) {
            // Jangan tampilkan project Draft sales ke Lead Engineer / Engineer biasa
            $baseQuery->whereNotIn('status', ['Draft', 'draft'])
                      ->where('stage', '!=', 'Draft');
        }

        if ($request->filled('status')) {
            $baseQuery->where(function($q) use ($request) {
                $q->where('status', $request->status)
                  ->orWhere('stage', $request->status);
            });
        }

        if ($isExecutive || $isSales || $isPmo) {
            // Direktur, Group Leader, Sales, PMO: Memantau seluruh portofolio proyek yang relevan
            $projects = $baseQuery->latest()->get();
        } elseif (\App\Helpers\ScopeHelper::isTeamLeader($user)) {
            // Team Leader / Lead Engineer (Network, Security, Maintenance):
            // Sinkron 100% dengan daftar proyek aktif pada Dashboard Lead Engineer (Implementasi PMO & Managed Service)
            $teamUserIds = \App\Helpers\ScopeHelper::getScopeUserIds($user) ?? [];
            $projectIdsWithTeamTasks = !empty($teamUserIds)
                ? \App\Models\Task::whereIn('engineer_id', $teamUserIds)->pluck('project_id')->filter()->unique()
                : collect();

            $divisionId = $user->division_id;
            $projects = $baseQuery
                ->where(function($q) use ($user, $divisionId, $projectIdsWithTeamTasks, $teamUserIds) {
                    if ($projectIdsWithTeamTasks->isNotEmpty()) {
                        $q->whereIn('id', $projectIdsWithTeamTasks);
                    }
                    if ($divisionId) {
                        $q->orWhere('division_id', $divisionId)
                          ->orWhere('division_id', 4)
                          ->orWhereNull('division_id');
                        $divName = $user->division?->name ?? '';
                        if (stripos($divName, 'network') !== false) {
                            $q->orWhere('handover_data', 'like', '%Tim Network%');
                        } elseif (stripos($divName, 'security') !== false) {
                            $q->orWhere('handover_data', 'like', '%Tim Security%');
                        }
                    }
                    $q->orWhere('created_by', $user->id);
                    if (!empty($teamUserIds)) {
                        $q->orWhereHas('tasks', fn($tq) => $tq->whereIn('engineer_id', $teamUserIds));
                    }
                    $q->orWhere('handover_target', 'managed_service')
                      ->orWhere('stage', 'Operate')
                      ->orWhere('ms_handover_status', 'Accepted')
                      ->orWhere('project_type', 'like', '%Managed Service%')
                      ->orWhere('project_type', 'like', '%Maintenance%');
                })
                ->latest('updated_at')
                ->get()
                ->filter(function($p) {
                    return in_array($p->handover_status, ['Approved', 'Conditional'])
                        || in_array(strtolower($p->stage ?? ''), ['deliver', 'execution', 'closing', 'completed', 'operate'])
                        || in_array(strtolower($p->status ?? ''), ['in progress', 'on progress', 'active'])
                        || ($p->handover_target === 'managed_service' && in_array($p->ms_handover_status, ['Accepted', 'Approved']))
                        || in_array($p->ms_handover_status, ['Accepted', 'Approved']);
                })
                ->values();
        } elseif ($isLead) {
            $projects = $baseQuery->latest()->get();
        } else {
            // Field Engineer non-lead: Hanya melihat project dan task yang ditugaskan Lead kepadanya
            $hasTaskUser = \Illuminate\Support\Facades\Schema::hasTable('task_user');
            $projectIds = \App\Models\Task::where(function($q) use ($user, $hasTaskUser) {
                    $q->where('engineer_id', $user->id);
                    if ($hasTaskUser) {
                        $q->orWhereHas('engineers', fn($sq) => $sq->where('users.id', $user->id));
                    }
                })
                ->pluck('project_id')
                ->filter()
                ->unique();
            $projects = $baseQuery
                ->whereIn('id', $projectIds)
                ->latest()
                ->get()
                ->each(function($proj) use ($user) {
                    // Batasi daftar task di project hanya milik engineer yang bersangkutan
                    $ownTasks = $proj->tasks->filter(function($t) use ($user) {
                        if ((int) $t->engineer_id === (int) $user->id) return true;
                        if ($t->relationLoaded('engineers') && $t->engineers->contains('id', $user->id)) return true;
                        return false;
                    })->values();
                    $proj->setRelation('tasks', $ownTasks);
                });
        }

        if ($isExecutive) {
            $isValidSalesProject = function($p) {
                $pName = strtolower($p->name ?? '');
                $sName = strtolower($p->sales_name ?? '');
                $cName = strtolower($p->creator->name ?? '');
                $blacklisted = ['widodo', 'pengadaaan', 'pengadaan', 'donny', 'dony', 'antonius', 'nugraha', 'sales team', 'via', 'erie', 'hendry', 'nelvia', 'ribka', 'sabar'];
                foreach ($blacklisted as $bl) {
                    if (str_contains($sName, $bl) || str_contains($cName, $bl) || str_contains($pName, 'pengadaaan')) {
                        return false;
                    }
                }
                return str_contains($sName, 'raiza') || str_contains($sName, 'nabylla') || str_contains($cName, 'raiza') || str_contains($cName, 'nabylla');
            };
            $projects = $projects->filter($isValidSalesProject)->values();
        }

        $assignableEngineers = $isLead ? \App\Helpers\ScopeHelper::getAssignableEngineers($user)->load('division') : collect();

        return view('projects.index', compact('projects', 'isLead', 'canManage', 'canCreate', 'canDelete', 'isDirektur', 'isSupervisor', 'canEditProgress', 'assignableEngineers'));
    }

    public function store(ProjectRequest $request)
    {
        $user = auth()->user();
        if (!\App\Helpers\ScopeHelper::canCreateProjects($user) && !$user->hasAnyRole(['PMO', 'Project Manager', 'Sales', 'Account Manager'])) {
            abort(403, 'Engineer tidak dapat membuat proyek baru secara manual. Proyek dikelola dan diserahkan oleh PMO / Project Manager.');
        }

        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['status'] = $data['status'] ?? 'Draft';
        if (auth()->user()->division_id) {
            $data['division_id'] = auth()->user()->division_id;
        }

        $project = Project::create($data);

        if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
            return response()->json($project->load(['tasks:id,project_id,progress,status']), 201);
        }

        return redirect()->route('projects.index')
            ->with('success', 'Project berhasil dibuat!');
    }

    public function update(ProjectRequest $request, Project $project)
    {
        $data = $request->validated();
        $project->update($data);

        // Jika status tidak diisi secara eksplisit oleh lead engineer, hitung ulang status berdasarkan tasks
        if (!$request->filled('status')) {
            $this->recalculateStatus($project);
        }

        if ($request->wantsJson() || $request->isJson() || $request->ajax()) {
            return response()->json($project->fresh()->load(['tasks:id,project_id,progress,status']));
        }

        return redirect()->route('projects.index')
            ->with('success', 'Project berhasil diperbarui!');
    }

    public function destroy(Project $project)
    {
        $user = auth()->user();
        $isCreator = $user && (
            $project->created_by == $user->id 
            || ($project->sales_name && str_contains(strtolower($project->sales_name), strtolower($user->name)))
            || ($project->pm_id && $project->pm_id == $user->id)
        );
        $canDelete = $isCreator 
            || \App\Helpers\ScopeHelper::isExecutive($user) 
            || \App\Helpers\ScopeHelper::canCreateProjects($user)
            || ($user && $user->hasAnyRole(['Super Admin', 'Admin', 'PMO', 'Project Manager']));

        abort_unless($canDelete, 403, 'Anda tidak memiliki hak akses untuk menghapus project.');

        try {
            // Cascade delete tasks, schedules, and documents
            $project->tasks()->delete();
            $project->schedules()->delete();
            if (\Illuminate\Support\Facades\Schema::hasTable('project_documents')) {
                \App\Models\ProjectDocument::where('project_id', $project->id)->delete();
            }
            $project->delete();

            if (request()->wantsJson() || request()->isJson() || request()->ajax()) {
                return response()->json(['message' => 'Project berhasil dihapus!'], 200);
            }

            return redirect()->route('sales.pipeline.index')
                ->with('success', 'Project berhasil dihapus!');
        } catch (\Exception $e) {
            if (request()->wantsJson() || request()->isJson() || request()->ajax()) {
                return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
            }
            return redirect()->route('sales.pipeline.index')
                ->with('error', 'Gagal menghapus project: ' . $e->getMessage());
        }
    }

    public function show(Project $project)
    {
        $relations = ['tasks.engineer', 'creator', 'division', 'pm', 'bdm'];
        if (\Illuminate\Support\Facades\Schema::hasTable('task_user')) {
            $relations[] = 'tasks.engineers';
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('project_documents')) {
            // Bersihkan placeholder dokumen kosong tanpa file
            \App\Models\ProjectDocument::where('project_id', $project->id)
                ->where(function($q) {
                    $q->whereNull('file_path')->orWhere('file_path', '');
                })->delete();

            $relations['projectDocuments'] = function ($q) {
                $q->whereNotNull('file_path')->where('file_path', '!=', '')->with(['uploader', 'verifier']);
            };
        }
        $project->load($relations);

        // Pembatasan hak akses untuk Engineer non-lead: hanya boleh melihat proyek & task yang ditugaskan ke dirinya sendiri
        $authUser = auth()->user();
        $isPrivilegedViewer = !$authUser
            || \App\Helpers\ScopeHelper::isGlobal($authUser)
            || \App\Helpers\ScopeHelper::isCommercial($authUser)
            || \App\Helpers\ScopeHelper::isPmo($authUser)
            || \App\Helpers\ScopeHelper::isTeamLeader($authUser)
            || \App\Helpers\ScopeHelper::isManagerial($authUser)
            || \App\Helpers\ScopeHelper::isMaintenance($authUser)
            || $authUser->hasAnyRole(['Super Admin', 'Admin', 'Tech.Develop', 'Tech Develop', 'CRO', 'Customer Relation Officer']);

        if (!$isPrivilegedViewer) {
            $ownTasks = $project->tasks->filter(function($t) use ($authUser) {
                if ((int) $t->engineer_id === (int) $authUser->id) return true;
                if ($t->relationLoaded('engineers') && $t->engineers->contains('id', $authUser->id)) return true;
                return false;
            })->values();

            if ($ownTasks->isEmpty() && (int) $project->created_by !== (int) $authUser->id) {
                abort(403, 'Anda hanya dapat mengakses proyek dan tugas yang ditugaskan kepada Anda.');
            }

            $project->setRelation('tasks', $ownTasks);
        }

        $documentFlow = [];
        if (request()->wantsJson() || request()->isJson() || request()->ajax()) {
            if (\Illuminate\Support\Facades\Schema::hasTable('project_documents')) {
                $documentFlow = \App\Services\ProjectDocumentFlowService::getProjectDocumentProgress($project);
            }
            return response()->json([
                'project' => $project,
                'document_flow' => $documentFlow,
                'all_users' => $allUsers ?? User::with('roles')->orderBy('name')->get(),
            ]);
        }

        $allUsers = User::with('roles')->orderBy('name')->get();
        $allClients = \App\Models\Client::orderBy('name')->get();

        return view('projects.show', compact('project', 'documentFlow', 'allUsers', 'allClients'));
    }

    /**
     * Update & Hubungkan Informasi Klien Proyek dengan Database Klien
     */
    public function updateClientInfo(Request $request, Project $project)
    {
        $validated = $request->validate([
            'client'                 => 'required|string|max:255',
            'client_department'      => 'nullable|string|max:255',
            'customer_pic_name'      => 'nullable|string|max:255',
            'customer_pic_business'  => 'nullable|string|max:255',
            'customer_pic_finance'   => 'nullable|string|max:255',
        ]);

        $clientRecord = \App\Models\Client::where('name', $validated['client'])
            ->orWhere('department', $validated['client'])
            ->first();

        if ($clientRecord) {
            $clientRecord->update([
                'department' => $validated['client_department'] ?: $clientRecord->department,
                'pic_name'   => $validated['customer_pic_name'] ?: $clientRecord->pic_name,
                'phone'      => $validated['customer_pic_business'] ?: $clientRecord->phone,
                'email'      => $validated['customer_pic_finance'] ?: $clientRecord->email,
            ]);
            $clientName = $clientRecord->name;
        } else {
            $newClient = \App\Models\Client::create([
                'name'        => $validated['client'],
                'department'  => $validated['client_department'] ?? null,
                'pic_name'    => $validated['customer_pic_name'] ?? null,
                'phone'       => $validated['customer_pic_business'] ?? null,
                'email'       => $validated['customer_pic_finance'] ?? null,
                'created_by'  => auth()->id(),
            ]);
            $clientName = $newClient->name;
        }

        $project->update([
            'client'                 => $clientName,
            'customer_pic_name'      => $validated['customer_pic_name'] ?? ($clientRecord->pic_name ?? null),
            'customer_pic_business'  => $validated['customer_pic_business'] ?? ($clientRecord->phone ?? null),
            'customer_pic_finance'   => $validated['customer_pic_finance'] ?? ($clientRecord->email ?? null),
            'customer_pic_technical' => $validated['customer_pic_finance'] ?? ($clientRecord->email ?? null),
        ]);

        return redirect()->back()->with('success', 'Informasi klien proyek berhasil diperbarui dan disinkronkan ke Database Klien!');
    }

    /**
     * Penugasan Tim (Project Manager atau Engineer / Serah Terima PMO atau Managed Service)
     */
    public function assignTeam(Request $request, Project $project)
    {
        if ($request->has('contract_value')) {
            $rawContract = preg_replace('/[^\d]/', '', (string)$request->input('contract_value'));
            $request->merge(['contract_value' => $rawContract !== '' ? (float)$rawContract : null]);
        }

        $validated = $request->validate([
            'role_type'             => 'required|in:pm,engineer',
            'user_id'               => $request->input('role_type') === 'engineer' ? 'required|exists:users,id' : 'nullable|exists:users,id',
            'task_title'            => 'nullable|string|max:255',
            'deadline'              => 'nullable|date',
            'handover_target'       => 'nullable|string|in:pmo,managed_service,both',
            'po_spk_number'         => 'nullable|string|max:255',
            'po_spk_date'           => 'nullable|date',
            'contract_value'        => 'nullable|numeric|min:0',
            'po_spk_file'           => FileUploadHelper::fileValidationRule(25600),
            'billing_terms'         => 'nullable|string',
            'sla_commitment'        => 'nullable|string',
            'commercial_terms'      => 'nullable|string',
            'special_commitment'    => 'nullable|string',
            'exclusions'            => 'nullable|string',
            'sla_tier'              => 'nullable|string|max:50',
            'sla_coverage_hours'    => 'nullable|string|max:100',
            'maintenance_frequency' => 'nullable|string|max:100',
            'pm_frequency_type'     => 'nullable|string|max:50',
            'cm_quota'              => 'nullable|integer',
            'sla_target_percentage' => 'nullable|numeric|min:0|max:100',
            'mttr_hours'            => 'nullable|integer|min:1|max:72',
            'service_start_date'    => 'nullable|date',
            'service_end_date'      => 'nullable|date',
        ]);

        $user = !empty($validated['user_id']) ? User::find($validated['user_id']) : null;

        if ($validated['role_type'] === 'pm') {
            $authUser = auth()->user();
            $userRoles = $authUser && method_exists($authUser, 'roles') ? $authUser->roles->pluck('name')->toArray() : [];
            $userRolesLower = array_map('strtolower', $userRoles);
            $posLower = strtolower($authUser->position ?? '');
            $technical = is_array($project->technical_solution) ? $project->technical_solution : (json_decode($project->technical_solution ?? '', true) ?: []);
            $presalesAssignedId = $technical['presales']['assigned_user_id'] ?? ($project->presales_id ?? null);

            $isAdmin = !empty(array_intersect([
                'admin', 'super admin', 'admin support',
                'director', 'direktur', 'hd / direktur',
                'division head', 'head divisi', 'group leader',
                'group leader commercial & solution', 'group leader delivery & operation'
            ], $userRolesLower));
            $isPresales = (
                (!empty($presalesAssignedId) && $authUser && $authUser->id == $presalesAssignedId)
                || !empty(array_intersect(['presales', 'pre-sales', 'solution architect', 'solutions architect', 'sa'], $userRolesLower))
                || str_contains($posLower, 'presales')
                || str_contains(strtolower($authUser->email ?? ''), 'akbar')
                || str_contains(strtolower($authUser->name ?? ''), 'akbar')
            );
            $isSales = $authUser && (
                (!empty($project->sales_id) && $authUser->id == $project->sales_id)
                || (!empty($project->created_by) && $authUser->id == $project->created_by)
                || !empty(array_intersect(['sales', 'account manager', 'bdm'], $userRolesLower))
                || str_contains($posLower, 'sales')
                || str_contains($posLower, 'account manager')
            );
            $canAssignScope = $authUser && ($isAdmin || $isSales);
            abort_unless($canAssignScope, 403, 'Penetapan skema dan ruang lingkup proyek merupakan wewenang Sales / Account Manager atau Admin.');

            $handoverData = is_array($project->handover_data) ? $project->handover_data : (json_decode($project->handover_data ?? '', true) ?: []);
            $draftApprovals = $handoverData['draft_approvals'] ?? [];
            $isBothApproved = !empty($draftApprovals['head']['approved']) && !empty($draftApprovals['director']['approved']);
            abort_unless($isBothApproved, 403, 'Penetapan skema dan karakteristik proyek terkunci: Menunggu persetujuan resmi dari Head Division dan Direktur.');

            $target = $validated['handover_target'] ?? ($project->handover_target ?: 'pmo');
            $updateFields = [
                'handover_target' => $target,
            ];
            if ($user) {
                $updateFields['pm_id'] = $user->id;
            }

            if ($request->filled('po_spk_number')) {
                $updateFields['po_spk_number'] = $request->input('po_spk_number');
            }
            if ($request->filled('po_spk_date')) {
                $updateFields['po_spk_date'] = $request->input('po_spk_date');
            }
            if ($request->filled('contract_value')) {
                $updateFields['contract_value'] = $request->input('contract_value');
            }
            if ($request->filled('billing_terms')) {
                $updateFields['billing_terms'] = $request->input('billing_terms');
            }
            if ($request->filled('commercial_terms')) {
                $updateFields['commercial_terms'] = $request->input('commercial_terms');
            }
            if ($request->filled('sla_commitment')) {
                $updateFields['sla_commitment'] = $request->input('sla_commitment');
            }
            if ($request->filled('special_commitment')) {
                $updateFields['special_commitment'] = $request->input('special_commitment');
            }
            if ($request->filled('exclusions')) {
                $updateFields['exclusions'] = $request->input('exclusions');
            }

            if ($request->hasFile('po_spk_file')) {
                $uploadedPo = $request->file('po_spk_file');
                $poFileName = $uploadedPo->getClientOriginalName();
                $poFileSize = $uploadedPo->getSize();
                $poFileMime = $uploadedPo->getClientMimeType();
                $poFilePath = FileUploadHelper::storePublicly($uploadedPo, 'commercial_contracts');
                $updateFields['po_spk_file'] = $poFilePath;

                if (\Illuminate\Support\Facades\Schema::hasTable('project_documents')) {
                    \App\Models\ProjectDocument::updateOrCreate(
                        [
                            'project_id'   => $project->id,
                            'stage_number' => 1,
                            'document_key' => 'contract_po_so',
                        ],
                        [
                            'stage_name'     => 'Commercial',
                            'document_title' => 'Contract / PO / SO (Signed)',
                            'file_path'      => $poFilePath,
                            'file_name'      => $poFileName,
                            'file_size'      => $poFileSize ?: 0,
                            'file_mime'      => $poFileMime ?: 'application/octet-stream',
                            'status'         => 'Uploaded',
                            'uploaded_by'    => auth()->id(),
                            'version'        => 1,
                            'is_mandatory'   => true,
                            'notes'          => 'PO/SPK No: ' . ($request->input('po_spk_number') ?: $project->po_spk_number),
                        ]
                    );
                }
            }

            if (in_array($target, ['managed_service', 'both'])) {
                if ($request->filled('pm_frequency_type')) {
                    $rawFreq = $request->input('pm_frequency_type');
                    $selectedYears = null;
                    if (str_contains($rawFreq, ':')) {
                        [$freqType, $selectedYears] = explode(':', $rawFreq, 2);
                        $selectedYears = (int) $selectedYears;
                    } else {
                        $freqType = $rawFreq;
                    }

                    $updateFields['pm_frequency_type'] = $freqType;
                    
                    $intervalMonths = match($freqType) {
                        'per_bulan'   => 1,
                        'per_2_bulan' => 2,
                        'per_4_bulan' => 4,
                        'per_6_bulan' => 6,
                        'tahunan'     => 12,
                        default       => 3, // per_3_bulan
                    };

                    $annualCycles = match($freqType) {
                        'per_bulan'   => 12,
                        'per_2_bulan' => 6,
                        'per_4_bulan' => 3,
                        'per_6_bulan' => 2,
                        'tahunan'     => 1,
                        default       => 4,
                    };

                    $startDate = $request->input('service_start_date') ?: ($project->service_start_date ?: $project->start_date);
                    $endDate   = $request->input('service_end_date') ?: ($project->service_end_date ?: $project->deadline);

                    if ($selectedYears && $selectedYears > 0) {
                        $updateFields['pm_total_cycles'] = $annualCycles * $selectedYears;
                    } elseif ($startDate && $endDate) {
                        $s = \Carbon\Carbon::parse($startDate);
                        $e = \Carbon\Carbon::parse($endDate);
                        $totalMonths = max(1, (int) round($s->floatDiffInMonths($e)));
                        $updateFields['pm_total_cycles'] = max(1, (int) floor($totalMonths / $intervalMonths));
                    } else {
                        $updateFields['pm_total_cycles'] = $annualCycles;
                    }

                    $updateFields['maintenance_frequency'] = match($freqType) {
                        'per_bulan'   => 'Monthly',
                        'per_2_bulan' => 'Bi-Monthly',
                        'per_4_bulan' => 'Quarterly-Plus',
                        'per_6_bulan' => 'Semi-Annual',
                        'tahunan'     => 'Annual',
                        default       => 'Quarterly',
                    };
                }
                if ($request->filled('cm_quota')) {
                    $updateFields['cm_quota'] = (int)$request->input('cm_quota');
                }
                if ($request->filled('sla_target_percentage')) {
                    $updateFields['sla_target_percentage'] = (float)$request->input('sla_target_percentage');
                }
                if ($request->filled('sla_coverage_hours')) {
                    $updateFields['sla_coverage_hours'] = $request->input('sla_coverage_hours');
                }
                if ($request->filled('mttr_hours')) {
                    $updateFields['mttr_hours'] = (int)$request->input('mttr_hours');
                }
                if ($request->filled('sla_tier')) {
                    $updateFields['sla_tier'] = $request->input('sla_tier');
                }

                $startDate = $request->input('service_start_date') ?: $project->start_date;
                $endDate = $request->input('service_end_date') ?: $project->deadline;
                if ($startDate) $updateFields['service_start_date'] = $startDate;
                if ($endDate) $updateFields['service_end_date'] = $endDate;
            }

            $isClosedWon = ($project->sales_stage === 'Closed Won');

            if ($isClosedWon) {
                if ($target === 'managed_service') {
                    $updateFields['stage'] = 'Operate';
                } else {
                    $updateFields['stage'] = 'Deliver';
                }

                if (in_array($project->status, ['Draft', 'Planning', 'Opportunity'])) {
                    $updateFields['status'] = 'In Progress';
                }

                $updateFields['commercial_handover_status'] = 'Approved';
                $updateFields['commercial_handover_at'] = now();
                $updateFields['commercial_handover_by'] = auth()->id();
            } else {
                // Status tetap pada pipeline awal (Pre-Sales / Proposal / Negotiation)
                $updateFields['commercial_handover_status'] = 'Draft';
            }

            $project->update($updateFields);

            // Send notification jika Closed Won dan user terpilih
            if ($isClosedWon && $user && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                \App\Models\Notification::create([
                    'user_id' => $user->id,
                    'title'   => $target === 'managed_service' ? "Penugasan Lead Managed Service: {$project->name}" : "Penugasan Project Manager: {$project->name}",
                    'message' => "Anda telah ditugaskan untuk memimpin serah terima proyek '{$project->name}' (Klien: " . ($project->client ?: '-') . ").",
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }

            $msg = $isClosedWon
                ? ($target === 'managed_service' 
                    ? "Serah terima berhasil & User '" . ($user ? $user->name : 'PM') . "' ditugaskan sebagai Lead Managed Service!" 
                    : "Serah terima berhasil & User '" . ($user ? $user->name : 'PM') . "' ditugaskan sebagai Project Manager (PMO)!")
                : "Perencanaan ruang lingkup & rekomendasi skema proyek berhasil disimpan.";
        } else {
            $handoverData = is_array($project->handover_data) ? $project->handover_data : (json_decode($project->handover_data ?? '', true) ?: []);
            $draftApprovals = $handoverData['draft_approvals'] ?? [];
            $isBothApproved = !empty($draftApprovals['head']['approved']) && !empty($draftApprovals['director']['approved']);
            abort_unless($isBothApproved, 403, 'Penugasan personel teknisi terkunci: Menunggu persetujuan resmi dari Head Division dan Direktur.');

            $taskTitle = $validated['task_title'] ?: ('Implementasi Teknis: ' . $project->name);
            $task = Task::create([
                'project_id'  => $project->id,
                'engineer_id' => $user->id,
                'title'       => $taskTitle,
                'status'      => 'Pending',
                'priority'    => 'Medium',
                'deadline'    => $validated['deadline'] ?: ($project->deadline ?: now()->addDays(7)),
                'created_by'  => auth()->id(),
            ]);

            if (\Illuminate\Support\Facades\Schema::hasTable('task_user')) {
                $task->engineers()->sync([$user->id]);
            }

            if (in_array($project->status, ['Draft', 'Planning', 'Opportunity'])) {
                $project->update(['status' => 'In Progress', 'stage' => 'Deliver']);
            }

            $msg = "Engineer '{$user->name}' berhasil ditugaskan pada proyek!";
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'project' => $project->fresh(['pm', 'tasks.engineer'])]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Disposisi Proyek ke Divisi Pelaksana (Network, Security, atau Keduanya)
     * Otomatis membuat tiket penugasan awal di kolom ASSIGNED & notifikasi ke Lead Engineer
     */
    public function assignDivision(Request $request, Project $project)
    {
        $authUser = auth()->user();
        $userRoles = $authUser && method_exists($authUser, 'roles') ? $authUser->roles->pluck('name')->toArray() : [];
        $isAdmin = !empty(array_intersect(['Super Admin', 'Admin', 'Admin Support'], $userRoles));
        $technical = is_array($project->technical_solution) ? $project->technical_solution : (json_decode($project->technical_solution ?? '', true) ?: []);
        $presalesAssignedId = $technical['presales']['assigned_user_id'] ?? ($project->presales_id ?? null);
        $isPresalesUser = $authUser && (
            (!empty($presalesAssignedId) && $authUser->id == $presalesAssignedId)
            || !empty(array_intersect(['Presales', 'Pre-Sales'], $userRoles))
            || in_array(strtolower($authUser->position ?? ''), ['presales', 'pre-sales', 'pre sales'])
            || str_contains(strtolower($authUser->email ?? ''), 'akbar')
            || str_contains(strtolower($authUser->name ?? ''), 'akbar')
        );
        $isSalesUser = $authUser && (
            (!empty($project->sales_id) && $authUser->id == $project->sales_id)
            || (!empty($project->created_by) && $authUser->id == $project->created_by)
            || ($project->sales_name && str_contains(strtolower($project->sales_name), strtolower($authUser->name ?? '')))
            || !empty(array_intersect(['Sales', 'Account Manager', 'BDM'], $userRoles))
            || str_contains(strtolower($authUser->position ?? ''), 'sales')
            || str_contains(strtolower($authUser->position ?? ''), 'account manager')
        );
        $canAssign = $authUser && ($isAdmin || $isPresalesUser || $isSalesUser);
        abort_unless($canAssign, 403, 'Penetapan tim pelaksana teknis merupakan wewenang tim Pre-Sales Specialist atau Sales.');

        $handoverData = is_array($project->handover_data) ? $project->handover_data : (json_decode($project->handover_data ?? '', true) ?: []);
        $draftApprovals = $handoverData['draft_approvals'] ?? [];
        $isBothApproved = !empty($draftApprovals['head']['approved']) && !empty($draftApprovals['director']['approved']);
        abort_unless($isBothApproved, 403, 'Penetapan tim pelaksana teknis terkunci: Menunggu persetujuan resmi dari Head Division dan Direktur.');

        $validated = $request->validate([
            'target_division' => 'required|in:network,security,both',
            'special_notes'   => 'nullable|string|max:1000',
        ]);

        $netDiv   = \App\Models\Division::where('name', 'like', '%Network%')->where('name', 'not like', '%Security%')->first();
        $secDiv   = \App\Models\Division::where('name', 'like', '%Security%')->where('name', 'not like', '%Network%')->first();
        $crossDiv = \App\Models\Division::where('name', 'like', '%Lintas%')
            ->orWhere('name', 'like', '%Network & Security%')
            ->first();

        if ($crossDiv) {
            if ($crossDiv->name !== 'Network & Security') {
                $crossDiv->name = 'Network & Security';
                $crossDiv->save();
            }
        } else {
            $crossDiv = \App\Models\Division::create([
                'name' => 'Network & Security',
                'code' => 'NET-SEC',
                'description' => 'Kolaborasi Divisi Network & Security'
            ]);
        }

        $divName = '';
        $leaderIds = [];

        if ($validated['target_division'] === 'network') {
            $project->division_id = $netDiv ? $netDiv->id : null;
            $divName = 'Divisi Network';
            $leaders = User::whereHas('roles', fn($q) => $q->whereIn('name', ['Team Leader Engineering', 'Team Leader', 'Lead Engineer', 'Lead Divisi']))
                ->where('division_id', $netDiv ? $netDiv->id : 0)
                ->orWhere('name', 'like', '%Nugraha%')
                ->get();
            $leaderIds = $leaders->pluck('id')->toArray();
        } elseif ($validated['target_division'] === 'security') {
            $project->division_id = $secDiv ? $secDiv->id : null;
            $divName = 'Divisi Security';
            $leaders = User::whereHas('roles', fn($q) => $q->whereIn('name', ['Team Leader Engineering', 'Team Leader', 'Lead Engineer', 'Lead Divisi']))
                ->where('division_id', $secDiv ? $secDiv->id : 0)
                ->orWhere('name', 'like', '%Ignatius%')
                ->get();
            $leaderIds = $leaders->pluck('id')->toArray();
        } else { // both
            $project->division_id = $crossDiv ? $crossDiv->id : null;
            $divName = 'Network & Security';
            $leaders = User::where(function($q) use ($netDiv, $secDiv) {
                if ($netDiv || $secDiv) {
                    $q->whereIn('division_id', array_filter([$netDiv?->id, $secDiv?->id]));
                }
                $q->orWhere('name', 'like', '%Nugraha%')
                  ->orWhere('name', 'like', '%Ignatius%');
            })->get();
            $leaderIds = $leaders->pluck('id')->toArray();
        }

        if ($request->filled('special_notes')) {
            $project->special_notes = $request->input('special_notes');
        }

        $isClosedWon = ($project->sales_stage === 'Closed Won');
        if ($isClosedWon) {
            $project->handover_status = 'Approved';
            $project->stage = 'Deliver';
            if (in_array($project->status, ['Draft', 'Planning', 'Opportunity'])) {
                $project->status = 'In Progress';
            }
        } else {
            $project->handover_status = 'Draft';
        }
        $project->save();

        $targetLeadId = !empty($leaderIds) ? $leaderIds[0] : (auth()->id() ?: 1);

        // Penugasan tim divisi dilakukan tanpa membuat task otomatis (jadwal pelaksanaan sepenuhnya ranah Lead Engineer)

        // Kirim notifikasi ke Lead Engineer
        if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            $shortTitle = \Illuminate\Support\Str::limit('Disposisi: ' . $project->name, 190);
            $shortMsg   = \Illuminate\Support\Str::limit('Proyek "' . $project->name . '" (' . ($project->client ?: '-') . ') didisposisikan ke ' . $divName . '. Silakan pilih teknisi lapangan.', 240);
            foreach (array_unique($leaderIds) as $lId) {
                \App\Models\Notification::create([
                    'user_id' => $lId,
                    'title'   => $shortTitle,
                    'message' => $shortMsg,
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }
        }

        $msg = "Proyek berhasil didisposisikan ke {$divName}! Notifikasi telah dikirimkan ke Lead Engineer.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'project' => $project->fresh(['pm', 'division', 'tasks.engineer'])
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Input Bulk Spreadsheet Timeline & Milestones Proyek (PMO / Project Manager / Executive)
     */
    public function bulkStoreMilestones(Request $request, Project $project)
    {
        $authUser = auth()->user();
        $userRoles = $authUser && method_exists($authUser, 'roles') ? $authUser->roles->pluck('name')->toArray() : [];
        $canManage = $authUser && (
            $project->created_by === $authUser->id
            || !empty(array_intersect(['Director', 'Direktur', 'HD / Direktur', 'Division Head', 'Head Divisi', 'Group Leader', 'Group Leader Delivery & Operation', 'Group Leader Commercial & Solution', 'PMO', 'Project Manager', 'Super Admin', 'Admin'], $userRoles))
        );
        abort_unless($canManage, 403, 'Anda tidak memiliki hak akses untuk menyusun timeline proyek ini.');

        $milestones = $request->input('milestones', []);
        if (!is_array($milestones) || empty($milestones)) {
            return redirect()->back()->with('error', 'Tidak ada data milestone yang diisi.');
        }

        $createdCount = 0;
        foreach ($milestones as $row) {
            $title = trim($row['title'] ?? '');
            if (empty($title)) {
                continue;
            }

            $startDate = !empty($row['start_date']) ? $row['start_date'] : null;
            $deadline  = !empty($row['deadline']) ? $row['deadline'] : ($startDate ? date('Y-m-d', strtotime($startDate . ' +7 days')) : date('Y-m-d', strtotime('+7 days')));
            $division  = trim($row['division_name'] ?? '');
            $deliverable = trim($row['deliverable'] ?? '');
            $notes     = trim($row['notes'] ?? '');

            $descParts = [];
            if ($division !== '') {
                $descParts[] = "[Divisi: {$division}]";
            }
            if ($deliverable !== '') {
                $descParts[] = "[Deliverable: {$deliverable}]";
            }
            if ($notes !== '') {
                $descParts[] = $notes;
            }
            $description = !empty($descParts) ? implode(" | ", $descParts) : null;

            \App\Models\Task::create([
                'title'       => $title,
                'project_id'  => $project->id,
                'priority'    => $row['priority'] ?? 'Medium',
                'status'      => 'Pending',
                'start_date'  => $startDate,
                'deadline'    => $deadline,
                'progress'    => 0,
                'attachments' => 0,
                'description' => $description,
                'created_by'  => $authUser->id,
            ]);

            $createdCount++;
        }

        if ($createdCount === 0) {
            return redirect()->back()->with('error', 'Mohon isi setidaknya satu nama tahapan milestone.');
        }

        return redirect()->back()->with('success', "Berhasil menyimpan {$createdCount} tahapan timeline proyek.");
    }

    /**
     * Penugasan Review Draft ke Pimpinan (Head Divisi / Direktur) oleh Sales
     */
    public function assignApprover(Request $request, Project $project)
    {
        if (!$request->has('role') || empty($request->input('role'))) {
            if ($request->filled('head_user_id') && !$request->filled('director_user_id')) {
                $request->merge(['role' => 'head']);
            } elseif ($request->filled('director_user_id') && !$request->filled('head_user_id')) {
                $request->merge(['role' => 'director']);
            } else {
                $request->merge(['role' => 'head']);
            }
        }

        $validated = $request->validate([
            'role'             => 'required|in:head,director,both',
            'head_user_id'     => 'nullable|exists:users,id',
            'director_user_id' => 'nullable|exists:users,id',
            'notes'            => 'nullable|string|max:1000',
        ]);

        // Validasi Wajib: Sales Calculator (SC) harus sudah diunggah oleh Sales sebelum mengajukan ke Pimpinan
        if (!$project->hasSalesCalculator()) {
            $msg = 'Pengajuan telaah ke pimpinan belum dapat dilakukan: Berkas Sales Calculator (SC) wajib diunggah terlebih dahulu pada kartu Berkas Sales.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $approvals = $handoverData['draft_approvals'] ?? [
            'head'     => ['assigned' => false, 'approved' => false, 'by' => null, 'date' => null, 'notes' => null],
            'director' => ['assigned' => false, 'approved' => false, 'by' => null, 'date' => null, 'notes' => null],
        ];

        $now = now()->format('d M Y H:i');
        $creatorName = auth()->user() ? auth()->user()->name : ($project->sales_name ?: 'Sales');

        if (in_array($validated['role'], ['head', 'both'])) {
            $headUser = !empty($validated['head_user_id']) 
                ? \App\Models\User::find($validated['head_user_id']) 
                : \App\Models\User::where('name', 'like', '%Susanto%')->first();
            $headName = $headUser ? $headUser->name : 'Pak Susanto Djaya';

            $approvals['head'] = array_merge($approvals['head'] ?? [], [
                'assigned'         => true,
                'assigned_to'      => $headName,
                'assigned_user_id' => $headUser ? $headUser->id : null,
                'assigned_by'      => $creatorName,
                'assigned_at'      => $now,
                'sales_notes'      => $validated['notes'] ?? null,
            ]);

            // Kirim notifikasi sistem ke Pak Susanto
            if ($headUser && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                \App\Models\Notification::create([
                    'user_id' => $headUser->id,
                    'title'   => 'Permohonan Review Draft: ' . $project->name,
                    'message' => "Sales ({$creatorName}) menugaskan Anda untuk meninjau kelayakan teknis draft proyek '{$project->name}' (Klien: " . ($project->client ?: '-') . ")." . (!empty($validated['notes']) ? " Catatan: {$validated['notes']}" : ''),
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }
        }

        if (in_array($validated['role'], ['director', 'both'])) {
            $directorUser = !empty($validated['director_user_id']) 
                ? \App\Models\User::find($validated['director_user_id']) 
                : \App\Models\User::where('name', 'like', '%Hariyadi%')->first();
            $directorName = $directorUser ? $directorUser->name : 'Pak Hariyadi';

            $approvals['director'] = array_merge($approvals['director'] ?? [], [
                'assigned'         => true,
                'assigned_to'      => $directorName,
                'assigned_user_id' => $directorUser ? $directorUser->id : null,
                'assigned_by'      => $creatorName,
                'assigned_at'      => $now,
                'sales_notes'      => $validated['notes'] ?? null,
            ]);

            // Kirim notifikasi sistem ke Pak Hariyadi
            if ($directorUser && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                \App\Models\Notification::create([
                    'user_id' => $directorUser->id,
                    'title'   => 'Permohonan Otorisasi Draft: ' . $project->name,
                    'message' => "Sales ({$creatorName}) menugaskan Anda untuk mengotorisasi draft proyek '{$project->name}' (Klien: " . ($project->client ?: '-') . ")." . (!empty($validated['notes']) ? " Catatan: {$validated['notes']}" : ''),
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }
        }

        $handoverData['draft_approvals'] = $approvals;
        $project->handover_data = $handoverData;
        $project->save();

        $msg = "Review draft berhasil ditugaskan ke pimpinan dan notifikasi telah dikirimkan!";
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'approvals' => $approvals]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Persetujuan Draft Berjenjang (Pak Susanto - Head & Pak Hariyadi - Direktur)
     */
    public function approveDraft(Request $request, Project $project)
    {
        $role = $request->input('approval_role') ?: $request->input('role');
        if (!$role) {
            $userRoles = auth()->user() && method_exists(auth()->user(), 'roles') ? auth()->user()->roles->pluck('name')->toArray() : [];
            if (!empty(array_intersect(['Director', 'Direktur', 'HD / Direktur'], $userRoles)) || str_contains(strtolower(auth()->user()->name ?? ''), 'hari')) {
                $role = 'director';
            } else {
                $role = 'head';
            }
        }
        $request->merge(['approval_role' => $role]);

        $validated = $request->validate([
            'approval_role' => 'required|in:head,director',
            'notes'         => 'nullable|string|max:1000',
            'auto_advance'  => 'nullable|boolean',
        ]);

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $approvals = $handoverData['draft_approvals'] ?? [
            'head' => ['approved' => false, 'by' => null, 'date' => null, 'notes' => null],
            'director' => ['approved' => false, 'by' => null, 'date' => null, 'notes' => null],
        ];

        $now = now()->format('d M Y H:i');
        $approverUser = auth()->user();
        $approverName = $approverUser ? $approverUser->name : 'Pimpinan';

        if ($validated['approval_role'] === 'head') {
            $approvals['head'] = array_merge($approvals['head'] ?? [], [
                'assigned' => true,
                'approved' => true,
                'by'       => $approverName . ' (Head Divisi)',
                'date'     => $now,
                'notes'    => $validated['notes'] ?: 'Kelayakan teknis & alokasi resource disetujui.',
            ]);
            $msg = "Persetujuan Head Divisi ({$approverName}) berhasil dicatat!";

            // Kirim notifikasi ke pembuat proyek (Sales)
            $targetUserId = $project->creator_id ?? $project->created_by;
            if ($targetUserId && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                \App\Models\Notification::create([
                    'user_id' => $targetUserId,
                    'title'   => 'Draft Proyek Disetujui Head: ' . $project->name,
                    'message' => "Head Divisi ({$approverName}) telah menyetujui kelayakan teknis draft proyek '{$project->name}'.",
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }
        } else {
            $approvals['director'] = array_merge($approvals['director'] ?? [], [
                'assigned' => true,
                'approved' => true,
                'by'       => $approverName . ' (Direktur)',
                'date'     => $now,
                'notes'    => $validated['notes'] ?: 'Otorisasi anggaran dan persetujuan eksekusi kontrak disahkan.',
            ]);
            $msg = "Otorisasi Direktur ({$approverName}) berhasil dicatat!";

            // Kirim notifikasi ke pembuat proyek (Sales)
            $targetUserId = $project->creator_id ?? $project->created_by;
            if ($targetUserId && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                \App\Models\Notification::create([
                    'user_id' => $targetUserId,
                    'title'   => 'Draft Proyek Diotorisasi Direktur: ' . $project->name,
                    'message' => "Direktur ({$approverName}) telah mengotorisasi draft proyek '{$project->name}'.",
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }
        }

        $handoverData['draft_approvals'] = $approvals;
        $project->handover_data = $handoverData;

        if (!empty($approvals['head']['approved']) && !empty($approvals['director']['approved'])) {
            if ($project->status === 'Draft') {
                $project->status = 'Opportunity';
            }

            // Notifikasi ke seluruh PMO bahwa dual sign-off telah selesai
            if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                $pmoUsers = \App\Models\User::whereHas('roles', function($q) {
                    $q->whereIn('name', ['PMO', 'Project Manager', 'Lead Divisi', 'Group Leader']);
                })->orWhere('name', 'like', '%Rizki%')->get();

                foreach ($pmoUsers as $pmo) {
                    \App\Models\Notification::create([
                        'user_id' => $pmo->id,
                        'title'   => 'Draft Proyek Siap Handover: ' . $project->name,
                        'message' => "Proyek '{$project->name}' telah selesai ditinjau & diotorisasi (Dual Sign-Off lengkap) dan siap diproses lebih lanjut.",
                        'url'     => route('projects.show', $project->id),
                        'is_read' => false,
                    ]);
                }
            }
        }

        $project->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'approvals' => $approvals]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Penugasan Tim Solusi Teknis (Business Development, Presales Specialist & Solution Architect)
     */
    public function assignTechnical(Request $request, Project $project)
    {
        $validated = $request->validate([
            'role'              => 'required|in:presales,architect,bdm,both,all',
            'bdm_user_id'       => 'nullable|exists:users,id',
            'presales_user_id'  => 'nullable|exists:users,id',
            'architect_user_id' => 'nullable|exists:users,id',
            'notes'             => 'nullable|string|max:1000',
        ]);

        $handoverData = is_array($project->handover_data) ? $project->handover_data : (json_decode($project->handover_data ?? '', true) ?: []);
        $technical = $handoverData['technical_assignments'] ?? [
            'bdm'             => ['assigned' => false, 'assigned_to' => null, 'assigned_user_id' => null, 'status' => 'Pending'],
            'presales'        => ['assigned' => false, 'assigned_to' => null, 'assigned_user_id' => null, 'sales_notes' => null, 'status' => 'Pending'],
            'architect'       => ['assigned' => false, 'assigned_to' => null, 'assigned_user_id' => null, 'sales_notes' => null, 'status' => 'Pending'],
            'bd_verification' => ['status' => 'Pending Assignment', 'verified_by' => null, 'verified_at' => null, 'notes' => null],
        ];

        $now = now()->format('d M Y H:i');
        $creatorName = auth()->user() ? auth()->user()->name : ($project->sales_name ?: 'Sales');

        // 1. Assign PIC BD (Product Manager / Verifikator)
        if (in_array($validated['role'], ['bdm', 'all']) || !empty($validated['bdm_user_id'])) {
            $bdmUser = !empty($validated['bdm_user_id'])
                ? \App\Models\User::find($validated['bdm_user_id'])
                : ($project->bdm ?: \App\Models\User::whereHas('roles', fn($q) => $q->whereIn('name', ['BDM', 'BusDev', 'Business Development']))->first());
            
            if ($bdmUser) {
                $project->bdm_id = $bdmUser->id;
                $technical['bdm'] = array_merge($technical['bdm'] ?? [], [
                    'assigned'         => true,
                    'assigned_to'      => $bdmUser->name,
                    'assigned_user_id' => $bdmUser->id,
                    'assigned_by'      => $creatorName,
                    'assigned_at'      => $now,
                    'status'           => 'Assigned',
                ]);

                // Kirim notifikasi sistem ke BD
                if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                    $notifMsg = "Sales ({$creatorName}) menunjuk Anda sebagai PIC BD (Product Manager & Verifikator) untuk proyek '{$project->name}' (Klien: " . ($project->client ?: '-') . ").";
                    \App\Models\Notification::create([
                        'user_id' => $bdmUser->id,
                        'title'   => \Illuminate\Support\Str::limit('Penunjukan PIC BD: ' . $project->name, 240),
                        'message' => \Illuminate\Support\Str::limit($notifMsg, 240),
                        'url'     => route('projects.show', $project->id),
                        'is_read' => false,
                    ]);
                }
            }
        }

        // 2. Assign Pre-Sales Specialist
        if (in_array($validated['role'], ['presales', 'both', 'all'])) {
            $presalesUser = !empty($validated['presales_user_id'])
                ? \App\Models\User::find($validated['presales_user_id'])
                : \App\Models\User::whereHas('roles', fn($q) => $q->whereIn('name', ['Presales', 'Pre-Sales', 'Sales', 'BDM', 'BusDev']))->first();
            $presalesName = $presalesUser ? $presalesUser->name : 'Pre-Sales Specialist';

            $technical['presales'] = array_merge($technical['presales'] ?? [], [
                'assigned'         => true,
                'assigned_to'      => $presalesName,
                'assigned_user_id' => $presalesUser ? $presalesUser->id : null,
                'assigned_by'      => $creatorName,
                'assigned_at'      => $now,
                'sales_notes'      => $validated['notes'] ?? ($technical['presales']['sales_notes'] ?? null),
                'status'           => ($technical['presales']['status'] ?? '') === 'Completed' ? 'Completed' : 'Assigned',
            ]);

            // Kirim notifikasi sistem ke Presales
            if ($presalesUser && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                $notifMsg = "Sales ({$creatorName}) menugaskan Anda untuk menyusun Proposal Teknis & BoQ proyek '{$project->name}' (Klien: " . ($project->client ?: '-') . ")." . (!empty($validated['notes']) ? " Catatan: {$validated['notes']}" : '');
                \App\Models\Notification::create([
                    'user_id' => $presalesUser->id,
                    'title'   => \Illuminate\Support\Str::limit('Penugasan Proposal Teknis & BoQ: ' . $project->name, 240),
                    'message' => \Illuminate\Support\Str::limit($notifMsg, 240),
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }
        }

        // 3. Assign Solution Architect
        if (in_array($validated['role'], ['architect', 'both', 'all'])) {
            $architectUser = !empty($validated['architect_user_id'])
                ? \App\Models\User::find($validated['architect_user_id'])
                : \App\Models\User::whereHas('roles', fn($q) => $q->whereIn('name', ['Solution Architect', 'Solutions Architect', 'SA']))->first()
                   ?? \App\Models\User::where('name', 'like', '%Aris%')->first();
            $architectName = $architectUser ? $architectUser->name : 'Aris Sadewo (Solution Architect)';

            $technical['architect'] = array_merge($technical['architect'] ?? [], [
                'assigned'         => true,
                'assigned_to'      => $architectName,
                'assigned_user_id' => $architectUser ? $architectUser->id : null,
                'assigned_by'      => $creatorName,
                'assigned_at'      => $now,
                'sales_notes'      => $validated['notes'] ?? ($technical['architect']['sales_notes'] ?? null),
                'status'           => ($technical['architect']['status'] ?? '') === 'Completed' ? 'Completed' : 'Assigned',
            ]);

            // Kirim notifikasi sistem ke Solution Architect
            if ($architectUser && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                $notifMsg = "Sales ({$creatorName}) menugaskan Anda merancang Diagram Topologi & arsitektur proyek '{$project->name}' (Klien: " . ($project->client ?: '-') . ")." . (!empty($validated['notes']) ? " Catatan: {$validated['notes']}" : '');
                \App\Models\Notification::create([
                    'user_id' => $architectUser->id,
                    'title'   => \Illuminate\Support\Str::limit('Penugasan Desain Topologi & Sizing: ' . $project->name, 240),
                    'message' => \Illuminate\Support\Str::limit($notifMsg, 240),
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }
        }

        // Update default verification state if assigned
        if (!isset($technical['bd_verification']['status']) || $technical['bd_verification']['status'] === 'Pending Assignment') {
            $technical['bd_verification'] = [
                'status'       => 'Waiting Uploads',
                'verified_by'  => null,
                'verified_at'  => null,
                'notes'        => null,
            ];
        }

        $handoverData['technical_assignments'] = $technical;
        $project->handover_data = $handoverData;
        $project->save();

        $msg = "Penugasan tim kolaborasi solusi (PIC BD, Presales & Solution Architect) berhasil diperbarui!";
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'technical' => $technical, 'project' => $project->fresh(['bdm'])]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Upload Dokumen Hasil Kerja Teknis oleh Presales Specialist atau Solution Architect
     */
    public function uploadTechnicalDoc(Request $request, Project $project)
    {
        $allowedExts = \App\Helpers\FileUploadHelper::allowedDocumentExtensions();

        $validated = $request->validate([
            'role_type'        => 'required|in:presales,architect',
            'document_title'   => 'nullable|string|max:255',
            'document_file'    => [
                'nullable',
                'file',
                'max:51200',
                function ($attribute, $value, $fail) use ($allowedExts) {
                    if ($value && $value->isValid()) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (!$ext || !in_array($ext, $allowedExts)) {
                            $fail('Format file tidak didukung. Format yang diizinkan: PDF, Word (DOC/DOCX), Excel (XLS/XLSX), PPT, Visio (VSDX), Gambar, dan Arsip ZIP/RAR.');
                        }
                    }
                }
            ],
            'document_files'   => 'nullable|array',
            'document_files.*' => [
                'file',
                'max:51200',
                function ($attribute, $value, $fail) use ($allowedExts) {
                    if ($value && $value->isValid()) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (!$ext || !in_array($ext, $allowedExts)) {
                            $fail('Format file tidak didukung. Format yang diizinkan: PDF, Word (DOC/DOCX), Excel (XLS/XLSX), PPT, Visio (VSDX), Gambar, dan Arsip ZIP/RAR.');
                        }
                    }
                }
            ],
            'notes'            => 'nullable|string|max:1000',
        ]);

        $files = [];
        if ($request->hasFile('document_files')) {
            $files = $request->file('document_files');
        } elseif ($request->hasFile('document_file')) {
            $files = [$request->file('document_file')];
        }

        if (empty($files)) {
            return back()->with('error', 'Silakan pilih berkas dokumen yang akan diunggah.');
        }

        $user = auth()->user();
        $uploaderName = $user ? $user->name : 'Tim Teknis Solusi';
        $now = now()->format('d M Y H:i');

        $handoverData = is_array($project->handover_data) ? $project->handover_data : (json_decode($project->handover_data ?? '', true) ?: []);
        $technical = $handoverData['technical_assignments'] ?? [];

        $userRoles = $user && method_exists($user, 'roles') ? $user->roles->pluck('name')->toArray() : [];
        $userRolesLower = array_map('strtolower', $userRoles);
        $posLower = strtolower($user->position ?? '');
        $nameLower = strtolower($user->name ?? '');
        $emailLower = strtolower($user->email ?? '');

        // Validasi hak akses unggah: Sales dilarang upload proposal/topologi
        if ($validated['role_type'] === 'presales') {
            $assignedUserId = $technical['presales']['assigned_user_id'] ?? null;
            $isPresalesRole = !empty(array_intersect(['presales', 'pre-sales', 'super admin', 'admin'], $userRolesLower))
                || str_contains($posLower, 'presales')
                || str_contains($posLower, 'pre-sales')
                || str_contains($posLower, 'pre sales')
                || str_contains($nameLower, 'akbar')
                || str_contains($emailLower, 'akbar');

            $canUpload = $user && (
                ($assignedUserId && $user->id == $assignedUserId)
                || ($isPresalesRole && empty(array_intersect(['sales', 'account manager'], $userRolesLower)))
            );
            if (!$canUpload) {
                return back()->with('error', 'Akses ditolak. Hanya Pre-Sales yang ditugaskan atau role Pre-Sales yang berhak mengunggah Proposal.');
            }
        } elseif ($validated['role_type'] === 'architect') {
            $assignedUserId = $technical['architect']['assigned_user_id'] ?? null;
            $isSaRole = !empty(array_intersect(['solution architect', 'solutions architect', 'sa', 'super admin', 'admin'], $userRolesLower))
                || str_contains($posLower, 'architect')
                || str_contains($posLower, 'solution architect')
                || in_array($posLower, ['sa', 'solution architect', 'solutions architect'])
                || str_contains($nameLower, 'aris')
                || str_contains($emailLower, 'aris');

            $canUpload = $user && (
                ($assignedUserId && $user->id == $assignedUserId)
                || ($isSaRole && empty(array_intersect(['sales', 'account manager'], $userRolesLower)))
            );
            if (!$canUpload) {
                return back()->with('error', 'Akses ditolak. Hanya Solution Architect (SA) yang ditugaskan atau role SA yang berhak mengunggah Desain Topologi.');
            }
        }

        $roleKey = $validated['role_type'];
        $defaultDocKey = ($roleKey === 'presales') ? 'lampiran_PRP' : 'lampiran_PRP_topology';
        $defaultDocTitle = ($roleKey === 'presales') ? 'Proposal Teknis & BoQ' : 'Desain Arsitektur & Topologi';
        $docTitle = $validated['document_title'] ?: $defaultDocTitle;

        $lastStoredPath = null;
        $lastStoredName = null;

        foreach ($files as $file) {
            $origName = $file->getClientOriginalName();
            $ext      = $file->getClientOriginalExtension();
            $size     = $file->getSize();
            $path     = \App\Helpers\FileUploadHelper::storePublicly($file, 'project_documents/' . $project->id);

            $lastStoredPath = $path;
            $lastStoredName = $origName;

            // Catat di project_documents (Stage 2: Solution / Presales)
            if (\Illuminate\Support\Facades\Schema::hasTable('project_documents')) {
                $docPayload = [
                    'project_id'     => $project->id,
                    'stage_number'   => 2,
                    'stage_name'     => 'Solution',
                    'document_key'   => $defaultDocKey,
                    'document_title' => $docTitle,
                    'file_name'      => $origName,
                    'file_path'      => $path,
                    'file_size'      => $size,
                    'file_extension' => $ext,
                    'status'         => 'Uploaded',
                    'notes'          => $validated['notes'] ?? null,
                    'uploaded_by'    => $user?->id,
                    'uploaded_at'    => now(),
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('project_documents', 'name')) {
                    $docPayload['name'] = $origName;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('project_documents', 'document_type')) {
                    $docPayload['document_type'] = 'PRP';
                }
                \App\Models\ProjectDocument::create($docPayload);
            }
        }

        // Update technical assignment status
        $technical[$roleKey] = array_merge($technical[$roleKey] ?? [], [
            'assigned'         => true,
            'assigned_to'      => $technical[$roleKey]['assigned_to'] ?? ($user ? $user->name : null),
            'assigned_user_id' => $technical[$roleKey]['assigned_user_id'] ?? ($user ? $user->id : null),
            'assigned_at'      => $technical[$roleKey]['assigned_at'] ?? $now,
            'status'           => 'Completed',
            'document_path'    => $lastStoredPath,
            'document_name'    => $lastStoredName,
            'document_title'   => $docTitle,
            'completed_at'     => $now,
            'notes'            => $validated['notes'] ?? ($technical[$roleKey]['notes'] ?? null),
        ]);

        // Status Verifikasi BD menjadi 'Menunggu Verifikasi BD' (Pending Verification)
        $technical['bd_verification'] = [
            'status'         => 'Pending Verification',
            'submitted_at'   => $now,
            'submitted_by'   => $uploaderName,
            'verified_by'    => null,
            'verified_at'    => null,
            'notes'          => null, // Reset previous revision catatan
        ];

        $handoverData['technical_assignments'] = $technical;
        $project->handover_data = $handoverData;

        // Jika yang diunggah presales, sinkronkan juga kolom proposal_file di projects agar sinkron di dashboard presales
        if ($roleKey === 'presales') {
            $project->proposal_file = $lastStoredPath;
            if (!empty($validated['notes'])) {
                $project->proposal_notes = $validated['notes'];
            }
            $project->presales_status = 'Submitted';
        }

        $project->save();

        $roleLabel = ($roleKey === 'presales') ? 'Pre-Sales Specialist' : 'Solution Architect';

        // 1. Kirim notifikasi ke PIC BD untuk segera melakukan verifikasi
        $bdUserId = $project->bdm_id;
        if (!$bdUserId) {
            $bdUser = \App\Models\User::whereHas('roles', fn($q) => $q->whereIn('name', ['BDM', 'BusDev', 'Business Development']))->first();
            $bdUserId = $bdUser?->id;
        }

        if ($bdUserId && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            \App\Models\Notification::create([
                'user_id' => $bdUserId,
                'title'   => \Illuminate\Support\Str::limit("Verifikasi Berkas {$roleLabel}: " . $project->name, 240),
                'message' => \Illuminate\Support\Str::limit("{$uploaderName} ({$roleLabel}) telah mengunggah '{$docTitle}' untuk proyek '{$project->name}'. Silakan verifikasi kelayakan dokumen.", 240),
                'url'     => route('projects.show', $project->id),
                'is_read' => false,
            ]);
        }

        // 2. Kirim notifikasi tembusan ke Sales pembuat proyek
        $salesUserId = $project->creator_id ?? $project->created_by;
        if ($salesUserId && $salesUserId != $bdUserId && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            \App\Models\Notification::create([
                'user_id' => $salesUserId,
                'title'   => \Illuminate\Support\Str::limit("Berkas {$roleLabel} Diunggah: " . $project->name, 240),
                'message' => \Illuminate\Support\Str::limit("{$uploaderName} ({$roleLabel}) telah mengunggah berkas '{$docTitle}' untuk proyek '{$project->name}'. Berkas sedang diverifikasi oleh PIC BD.", 240),
                'url'     => route('projects.show', $project->id),
                'is_read' => false,
            ]);
        }

        $msg = "Berkas dokumen ({$docTitle}) berhasil diunggah dan dikirimkan ke PIC BD untuk verifikasi!";
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'technical' => $technical]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Verifikasi Dokumen Solusi oleh PIC Business Development (BD)
     */
    public function verifyTechnicalSolution(Request $request, Project $project)
    {
        $validated = $request->validate([
            'decision' => 'required|in:approved,revision',
            'notes'    => 'nullable|string|max:1000',
        ]);

        $user = auth()->user();
        $verifierName = $user ? $user->name : 'PIC Business Development';
        $now = now()->format('d M Y H:i');

        $handoverData = is_array($project->handover_data) ? $project->handover_data : (json_decode($project->handover_data ?? '', true) ?: []);
        $technical = $handoverData['technical_assignments'] ?? [];

        $isApproved = ($validated['decision'] === 'approved');

        $technical['bd_verification'] = [
            'status'      => $isApproved ? 'Approved' : 'Revision Needed',
            'verified_by' => $verifierName,
            'verified_at' => $now,
            'notes'       => $validated['notes'] ?? null,
        ];

        // Jika disetujui BD, sinkronkan status Presales & Solution Architect menjadi selesai / disetujui
        if ($isApproved) {
            $sharedDocPath = $technical['presales']['document_path'] ?? ($technical['architect']['document_path'] ?? $project->proposal_file);
            $sharedDocName = $technical['presales']['document_name'] ?? ($technical['architect']['document_name'] ?? 'Proposal & Desain Teknis');

            if (!empty($technical['presales']['assigned']) && (empty($technical['presales']['document_path']) || ($technical['presales']['status'] ?? '') !== 'Completed')) {
                $technical['presales'] = array_merge($technical['presales'], [
                    'status'         => 'Completed',
                    'document_path'  => $technical['presales']['document_path'] ?? $sharedDocPath,
                    'document_name'  => $technical['presales']['document_name'] ?? $sharedDocName,
                    'document_title' => $technical['presales']['document_title'] ?? 'Proposal Teknis & Ruang Lingkup (SOW)',
                    'completed_at'   => $technical['presales']['completed_at'] ?? $now,
                    'notes'          => $technical['presales']['notes'] ?? 'Proposal disetujui oleh PIC BD.',
                ]);
            }

            if (!empty($technical['architect']['assigned']) && (empty($technical['architect']['document_path']) || ($technical['architect']['status'] ?? '') !== 'Completed')) {
                $technical['architect'] = array_merge($technical['architect'], [
                    'status'         => 'Completed',
                    'document_path'  => $technical['architect']['document_path'] ?? $sharedDocPath,
                    'document_name'  => $technical['architect']['document_name'] ?? $sharedDocName,
                    'document_title' => $technical['architect']['document_title'] ?? 'Desain Arsitektur & SOW (Terverifikasi BD)',
                    'completed_at'   => $technical['architect']['completed_at'] ?? $now,
                    'notes'          => $technical['architect']['notes'] ?? 'Desain arsitektur disetujui bersama paket proposal oleh PIC BD.',
                ]);
            }
        }

        // Jika disetujui, update sales_stage ke Proposal Submission jika masih Qualification
        if ($isApproved && in_array($project->sales_stage, ['Qualification', 'Discovery', null])) {
            $project->sales_stage = 'Proposal / Quoting';
            if ($project->win_probability < 30) {
                $project->win_probability = 50;
            }
        }

        $handoverData['technical_assignments'] = $technical;
        $project->handover_data = $handoverData;
        $project->save();

        // 1. Notifikasi ke Sales
        $salesUserId = $project->creator_id ?? $project->created_by;
        if ($salesUserId && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            $salesTitle = $isApproved 
                ? "Proposal Teknis Disetujui BD: {$project->name}" 
                : "Dokumen Solusi Perlu Revisi: {$project->name}";
            $salesMsg = $isApproved
                ? "PIC BD ({$verifierName}) telah MENYETUJUI dokumen solusi teknis untuk proyek '{$project->name}'. Proposal resmi siap diajukan ke klien." . (!empty($validated['notes']) ? " Catatan BD: {$validated['notes']}" : '')
                : "PIC BD ({$verifierName}) meminta REVISI berkas solusi proyek '{$project->name}'. Catatan: " . ($validated['notes'] ?? 'Mohon perbaiki proposal/desain.');
            
            \App\Models\Notification::create([
                'user_id' => $salesUserId,
                'title'   => \Illuminate\Support\Str::limit($salesTitle, 240),
                'message' => \Illuminate\Support\Str::limit($salesMsg, 240),
                'url'     => route('projects.show', $project->id),
                'is_read' => false,
            ]);
        }

        // 2. Notifikasi ke Presales & SA jika minta revisi
        $techUserIds = array_filter([
            $technical['presales']['assigned_user_id'] ?? null,
            $technical['architect']['assigned_user_id'] ?? null,
        ]);

        foreach (array_unique($techUserIds) as $tUserId) {
            if ($tUserId && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                $tTitle = $isApproved 
                    ? "Berkas Solusi Disetujui BD: {$project->name}" 
                    : "Permintaan Revisi dari BD: {$project->name}";
                $tMsg = $isApproved
                    ? "Kerja bagus! PIC BD ({$verifierName}) telah menyetujui proposal & desain solusi proyek '{$project->name}'."
                    : "PIC BD ({$verifierName}) meminta revisi dokumen solusi proyek '{$project->name}'. Catatan: " . ($validated['notes'] ?? 'Silakan lakukan revisi berkas.');

                \App\Models\Notification::create([
                    'user_id' => $tUserId,
                    'title'   => \Illuminate\Support\Str::limit($tTitle, 240),
                    'message' => \Illuminate\Support\Str::limit($tMsg, 240),
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }
        }

        $msg = $isApproved 
            ? "Verifikasi berhasil! Dokumen solusi disetujui dan diteruskan ke Sales untuk proses penawaran ke klien." 
            : "Permintaan revisi berhasil dikirimkan ke tim Presales & Solution Architect beserta catatan revisi.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'technical' => $technical, 'project' => $project->fresh(['bdm'])]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Update Pipeline Sales & Opportunity (Stage, Probability, Target Closing)
     */
    public function updatePipeline(Request $request, Project $project)
    {
        $user = auth()->user();
        if (!$user) {
            abort(403, 'Akses Ditolak: Anda belum login.');
        }

        $userRoles = method_exists($user, 'roles') ? $user->roles->pluck('name')->toArray() : [];
        $userPosLower = strtolower($user->position ?? '');
        $userNameLower = strtolower($user->name ?? '');
        $userEmailLower = strtolower($user->email ?? '');

        // Pre-Sales dan Solution Architect (SA) MUTLAK DILARANG mengubah status Sales Pipeline
        // Pastikan user berstatus Sales / Account Manager / Admin TIDAK terdeteksi sebagai Pre-Sales/SA
        $isPresalesOrSa = empty(array_intersect(['Sales', 'Account Manager', 'Super Admin', 'Admin', 'Admin Support', 'Commercial', 'Head of Sales', 'Commercial Head'], $userRoles)) && (
            !empty(array_intersect(['Presales', 'Pre-Sales', 'Solution Architect', 'Solutions Architect', 'SA'], $userRoles))
            || in_array($userPosLower, ['presales', 'pre-sales', 'solution architect', 'solutions architect', 'sa', 'pre sales'])
            || str_contains($userPosLower, 'presales')
            || str_contains($userPosLower, 'pre-sales')
            || str_contains($userPosLower, 'solution architect')
            || (str_contains($userPosLower, 'architect') && !str_contains($userPosLower, 'sales'))
            || str_contains($userEmailLower, 'akbar')
            || str_contains($userEmailLower, 'aris')
            || str_contains($userNameLower, 'akbar')
            || str_contains($userNameLower, 'aris')
        );

        $isSales = !empty(array_intersect(['Sales', 'Account Manager', 'Super Admin', 'Admin', 'Admin Support', 'Commercial', 'Head of Sales', 'Commercial Head'], $userRoles))
            || ($project->sales_id && $user->id == $project->sales_id)
            || ($project->created_by && $user->id == $project->created_by)
            || ($project->sales_name && str_contains(strtolower($project->sales_name), $userNameLower))
            || str_contains($userPosLower, 'sales')
            || str_contains($userPosLower, 'account manager')
            || str_contains($userPosLower, 'commercial');

        if ($isPresalesOrSa || !$isSales) {
            abort(403, 'Akses Ditolak: Hanya tim Sales yang berwenang memperbarui tahapan Sales Pipeline & Prospek.');
        }

        if ($request->has('contract_value')) {
            $rawContract = preg_replace('/[^\d]/', '', (string)$request->input('contract_value'));
            $request->merge(['contract_value' => $rawContract !== '' ? (float)$rawContract : null]);
        }

        $validated = $request->validate([
            'sales_stage'          => 'required|string|max:100',
            'win_probability'      => 'required|numeric|min:0|max:100',
            'expected_closing_date'=> 'nullable|date',
            'contract_value'       => 'nullable|numeric|min:0',
        ]);

        $stageLower = strtolower($validated['sales_stage']);


        $project->sales_stage = $validated['sales_stage'];
        $project->win_probability = $validated['win_probability'];
        $project->expected_closing_date = $validated['expected_closing_date'] ?? $project->expected_closing_date;
        if ($request->filled('contract_value')) {
            $project->contract_value = $validated['contract_value'];
        }

        // Sinkronisasi otomatis jika stage Closed Won (Menang / Deal) atau probabilitas 100%
        if (str_contains($stageLower, 'won') || $validated['sales_stage'] === 'Closed Won' || (int)$validated['win_probability'] === 100) {
            $project->status = 'In Progress';
            $project->stage = 'Deliver';
            $project->sales_stage = 'Closed Won';
            $project->win_probability = 100;
            if ($project->progress < 10) {
                $project->progress = 15;
            }
            if (empty($project->handover_status) || $project->handover_status === 'Pending') {
                $project->handover_status = 'Submitted';
            }
            if (empty($project->handover_target)) {
                $project->handover_target = 'both';
            }

            // Notifikasi ke tim PMO & Manajemen
            if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                $pmoUsers = \App\Models\User::whereHas('roles', fn($q) => $q->whereIn('name', ['PMO', 'Project Manager', 'Lead Engineer']))->get();
                foreach ($pmoUsers as $pmo) {
                    \App\Models\Notification::create([
                        'user_id' => $pmo->id,
                        'title'   => \Illuminate\Support\Str::limit("Proyek Closed Won & In Progress: " . $project->name, 240),
                        'message' => \Illuminate\Support\Str::limit("Proyek '{$project->name}' (Klien: " . ($project->client ?: '-') . ") telah Closed Won dan otomatis beralih ke fase In Progress (Delivery PMO).", 240),
                        'url'     => route('projects.show', $project->id),
                        'is_read' => false,
                    ]);
                }
            }
        } elseif (str_contains($stageLower, 'lost') || $validated['sales_stage'] === 'Closed Lost' || (int)$validated['win_probability'] === 0) {
            $project->status = 'Cancelled';
            $project->sales_stage = 'Closed Lost';
            $project->win_probability = 0;

            if ($request->filled('lost_reason')) {
                $project->lost_reason = $request->input('lost_reason');
            }
            if ($request->filled('lost_competitor')) {
                $project->lost_competitor = $request->input('lost_competitor');
            }
            if ($request->filled('primary_factor')) {
                $analysisPayload = [
                    'primary_factor'          => $request->input('primary_factor', 'Harga / Komersial'),
                    'competitor_winner'       => $request->input('lost_competitor', '-') ?: '-',
                    'competitor_price'        => $request->filled('competitor_price') ? (float)$request->input('competitor_price') : null,
                    'our_price'               => $project->contract_value,
                    'turning_point'           => $request->input('turning_point'),
                    'gap_our_weakness'        => $request->input('gap_our_weakness'),
                    'gap_competitor_strength' => $request->input('gap_competitor_strength'),
                    'lessons_learned'         => $request->input('lost_reason') ?: $request->input('lessons_learned'),
                    'future_strategy'         => $request->input('future_strategy'),
                    'evaluated_by'            => auth()->user()?->name ?: 'Sales Team',
                    'evaluated_at'            => now()->format('Y-m-d H:i:s'),
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'lost_analysis')) {
                    $project->lost_analysis = $analysisPayload;
                } else {
                    $project->lost_reason = json_encode($analysisPayload);
                }
            }
        }

        $project->save();

        $msg = (str_contains($stageLower, 'won') || $validated['sales_stage'] === 'Closed Won')
            ? "Status proyek berhasil diubah ke Closed Won dan otomatis dipindahkan ke status In Progress!"
            : "Pipeline Sales & Opportunity berhasil diperbarui!";
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'project' => $project->fresh(['bdm'])]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Update Status / Lifecycle Stage Langsung dari Tampilan Detail
     */
    public function updateStageDirect(Request $request, Project $project)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:Draft,Opportunity,In Progress,Pending,Completed',
        ]);

        $newStatus = $validated['status'];
        $updateData = ['status' => $newStatus];

        if ($newStatus === 'Draft') {
            $updateData['stage'] = 'Acquire';
        } elseif ($newStatus === 'Opportunity') {
            $updateData['stage'] = 'Acquire';
            $updateData['sales_stage'] = $project->sales_stage ?: 'Proposal Submission';
        } elseif ($newStatus === 'In Progress') {
            $updateData['stage'] = 'Deliver';
            if ($project->progress < 10) {
                $updateData['progress'] = 15;
            }
            if (empty($project->handover_status) || in_array($project->handover_status, ['Draft', 'Pending'])) {
                $updateData['handover_status'] = 'Submitted';
                $updateData['handover_submitted_at'] = now();
            }
        } elseif ($newStatus === 'Pending') {
            // keep stage
        } elseif ($newStatus === 'Completed') {

            $updateData['stage'] = 'Deliver';
            $updateData['progress'] = 100;
            $updateData['sales_stage'] = 'Closed Won';

            $handoverData = is_array($project->handover_data) ? $project->handover_data : (json_decode($project->handover_data ?? '', true) ?: []);
            $handoverData['completion'] = [
                'completed'         => true,
                'completed_at'      => now()->format('d M Y H:i'),
                'completed_by'      => auth()->user() ? auth()->user()->name : ($project->sales_name ?: 'Sales'),
                'completed_user_id' => auth()->id(),
            ];
            $updateData['handover_data'] = $handoverData;
        }

        $project->update($updateData);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "Status proyek berhasil diubah ke '{$newStatus}'.", 'project' => $project->fresh()]);
        }

        return back()->with('success', "Status proyek berhasil diubah menjadi '{$newStatus}'.");
    }

    /**
     * Update Estimasi & Data Proyek (Meta Banner)
     */
    public function updateMeta(Request $request, Project $project)
    {
        if ($request->has('contract_value')) {
            $rawContract = preg_replace('/[^\d]/', '', (string)$request->input('contract_value'));
            $request->merge(['contract_value' => $rawContract !== '' ? (float)$rawContract : null]);
        }

        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'contract_value' => 'nullable|numeric|min:0',
            'start_date'     => 'nullable|date',
            'deadline'       => 'nullable|date',
            'description'    => 'nullable|string|max:1000',
        ]);

        $authUser = auth()->user();
        $userRoles = $authUser && method_exists($authUser, 'roles') ? $authUser->roles->pluck('name')->toArray() : [];
        $isExecutive = \App\Helpers\ScopeHelper::isExecutive($authUser);
        $canAssignSales = !$isExecutive && $authUser && (
            !empty(array_intersect(['Sales', 'Account Manager', 'Admin', 'Super Admin', 'Admin Support'], $userRoles))
            || ($project->created_by == $authUser->id)
            || ($project->sales_name && str_contains(strtolower($project->sales_name), strtolower($authUser->name)))
        );
        abort_unless($canAssignSales, 403, 'Hanya Sales pemilik proyek atau Admin yang berhak mengubah nama dan estimasi proyek.');

        $updateData = ['name' => $validated['name']];
        if ($request->has('contract_value')) {
            $updateData['contract_value'] = $validated['contract_value'];
        }
        if ($request->has('start_date')) {
            $updateData['start_date'] = $validated['start_date'];
        }
        if ($request->has('deadline')) {
            $updateData['deadline'] = $validated['deadline'];
        }
        if ($request->has('description')) {
            $updateData['description'] = $validated['description'];
        }

        $project->update($updateData);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Data dan estimasi proyek berhasil diperbarui.', 'project' => $project->fresh()]);
        }

        return back()->with('success', 'Data dan estimasi proyek berhasil diperbarui.');
    }

    public function getData()
    {
        $projects = Project::with(['tasks:id,project_id,progress,status'])
            ->where(function($q) {
                $q->whereNull('project_type')->orWhere('project_type', '!=', 'Meeting / Internal');
            })
            ->get()->map(function($project) {
            return [
                'id'                 => $project->id,
                'name'               => $project->name,
                'client'             => $project->client,
                'sales_name'         => $project->sales_name,
                'location'           => $project->location,
                'project_type'       => $project->project_type,
                'visit_schedule'     => $project->visit_schedule,
                'start_date'         => $project->start_date ? $project->start_date->format('Y-m-d') : null,
                'deadline'           => $project->deadline ? $project->deadline->format('Y-m-d') : null,
                'duration_days'      => $project->duration_days,
                'duration_formatted' => $project->duration_formatted,
                'status'             => $project->status,
                'progress'           => $project->progress,
            ];
        });

        return response()->json($projects);
    }

    /**
     * Serah Terima Lanjutan dari PMO ke Managed Service (untuk proyek bertipe dual-scope / 'both')
     * Setelah pekerjaan implementasi fisik selesai, PMO menyerahkan kelanjutan operasional & SLA ke tim Managed Service.
     */
    public function handoverToMs(Request $request, Project $project)
    {
        $authUser = auth()->user();
        $canHandover = $authUser && (
            \App\Helpers\ScopeHelper::isPmo($authUser)
            || ($project->pm_id && $project->pm_id == $authUser->id)
            || \App\Helpers\ScopeHelper::isExecutive($authUser)
            || ($project->creator && $project->creator->id == $authUser->id)
            || ($project->sales_id && $project->sales_id == $authUser->id)
            || $authUser->hasRole('Super Admin')
        );
        abort_unless($canHandover, 403, 'Handover ke Managed Service hanya dapat dilakukan oleh PMO / Project Manager atau Management.');

        $validated = $request->validate([
            'ms_lead_id'   => 'nullable|exists:users,id',
            'ms_lead_name' => 'nullable|string|max:255',
            'notes'        => 'nullable|string|max:1000',
        ]);

        $msLead = null;
        if (!empty($validated['ms_lead_id'])) {
            $msLead = User::find($validated['ms_lead_id']);
        }
        if (!$msLead) {
            $msLead = User::where('name', 'like', '%Nugraha%')
                ->orWhere('name', 'like', '%Rizky%')
                ->orWhere('name', 'like', '%Lead%')
                ->first();
        }

        $msLeadName = $msLead ? $msLead->name : ($validated['ms_lead_name'] ?: 'Lead Managed Service');
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];

        $now = now()->format('d M Y H:i');
        $handoverData['ms_handover'] = [
            'handed_over'    => true,
            'handed_over_at' => $now,
            'handed_over_by' => $authUser ? $authUser->name : ($project->pm ? $project->pm->name : 'PMO Delivery'),
            'ms_lead_id'     => $msLead ? $msLead->id : null,
            'ms_lead_name'   => $msLeadName,
            'notes'          => $validated['notes'] ?? 'Pekerjaan implementasi telah selesai. Dilanjutkan serah terima pemeliharaan & Managed Service.',
            'ms_engineers'   => $handoverData['ms_handover']['ms_engineers'] ?? [],
        ];

        // Tetap 'In Progress' di sisi sales, stage beralih ke 'Operate'
        $project->updateQuietly([
            'stage'         => 'Operate',
            'handover_data' => $handoverData,
        ]);

        // Buat tiket task untuk tim Managed Service jika belum ada
        $existingMsTask = Task::where('project_id', $project->id)
            ->where('title', 'like', '%Managed Service%')
            ->first();

        if (!$existingMsTask) {
            $msTask = Task::create([
                'title'       => 'Operasional & Maintenance (Managed Service): ' . $project->name,
                'description' => 'Tugas operasional SLA & Managed Service pasca implementasi untuk klien ' . ($project->client ?: '-') . '. Catatan Handover PMO: ' . ($validated['notes'] ?? '-'),
                'status'      => 'Assigned',
                'priority'    => 'High',
                'progress'    => 0,
                'start_date'  => now()->toDateString(),
                'deadline'    => $project->deadline ?: now()->addDays(30)->toDateString(),
                'engineer_id' => $msLead ? $msLead->id : null,
                'project_id'  => $project->id,
                'created_by'  => auth()->id(),
            ]);

            if ($msLead && \Illuminate\Support\Facades\Schema::hasTable('task_user')) {
                $msTask->engineers()->sync([$msLead->id]);
            }
        }

        // Kirim notifikasi ke Lead Managed Service
        if ($msLead && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            \App\Models\Notification::create([
                'user_id' => $msLead->id,
                'title'   => 'Serah Terima Managed Service: ' . $project->name,
                'message' => 'Proyek "' . $project->name . '" telah selesai tahap implementasi dan diserahterimakan oleh PMO ke Tim Managed Service. Silakan lakukan penugasan teknisi pemeliharaan.',
                'url'     => route('projects.show', $project->id),
                'is_read' => false,
            ]);
        }

        $msg = "Proyek berhasil diserahterimakan ke Tim Managed Service ({$msLeadName})! Status proyek tetap In Progress sampai masa kontrak/operasional tuntas.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'project' => $project->fresh()]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Pengesahan Serah Terima Resmi Proyek ke PMO & Tim Operasional (Gerbang Handover Gateway)
     * Hanya dapat dijalankan setelah Sales mencapai tahap 'Closed Won'.
     */
    public function confirmHandoverPmo(Request $request, Project $project)
    {
        $authUser = auth()->user();
        $userRoles = $authUser && method_exists($authUser, 'roles') ? $authUser->roles->pluck('name')->toArray() : [];
        $canConfirm = $authUser && (
            \App\Helpers\ScopeHelper::isPmo($authUser)
            || \App\Helpers\ScopeHelper::isExecutive($authUser)
            || ($project->sales_id && $project->sales_id == $authUser->id)
            || ($project->created_by == $authUser->id)
            || !empty(array_intersect(['Super Admin', 'Admin', 'Director', 'Direktur', 'HD / Direktur', 'Division Head', 'Head Divisi', 'Group Leader Delivery & Operation', 'PMO', 'Project Manager'], $userRoles))
        );
        abort_unless($canConfirm, 403, 'Pengesahan Serah Terima Proyek resmi hanya dapat dilakukan oleh PMO, Sales terkait, atau Manajemen.');

        abort_unless($project->sales_stage === 'Closed Won', 422, 'Serah terima resmi ke PMO hanya dapat disahkan setelah proyek mencapai tahap Closed Won (Deal).');

        $validated = $request->validate([
            'pm_id'          => 'nullable|exists:users,id',
            'handover_notes' => 'nullable|string|max:1000',
        ]);

        $isMs = ($project->handover_target === 'managed_service')
            || str_contains(strtolower($project->name), 'pemeliharaan')
            || str_contains(strtolower($project->name), 'maintenance')
            || str_contains(strtolower($project->project_type ?? ''), 'managed service');

        if ($isMs) {
            $updateData = [
                'handover_target'            => 'managed_service',
                'commercial_handover_status' => 'Approved',
                'commercial_handover_at'     => now(),
                'commercial_handover_by'     => $authUser->id,
                'status'                     => 'Active',
                'stage'                      => 'Operate',
                'ms_handover_status'         => 'Accepted',
                'ms_accepted_at'             => now(),
                'ms_accepted_by'             => $authUser->id,
            ];

            $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
            $handoverData['ms_handover'] = [
                'confirmed'    => true,
                'confirmed_at' => now()->format('d M Y H:i'),
                'confirmed_by' => $authUser->name,
                'notes'        => $validated['handover_notes'] ?? 'Kontrak Managed Service & Pemeliharaan resmi diserahterimakan langsung ke Tim Managed Service.',
            ];
            $updateData['handover_data'] = $handoverData;

            $project->update($updateData);

            // Notifikasi ke Tim Managed Service
            if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
                $msUsers = User::whereHas('roles', function($q) {
                    $q->whereIn('name', ['Managed Service', 'Lead Maintenance', 'Lead Engineer', 'Director', 'Direktur']);
                })->get();

                foreach ($msUsers as $ms) {
                    \App\Models\Notification::create([
                        'user_id' => $ms->id,
                        'title'   => \Illuminate\Support\Str::limit("Aktivasi Kontrak Managed Service: {$project->name}", 240),
                        'message' => \Illuminate\Support\Str::limit("Kontrak '{$project->name}' (Klien: " . ($project->client ?: '-') . ") resmi disahkan & diserahkan ke Tim Managed Service untuk operasional & pemeliharaan.", 240),
                        'url'     => route('ms.dashboard'),
                        'is_read' => false,
                    ]);
                }
            }

            return back()->with('success', 'Pengesahan serah terima kontrak Managed Service berhasil! Proyek kini aktif berjalan di modul Managed Service.');
        }

        $updateData = [
            'commercial_handover_status' => 'Approved',
            'commercial_handover_at'     => now(),
            'commercial_handover_by'     => $authUser->id,
            'status'                     => 'In Progress',
            'stage'                      => 'Deliver',
        ];

        if (!empty($validated['pm_id'])) {
            $updateData['pm_id'] = $validated['pm_id'];
        }

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $handoverData['pmo_handover'] = [
            'confirmed'    => true,
            'confirmed_at' => now()->format('d M Y H:i'),
            'confirmed_by' => $authUser->name,
            'notes'        => $validated['handover_notes'] ?? 'Proyek resmi diserahterimakan ke PMO untuk pelaksanaan delivery & operasional lapangan.',
        ];
        $updateData['handover_data'] = $handoverData;

        $project->update($updateData);

        // Notifikasi ke Project Manager jika terdaftar
        if ($project->pm_id && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            \App\Models\Notification::create([
                'user_id' => $project->pm_id,
                'title'   => \Illuminate\Support\Str::limit("Pengesahan Serah Terima Proyek: {$project->name}", 240),
                'message' => \Illuminate\Support\Str::limit("Proyek '{$project->name}' (Klien: " . ($project->client ?: '-') . ") telah resmi disahkan untuk dieksekusi oleh PMO. Anda bertindak sebagai Project Manager.", 240),
                'url'     => route('projects.show', $project->id),
                'is_read' => false,
            ]);
        }

        return back()->with('success', 'Pengesahan serah terima resmi ke PMO berhasil dilakukan. Proyek kini aktif berjalan di fase Delivery / Operasional.');
    }

    /**
     * Penugasan Teknisi Managed Service oleh Lead Managed Service
     */
    public function assignMsEngineer(Request $request, Project $project)
    {
        $validated = $request->validate([
            'engineer_ids'   => 'required|array|min:1',
            'engineer_ids.*' => 'exists:users,id',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $engineers = User::whereIn('id', $validated['engineer_ids'])->get();
        $engineerNames = $engineers->pluck('name')->toArray();

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $msHandover = $handoverData['ms_handover'] ?? [];
        $msHandover['ms_engineers'] = $engineerNames;
        $msHandover['ms_engineer_ids'] = $validated['engineer_ids'];
        $msHandover['assigned_at'] = now()->format('d M Y H:i');
        $msHandover['assigned_by'] = auth()->user() ? auth()->user()->name : 'Lead Managed Service';
        $msHandover['engineer_notes'] = $validated['notes'] ?? null;

        $handoverData['ms_handover'] = $msHandover;
        $project->handover_data = $handoverData;
        $project->save();

        // Update task Managed Service dengan engineer yang ditugaskan
        $msTask = Task::where('project_id', $project->id)
            ->where('title', 'like', '%Managed Service%')
            ->first();

        if ($msTask) {
            $msTask->update([
                'engineer_id' => $validated['engineer_ids'][0] ?? null,
                'status'      => 'Assigned',
            ]);
            if (\Illuminate\Support\Facades\Schema::hasTable('task_user')) {
                $msTask->engineers()->sync($validated['engineer_ids']);
            }
        }

        // Kirim notifikasi ke teknisi MS yang ditugaskan
        if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            foreach ($engineers as $eng) {
                \App\Models\Notification::create([
                    'user_id' => $eng->id,
                    'title'   => 'Penugasan Managed Service: ' . $project->name,
                    'message' => 'Anda ditugaskan sebagai teknisi Managed Service & Maintenance untuk proyek "' . $project->name . '" (Klien: ' . ($project->client ?: '-') . ').',
                    'url'     => route('projects.show', $project->id),
                    'is_read' => false,
                ]);
            }
        }

        $msg = 'Teknisi Managed Service (' . implode(', ', $engineerNames) . ') berhasil ditugaskan!';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'project' => $project->fresh()]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Hitung ulang status project secara otomatis berdasarkan tasks.
     * - Tidak ada task / semua 0%  → Planning
     * - Ada task yang berjalan     → On Progress
     * - Semua task Completed       → Completed
     */
    private function recalculateStatus(Project $project): void
    {
        $tasks = $project->tasks;

        if ($tasks->isEmpty()) {
            $status = 'Planning';
        } elseif ($tasks->every(fn($t) => $t->status === 'Completed')) {
            $status = 'Completed';
        } else {
            $status = 'On Progress';
        }

        $project->updateQuietly(['status' => $status]);
    }
}