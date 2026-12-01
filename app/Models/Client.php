<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Client extends Model
{
    protected $guarded = ['id'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'client', 'name');
    }

    /**
     * Ekstrak metadata klien secara aman dan konsisten dari model Project.
     */
    private static function extractClientPayloadFromProject(Project $project): ?array
    {
        $projName = trim((string) ($project->name ?? ''));
        $excludedProjNames = [
            'DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti',
            'SLA aa', 'SLA a', 'Layanan SLA & Maintenance Support',
            'Cisco Training', 'Internal / Umum',
            'Sample Dummy Project', 'Dummy MS Project',
        ];
        if (
            in_array($projName, $excludedProjNames, true) ||
            str_contains($projName, '- On Going Project') ||
            str_contains($projName, '- Closed Project')
        ) {
            return null;
        }

        $clientName = trim(preg_replace('/\s+/', ' ', (string) ($project->client ?? '')));
        if ($clientName === '' || in_array(mb_strtolower($clientName, 'UTF-8'), ['-', 'internal / umum', 'client ipnet', 'n/a'], true)) {
            return null;
        }

        $hd = is_array($project->handover_data) ? $project->handover_data : [];
        $picName = trim((string) ($project->customer_pic_technical ?: ($hd['customer_pic'] ?? '')));
        $picBusiness = trim((string) ($project->customer_pic_business ?? ''));
        $picPhone = trim((string) ($hd['customer_pic_phone'] ?? ''));
        $picEmail = trim((string) ($hd['customer_pic_email'] ?? ''));

        if ($picName === '' && $picBusiness !== '' && !preg_match('/^[0-9+\-\s()]{6,}$/', $picBusiness)) {
            $picName = $picBusiness;
        }
        if ($picPhone === '' && $picBusiness !== '' && preg_match('/^[0-9+\-\s()]{6,}$/', $picBusiness)) {
            $picPhone = $picBusiness;
        }
        if ($picEmail === '' && !empty($project->customer_pic_finance) && filter_var(trim((string) $project->customer_pic_finance), FILTER_VALIDATE_EMAIL)) {
            $picEmail = trim((string) $project->customer_pic_finance);
        }
        if ($picName === '-') $picName = '';
        if ($picPhone === '-') $picPhone = '';

        $address = trim((string) ($project->location ?? ''));
        if ($address === '-') $address = '';

        return [
            'key'        => mb_strtolower($clientName, 'UTF-8'),
            'name'       => $clientName,
            'department' => !empty($hd['department']) ? trim((string) $hd['department']) : null,
            'pic_name'   => $picName !== '' ? $picName : null,
            'phone'      => $picPhone !== '' ? $picPhone : null,
            'email'      => $picEmail !== '' ? $picEmail : null,
            'address'    => $address !== '' ? $address : null,
            'created_by' => $project->created_by ?: $project->pm_id,
        ];
    }

    /**
     * Terapkan payload ke record Client yang sudah ada (hanya isi field kosong) atau buat baru.
     */
    private static function upsertClientPayload(array $payload, ?self $existing): self
    {
        if ($existing) {
            $updates = [];
            foreach (['pic_name', 'phone', 'email', 'address'] as $field) {
                if (empty($existing->{$field}) && !empty($payload[$field])) {
                    $updates[$field] = $payload[$field];
                }
            }
            if (!empty($updates)) {
                $existing->update($updates);
            }
            return $existing;
        }

        return self::create([
            'name'       => $payload['name'],
            'department' => $payload['department'],
            'pic_name'   => $payload['pic_name'],
            'phone'      => $payload['phone'],
            'email'      => $payload['email'],
            'address'    => $payload['address'],
            'created_by' => $payload['created_by'],
        ]);
    }

    /**
     * Sinkronisasi 1 proyek PMO / Managed Service ke tabel clients secara non-destruktif
     * (tidak pernah menghapus atau menimpa data klien yang sudah diisi sebelumnya).
     */
    public static function syncSingleProject(?Project $project): ?self
    {
        if (!$project || !Schema::hasTable('clients')) {
            return null;
        }

        $payload = self::extractClientPayloadFromProject($project);
        if (!$payload) {
            return null;
        }

        $existing = self::whereRaw('LOWER(TRIM(name)) = ?', [$payload['key']])->first();
        return self::upsertClientPayload($payload, $existing);
    }

    /**
     * Tarik & sinkronkan seluruh klien riil dari proyek PMO & Managed Service ke tabel clients
     * secara aman tanpa menghapus atau menyembunyikan data klien yang sudah ada.
     */
    public static function syncFromProjects(): void
    {
        if (!Schema::hasTable('clients') || !Schema::hasTable('projects')) {
            return;
        }

        try {
            $dummyNames = [
                'DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti',
                'SLA aa', 'SLA a', 'Layanan SLA & Maintenance Support',
                'Cisco Training', 'Internal / Umum',
                'Sample Dummy Project', 'Dummy MS Project',
            ];

            $projects = Project::whereNotIn('name', $dummyNames)
                ->where('name', 'not like', '%- On Going Project%')
                ->where('name', 'not like', '%- Closed Project%')
                ->whereNotNull('client')
                ->where('client', '!=', '')
                ->whereNotIn('client', ['-', 'Internal / Umum', 'Client IPNET', 'N/A'])
                ->where(function ($q) {
                    $q->whereIn('stage', ['Deliver', 'Operate', 'Completed'])
                      ->orWhereIn('status', ['Active', 'In Progress', 'On Progress', 'On-Track', 'At-Risk', 'Delayed', 'Completed'])
                      ->orWhereIn('handover_target', ['pmo', 'managed_service', 'both'])
                      ->orWhere('ms_handover_status', 'Accepted')
                      ->orWhereIn('handover_status', ['Approved', 'Conditional', 'Submitted'])
                      ->orWhere('sales_stage', 'Closed Won')
                      ->orWhere('project_type', 'like', '%Managed Service%')
                      ->orWhere('project_type', 'like', '%Maintenance%')
                      ->orWhere('project_type', 'like', '%One-Time%')
                      ->orWhere('project_type', 'like', '%Turnkey%')
                      ->orWhere('project_type', 'like', '%Implementation%');
                })
                ->orderByDesc('updated_at')
                ->get();

            $existingMap = self::all()->keyBy(fn($c) => mb_strtolower(trim((string) $c->name), 'UTF-8'));

            foreach ($projects as $project) {
                $payload = self::extractClientPayloadFromProject($project);
                if (!$payload) {
                    continue;
                }
                $key = $payload['key'];
                $existing = $existingMap->get($key);
                $client = self::upsertClientPayload($payload, $existing);
                $existingMap->put($key, $client);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Client::syncFromProjects skipped: ' . $e->getMessage());
        }
    }
}
