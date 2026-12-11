<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManagedServiceTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'project_id',
        'client_name',
        'title',
        'description',
        'incident_date',
        'start_time',
        'end_time',
        'duration_hours',
        'type',
        'category',
        'priority',
        'status',
        'source',
        'reported_by',
        'contact_phone',
        'contact_email',
        'assigned_to',
        'asset_id',
        'sla_deadline',
        'resolved_at',
        'sla_met',
        'resolution_notes',
        'root_cause',
        'attachment_path',
        'attachments',
        'created_by',
    ];

    protected $casts = [
        'sla_deadline'  => 'datetime',
        'resolved_at'   => 'datetime',
        'incident_date' => 'datetime',
        'sla_met'       => 'boolean',
        'attachments'   => 'array',
    ];

    protected $appends = ['all_attachments', 'initial_attachments', 'bap_attachment'];

    /**
     * Serialize dates in the application timezone (Asia/Jakarta) so HTML date inputs
     * and JS views do not shift back by 7 hours into the previous day (UTC).
     */
    protected function serializeDate(\DateTimeInterface $date): string
    {
        return \Carbon\Carbon::instance($date)
            ->timezone(config('app.timezone', 'Asia/Jakarta'))
            ->format('Y-m-d\TH:i:sP');
    }

    /**
     * Gabungkan lampiran multiple (`attachments`) dan lampiran tunggal lama (`attachment_path`) secara aman tanpa menghilangkan data lama.
     */
    public function getAllAttachmentsAttribute(): array
    {
        $items = [];
        $seenPaths = [];

        $raw = $this->attachments;
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (is_array($raw)) {
            foreach ($raw as $entry) {
                $path = is_array($entry) ? ($entry['path'] ?? null) : (is_string($entry) ? $entry : null);
                if (!$path) {
                    continue;
                }
                $cleanPath = ltrim($path, '/');
                if (in_array($cleanPath, $seenPaths, true)) {
                    continue;
                }
                $seenPaths[] = $cleanPath;
                $name = is_array($entry) && !empty($entry['name']) ? $entry['name'] : basename($cleanPath);
                $ext = is_array($entry) && !empty($entry['ext'])
                    ? strtolower((string) $entry['ext'])
                    : strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
                $items[] = [
                    'path' => $cleanPath,
                    'url'  => asset('storage/' . $cleanPath),
                    'name' => $name,
                    'size' => is_array($entry) ? ($entry['size'] ?? null) : null,
                    'ext'  => strtoupper($ext ?: 'FILE'),
                ];
            }
        }

        if (!empty($this->attachment_path)) {
            $cleanLegacy = ltrim((string) $this->attachment_path, '/');
            if (!in_array($cleanLegacy, $seenPaths, true)) {
                $ext = strtolower(pathinfo($cleanLegacy, PATHINFO_EXTENSION));
                $items[] = [
                    'path' => $cleanLegacy,
                    'url'  => asset('storage/' . $cleanLegacy),
                    'name' => basename($cleanLegacy),
                    'size' => null,
                    'ext'  => strtoupper($ext ?: 'FILE'),
                ];
            }
        }

        return $items;
    }

    /**
     * Lampiran awal / Surat Tugas (selain berkas BAP yang diunggah setelah pekerjaan selesai).
     */
    public function getInitialAttachmentsAttribute(): array
    {
        $bapPath = $this->bap_attachment['path'] ?? null;
        return array_values(array_filter($this->all_attachments, function ($att) use ($bapPath) {
            $path = ltrim((string) ($att['path'] ?? ''), '/');
            if ($bapPath && $path === $bapPath) {
                return false;
            }
            if (str_starts_with($path, 'ms_cm_bap/')) {
                return false;
            }
            return true;
        }));
    }

    /**
     * Berkas BAP (Berita Acara Perbaikan) yang diunggah setelah pekerjaan selesai.
     */
    public function getBapAttachmentAttribute(): ?array
    {
        $raw = $this->attachments;
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (is_array($raw)) {
            foreach ($raw as $entry) {
                if (is_array($entry) && (($entry['doc_type'] ?? null) === 'bap' || str_starts_with(ltrim((string) ($entry['path'] ?? ''), '/'), 'ms_cm_bap/'))) {
                    $cleanPath = ltrim((string) $entry['path'], '/');
                    return [
                        'path' => $cleanPath,
                        'url'  => asset('storage/' . $cleanPath),
                        'name' => !empty($entry['name']) ? $entry['name'] : basename($cleanPath),
                        'size' => $entry['size'] ?? null,
                        'ext'  => strtoupper((string) ($entry['ext'] ?? pathinfo($cleanPath, PATHINFO_EXTENSION) ?: 'PDF')),
                    ];
                }
            }
        }
        if (!empty($this->attachment_path)) {
            $cleanLegacy = ltrim((string) $this->attachment_path, '/');
            if (str_starts_with($cleanLegacy, 'ms_cm_bap/')) {
                return [
                    'path' => $cleanLegacy,
                    'url'  => asset('storage/' . $cleanLegacy),
                    'name' => basename($cleanLegacy),
                    'size' => null,
                    'ext'  => strtoupper(pathinfo($cleanLegacy, PATHINFO_EXTENSION) ?: 'PDF'),
                ];
            }
        }
        return null;
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function assignedEngineer()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function asset()
    {
        return $this->belongsTo(ManagedServiceAsset::class, 'asset_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getSlaTierInfoAttribute(): ?array
    {
        if ($this->project && $this->project->sla_tier_info) {
            return $this->project->sla_tier_info;
        }

        if ($this->asset && $this->asset->sla_tier_info) {
            return $this->asset->sla_tier_info;
        }

        if ($this->client_name) {
            $matched = Project::where(function($q) {
                $q->where('client', 'like', "%{$this->client_name}%")
                  ->orWhere('name', 'like', "%{$this->client_name}%");
            })->whereNotNull('sla_tier')->first();

            if ($matched && $matched->sla_tier_info) {
                return $matched->sla_tier_info;
            }
        }

        return Project::getSlaTierDetails('Gold');
    }
}
