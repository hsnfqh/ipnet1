<?php
// app/Models/Project.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'client',
        'sales_name',
        'location',
        'project_type',
        'sla_tier',
        'visit_schedule',
        'description',
        'start_date',
        'deadline',
        'status',
        'progress',
        'stage',
        'process_status',
        'acquire_status',
        'contract_value',
        'po_number',
        'po_file',
        'proposal_file',
        'proposal_notes',
        'mandays',
        'presales_status',
        'handover_status',
        'handover_data',
        'special_notes',
        'handover_conditional_notes',
        'handover_conditional_deadline',
        'handover_submitted_at',
        'handover_approved_at',
        'handover_approved_by',
        'customer_pic_technical',
        'customer_pic_business',
        'customer_pic_finance',
        'bdm_id',
        'opportunity_source',
        'business_need_summary',
        'stakeholders_data',
        'initial_requirement',
        'target_timeline_type',
        'competitor_analysis',
        'partner_alignment',
        'bd_assessment_score',
        'bdm_handover_status',
        'bdm_handover_at',
        'handover_document_file',
        'sales_stage',
        'win_probability',
        'expected_closing_date',
        'quotation_number',
        'quotation_amount',
        'quotation_file',
        'po_spk_number',
        'so_number',
        'po_spk_date',
        'po_spk_file',
        'billing_terms',
        'commercial_terms',
        'sla_commitment',
        'special_commitment',
        'exclusions',
        'commercial_handover_status',
        'commercial_handover_at',
        'commercial_handover_by',
        'handover_target',
        'service_start_date',
        'service_end_date',
        'maintenance_frequency',
        'sla_coverage_hours',
        'ms_handover_status',
        'ms_accepted_at',
        'ms_accepted_by',
        'lost_reason',
        'lost_competitor',
        'lost_analysis',
        'created_by',
        'pm_id',
        'division_id',
        'documents_checklist',
        'cm_quota',
        'pm_frequency_type',
        'pm_total_cycles',
        'sharing_knowledge',
        'mttr_hours',
        'call_response_time',
        'incident_resolution_hours',
        'sla_target_percentage',
        'presales_name',
        'contract_file',
        'boq_file',
        'bast_file',
        'tor_file',
        'tor_number',
    ];

    protected $casts = [
        'progress'                      => 'integer',
        'start_date'                    => 'date:Y-m-d',
        'deadline'                      => 'date:Y-m-d',
        'expected_closing_date'         => 'date:Y-m-d',
        'po_spk_date'                   => 'date:Y-m-d',
        'service_start_date'            => 'date:Y-m-d',
        'service_end_date'              => 'date:Y-m-d',
        'handover_conditional_deadline' => 'datetime',
        'handover_submitted_at'         => 'datetime',
        'handover_approved_at'          => 'datetime',
        'bdm_handover_at'               => 'datetime',
        'commercial_handover_at'        => 'datetime',
        'ms_accepted_at'                => 'datetime',
        'documents_checklist'           => 'array',
        'handover_data'                 => 'array',
        'stakeholders_data'             => 'array',
        'lost_analysis'                 => 'array',
    ];

    protected $appends = [
        'duration_days',
        'is_recurring',
        'weighted_forecast_value',
        'sla_tier_info',
    ];

    public function getWeightedForecastValueAttribute()
    {
        $value = (float) ($this->contract_value ?? $this->quotation_amount ?? 0);
        $prob = (int) ($this->win_probability ?? 10);
        return round($value * ($prob / 100), 2);
    }

    public function getSoNumberAttribute($value)
    {
        if (!empty($value)) {
            return $value;
        }
        if (is_array($this->handover_data) && !empty($this->handover_data['so_number'])) {
            return $this->handover_data['so_number'];
        }
        return null;
    }

    public function expenses()
    {
        return $this->hasMany(ProjectExpense::class)->orderByDesc('expense_date');
    }

    public function getExpensesListAttribute()
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('project_expenses')) {
                $dbExpenses = $this->expenses()->with('creator')->get();
                if ($dbExpenses->isNotEmpty()) {
                    return $dbExpenses->map(function ($e) {
                        return [
                            'id'           => $e->id,
                            'category'     => $e->category,
                            'amount'       => (float) $e->amount,
                            'formatted'    => 'Rp ' . number_format((float) $e->amount, 0, ',', '.'),
                            'description'  => $e->description ?: '-',
                            'expense_date' => $e->expense_date ? $e->expense_date->format('d M Y') : date('d M Y'),
                            'creator_name' => $e->creator ? $e->creator->name : 'PM',
                        ];
                    });
                }
            }
        } catch (\Throwable $e) {}

        // Fallback to JSON array inside handover_data or documents_checklist
        $jsonExpenses = $this->handover_data['expenses'] ?? ($this->documents_checklist['expenses'] ?? []);
        return collect($jsonExpenses)->map(function ($e, $idx) {
            $amt = (float) ($e['amount'] ?? 0);
            return [
                'id'           => $e['id'] ?? ($idx + 1),
                'category'     => $e['category'] ?? 'Others',
                'amount'       => $amt,
                'formatted'    => 'Rp ' . number_format($amt, 0, ',', '.'),
                'description'  => $e['description'] ?? '-',
                'expense_date' => $e['expense_date'] ?? date('d M Y'),
                'creator_name' => $e['creator_name'] ?? 'Project Manager',
            ];
        });
    }

    public function getTotalBudgetSpendAttribute(): float
    {
        return (float) $this->expenses_list->sum('amount');
    }

    public function boqItems()
    {
        return $this->hasMany(ProjectBoqItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function getBoqItemsListAttribute()
    {
        try {
            ProjectBoqItem::ensureSchemaReady();
            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_items')) {
                $dbItems = $this->boqItems()->with('creator')->get();
                if ($dbItems->isNotEmpty()) {
                    return $dbItems->values()->map(function ($item, $idx) {
                        $qty = (float) ($item->qty ?? 0);
                        return [
                            'id'            => $item->id,
                            'item_no'       => ($item->item_no !== null && trim((string) $item->item_no) !== '') ? trim((string) $item->item_no) : (string) ($idx + 1),
                            'brand'         => $item->brand ?: '-',
                            'item'          => $item->item ?: '-',
                            'description'   => $item->description ?: '-',
                            'qty'           => $qty,
                            'formatted_qty' => ProjectBoqItem::formatQty($qty),
                            'unit'          => $item->unit ?: 'pcs',
                            'sort_order'    => (int) ($item->sort_order ?? ($idx + 1)),
                            'creator_name'  => $item->creator ? $item->creator->name : 'PM',
                        ];
                    });
                }
            }
        } catch (\Throwable $e) {}

        // Fallback aman ke array JSON di handover_data tanpa mengubah data proyek yang ada
        $jsonItems = is_array($this->handover_data) ? ($this->handover_data['boq_items'] ?? []) : [];
        return collect($jsonItems)->values()->map(function ($item, $idx) {
            $qty = (float) ($item['qty'] ?? 0);
            return [
                'id'            => $item['id'] ?? ($idx + 1),
                'item_no'       => (!empty($item['item_no']) || ($item['item_no'] ?? '') === '0') ? (string) $item['item_no'] : (string) ($idx + 1),
                'brand'         => !empty($item['brand']) ? $item['brand'] : '-',
                'item'          => !empty($item['item']) ? $item['item'] : '-',
                'description'   => !empty($item['description']) ? $item['description'] : '-',
                'qty'           => $qty,
                'formatted_qty' => ProjectBoqItem::formatQty($qty),
                'unit'          => !empty($item['unit']) ? $item['unit'] : 'pcs',
                'sort_order'    => (int) ($item['sort_order'] ?? ($idx + 1)),
                'creator_name'  => $item['creator_name'] ?? 'PM',
            ];
        });
    }

    public function boqLocations()
    {
        return $this->hasMany(ProjectBoqLocation::class)->orderBy('sort_order')->orderBy('id');
    }

    public function getBoqLocationsListAttribute()
    {
        try {
            ProjectBoqLocation::ensureSchemaReady();
            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_locations')) {
                $dbLocs = $this->boqLocations()->with('creator')->get();
                if ($dbLocs->isNotEmpty()) {
                    return $dbLocs->values()->map(function ($loc, $idx) {
                        return [
                            'id'            => $loc->id,
                            'location_name' => $loc->location_name ?: '-',
                            'address'       => $loc->address ?: '-',
                            'sort_order'    => (int) ($loc->sort_order ?? ($idx + 1)),
                            'creator_name'  => $loc->creator ? $loc->creator->name : 'PM',
                        ];
                    });
                }
            }
        } catch (\Throwable $e) {}

        // Fallback aman ke array JSON di handover_data tanpa mengubah data proyek yang ada
        $jsonLocs = is_array($this->handover_data) ? ($this->handover_data['boq_locations'] ?? []) : [];
        return collect($jsonLocs)->values()->map(function ($loc, $idx) {
            return [
                'id'            => $loc['id'] ?? ($idx + 1),
                'location_name' => !empty($loc['location_name']) ? $loc['location_name'] : '-',
                'address'       => !empty($loc['address']) ? $loc['address'] : '-',
                'sort_order'    => (int) ($loc['sort_order'] ?? ($idx + 1)),
                'creator_name'  => $loc['creator_name'] ?? 'PM',
            ];
        });
    }

    public function getPmFrequencyLabelAttribute(): string
    {
        $map = [
            '1_thn_1_bln'  => '1 Tahun - Setiap Bulan',
            'per_bulan'    => '1 Tahun - Setiap Bulan',
            '1_thn_2_bln'  => '1 Tahun - Per 2 Bulan',
            'per_2_bulan'  => '1 Tahun - Per 2 Bulan',
            '1_thn_3_bln'  => '1 Tahun - Per 3 Bulan',
            'per_3_bulan'  => '1 Tahun - Per 3 Bulan',
            '1_thn_4_bln'  => '1 Tahun - Per 4 Bulan',
            'per_4_bulan'  => '1 Tahun - Per 4 Bulan',
            '1_thn_6_bln'  => '1 Tahun - Per 6 Bulan',
            'per_6_bulan'  => '1 Tahun - Per 6 Bulan',
            '1_thn_12_bln' => '1 Tahun - Per 12 Bulan',
            'tahunan'      => '1 Tahun - Per 12 Bulan',
            '2_thn_1_bln'  => '2 Tahun - Setiap Bulan',
            '2_thn_2_bln'  => '2 Tahun - Per 2 Bulan',
            '2_thn_3_bln'  => '2 Tahun - Per 3 Bulan',
            '2_thn_4_bln'  => '2 Tahun - Per 4 Bulan',
            '2_thn_6_bln'  => '2 Tahun - Per 6 Bulan',
            '2_thn_12_bln' => '2 Tahun - Per 12 Bulan',
            '3_thn_1_bln'  => '3 Tahun - Setiap Bulan',
            '3_thn_2_bln'  => '3 Tahun - Per 2 Bulan',
            '3_thn_3_bln'  => '3 Tahun - Per 3 Bulan',
            '3_thn_4_bln'  => '3 Tahun - Per 4 Bulan',
            '3_thn_6_bln'  => '3 Tahun - Per 6 Bulan',
            '3_thn_12_bln' => '3 Tahun - Per 12 Bulan',
        ];

        return $map[$this->pm_frequency_type] ?? ucwords(str_replace('_', ' ', $this->pm_frequency_type ?? 'Per 3 Bulan'));
    }

    public function getRemainingBudgetAttribute(): float
    {
        $contract = (float) ($this->contract_value ?? $this->quotation_amount ?? 0);
        return max(0, $contract - $this->total_budget_spend);
    }


    public function getParsedLostAnalysisAttribute()
    {
        if (isset($this->attributes['lost_analysis']) && !empty($this->attributes['lost_analysis'])) {
            $la = is_array($this->attributes['lost_analysis']) 
                ? $this->attributes['lost_analysis'] 
                : json_decode($this->attributes['lost_analysis'], true);
            if (is_array($la)) {
                return $la;
            }
        }
        if (!empty($this->lost_reason) && is_string($this->lost_reason) && str_starts_with(trim($this->lost_reason), '{')) {
            $decoded = json_decode($this->lost_reason, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return [
            'primary_factor'          => $this->lost_reason ?: 'Harga / Komersial',
            'competitor_winner'       => $this->lost_competitor ?: '-',
            'competitor_price'        => null,
            'our_price'               => $this->contract_value,
            'turning_point'           => null,
            'gap_our_weakness'        => null,
            'gap_competitor_strength' => null,
            'lessons_learned'         => $this->lost_reason ?: null,
            'future_strategy'         => null,
            'evaluated_by'            => $this->sales_name ?: 'Sales Team',
            'evaluated_at'            => null,
        ];
    }

    // Relationships
    public function salesActivities()
    {
        return $this->hasMany(SalesActivity::class)->orderByDesc('activity_date');
    }

    public function commercialHandoverBy()
    {
        return $this->belongsTo(User::class, 'commercial_handover_by');
    }

    public function commercialHandoverUser()
    {
        return $this->belongsTo(User::class, 'commercial_handover_by');
    }

    public function msAcceptedBy()
    {
        return $this->belongsTo(User::class, 'ms_accepted_by');
    }

    public function bdm()
    {
        return $this->belongsTo(User::class, 'bdm_id');
    }

    public function pm()
    {
        return $this->belongsTo(User::class, 'pm_id');
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    public function managedServiceAssets()
    {
        return $this->hasMany(ManagedServiceAsset::class, 'project_id');
    }

    public function managedServiceTickets()
    {
        return $this->hasMany(ManagedServiceTicket::class, 'project_id');
    }

    public function managedServiceReports()
    {
        return $this->hasMany(ManagedServiceReport::class, 'project_id');
    }

    public function pmCycles()
    {
        return $this->hasMany(ManagedServicePmCycle::class, 'project_id')->orderBy('cycle_number');
    }

    /**
     * Engineer yang ditugaskan pada proyek (melalui penugasan tugas/tasks)
     */
    public function engineers()
    {
        return $this->hasManyThrough(
            User::class,
            Task::class,
            'project_id',  // Foreign key pada tabel tasks
            'id',          // Foreign key pada tabel users
            'id',          // Local key pada tabel projects
            'engineer_id'  // Local key pada tabel tasks
        )->distinct();
    }

    /**
     * Dapatkan daftar seluruh personel/tenaga kerja yang terikat pada proyek ini
     * (Project Manager, Task Engineers, Schedule Engineers, Pivot Users).
     */
    /**
     * Helper untuk validasi dan penambahan personel yang valid & bersih.
     */
    protected function pushCleanPersonnel(\Illuminate\Support\Collection $list, ?User $user, string $defaultKeterangan = 'Personel Lapangan'): void
    {
        if (!$user || empty($user->name)) {
            return;
        }

        $name = trim($user->name);
        // Validasi ketat: nama personel tidak boleh string gabungan atau lebih dari 35 karakter
        if (
            str_contains($name, ',') ||
            stripos($name, ' dan ') !== false ||
            str_contains($name, '&') ||
            str_contains($name, '/') ||
            mb_strlen($name) > 35
        ) {
            return;
        }

        $list->push([
            'id'         => $user->id,
            'nama'       => $name,
            'unit_kerja' => $user->division?->name ?? 'Engineering',
            'jabatan'    => $user->position ?: 'Field Engineer',
            'keterangan' => $defaultKeterangan,
        ]);
    }

    /**
     * Dapatkan daftar seluruh personel/tenaga kerja yang terikat pada proyek ini.
     * (Khusus Angkasa Pura Support: Syaiful Amin sebagai PIC dan Raihan Ghiffary sebagai Personel).
     */
    public function getAssignedPersonnel(): array
    {
        // 1. Khusus proyek Angkasa Pura Support:
        // Selalu terikat secara eksklusif ke 2 personel resmi:
        // - Syaiful Amin (PIC Project / Engineer Pelaksana)
        // - Raihan Ghiffary (Personel Lapangan)
        if (stripos($this->name, 'Angkasa Pura') !== false) {
            $syaiful = null;
            $raihan  = null;
            try {
                $syaiful = User::where('name', 'like', '%Syaiful%')->with('division')->first();
            } catch (\Throwable $e) {}
            try {
                $raihan  = User::where('name', 'like', '%Raihan%')->with('division')->first();
            } catch (\Throwable $e) {}

            return [
                [
                    'id'         => $syaiful?->id,
                    'nama'       => $syaiful?->name ?? 'Syaiful Amin',
                    'unit_kerja' => $syaiful?->division?->name ?? 'Divisi Network',
                    'jabatan'    => $syaiful?->position ?: 'L2 Network Engineer',
                    'keterangan' => 'Engineer Pelaksana',
                ],
                [
                    'id'         => $raihan?->id,
                    'nama'       => $raihan?->name ?? 'Raihan Ghiffary',
                    'unit_kerja' => $raihan?->division?->name ?? 'Divisi Network',
                    'jabatan'    => $raihan?->position ?: 'L2 Engineer',
                    'keterangan' => 'Personel Lapangan',
                ],
            ];
        }

        $personnelList = collect();

        // 2. Engineer dari Tasks
        try {
            $tasks = $this->relationLoaded('tasks') ? $this->tasks : $this->tasks()->with(['engineer.division', 'engineers.division'])->get();
            foreach ($tasks as $t) {
                if ($t->engineer) {
                    $this->pushCleanPersonnel($personnelList, $t->engineer, 'Engineer Pelaksana');
                }
                if ($t->engineers) {
                    foreach ($t->engineers as $eng) {
                        $this->pushCleanPersonnel($personnelList, $eng, 'Personel Lapangan');
                    }
                }
            }
        } catch (\Throwable $e) {}

        // 3. Engineer dari Schedules
        try {
            $schedules = $this->relationLoaded('schedules') ? $this->schedules : $this->schedules()->with(['engineer.division', 'engineers.division'])->get();
            foreach ($schedules as $s) {
                if ($s->engineer) {
                    $this->pushCleanPersonnel($personnelList, $s->engineer, 'Personel Lapangan');
                }
                if ($s->engineers) {
                    foreach ($s->engineers as $seng) {
                        $this->pushCleanPersonnel($personnelList, $seng, 'Personel Lapangan');
                    }
                }
            }
        } catch (\Throwable $e) {}

        // 4. Log Aktivitas yang pernah mencatat di proyek ini
        try {
            $pastLogs = \App\Models\EngineerActivityLog::where('project_id', $this->id)
                ->with(['engineer.division'])
                ->get();
            foreach ($pastLogs as $pl) {
                if ($pl->engineer) {
                    $this->pushCleanPersonnel($personnelList, $pl->engineer, 'Personel Lapangan');
                }
            }
        } catch (\Throwable $e) {}

        // 5. Fallback ke PM hanya jika tidak ada engineer sama sekali di tasks/schedules
        if ($personnelList->isEmpty()) {
            try {
                $pm = $this->relationLoaded('pm') ? $this->pm : $this->pm()->with('division')->first();
                if ($pm) {
                    $this->pushCleanPersonnel($personnelList, $pm, 'Project Manager / PIC');
                }
            } catch (\Throwable $e) {}
        }

        // 6. Deduplikasi berdasarkan ID atau nama
        $uniqueList = $personnelList->unique(function ($item) {
            return $item['id'] ? 'id_' . $item['id'] : 'name_' . strtolower(trim($item['nama']));
        })->values();

        // 7. Fallback ke auth user jika daftar masih kosong
        if ($uniqueList->isEmpty() && auth()->check()) {
            $u = auth()->user();
            $this->pushCleanPersonnel($uniqueList, $u, 'PIC Project');
        }

        return $uniqueList->toArray();
    }

    // Scopes
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['Planning', 'On Progress']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'Completed');
    }

    // Accessors
    public function getProgressAttribute()
    {
        if ($this->status === 'Completed') {
            return 100;
        }

        if ($this->status === 'Planning') {
            return (isset($this->attributes['progress']) && $this->attributes['progress'] !== null) 
                ? (int) $this->attributes['progress'] 
                : 0;
        }

        // Jika terdapat manual progress yang ditentukan oleh Lead Engineer
        if (isset($this->attributes['progress']) && $this->attributes['progress'] !== null) {
            return (int) $this->attributes['progress'];
        }

        $tasks = $this->tasks;  // gunakan relasi yang sudah di-eager load (tidak ada extra query)
        $totalTasks = $tasks ? $tasks->count() : 0;
        if ($totalTasks === 0) {
            return (int) ($this->attributes['progress'] ?? 0);
        }

        // Hitung rata-rata progress riil dari seluruh task di project ini jika ada task aktif
        $avgProgress = $tasks->avg('progress');
        if ($avgProgress !== null) {
            return round($avgProgress);
        }

        $completedTasks = $tasks->where('status', 'Completed')->count();
        if ($completedTasks > 0) {
            return round(($completedTasks / $totalTasks) * 100);
        }

        return (int) ($this->attributes['progress'] ?? 0);
    }

    public function getTaskCountAttribute()
    {
        return $this->tasks->count();  // gunakan eager-loaded relation
    }

    public function getCompletedTaskCountAttribute()
    {
        return $this->tasks->where('status', 'Completed')->count();  // gunakan eager-loaded relation
    }

    public function getDurationDaysAttribute()
    {
        if (!$this->start_date || !$this->deadline) return 0;
        return max(1, $this->start_date->diffInDays($this->deadline) + 1);
    }

    public function getDurationFormattedAttribute()
    {
        $days = $this->duration_days;
        if ($days < 30) {
            return $days . ' Hari';
        }
        $months = round($days / 30, 1);
        return $months == round($months) ? intval($months) . ' Bulan' : $months . ' Bulan (' . $days . ' Hari)';
    }

    public function getIsRecurringAttribute(): bool
    {
        return !empty($this->visit_schedule) && $this->visit_schedule !== 'None' && $this->visit_schedule !== '-';
    }

    public static function getSlaTierDetails(?string $tier): ?array
    {
        if (!$tier) {
            return null;
        }

        $tiers = [
            'Platinum' => [
                'tier'              => 'Platinum',
                'icon'              => '',
                'bg'                => 'bg-purple-50',
                'border'            => 'border-purple-200',
                'text'              => 'text-purple-700',
                'visits_per_year'   => 12,
                'visit_frequency'   => 'Bulanan (12x/Tahun)',
                'response_time_p1'  => '< 1 Jam (24x7)',
                'uptime_target'     => '99.9%',
            ],
            'Gold' => [
                'tier'              => 'Gold',
                'icon'              => '',
                'bg'                => 'bg-amber-50',
                'border'            => 'border-amber-200',
                'text'              => 'text-amber-700',
                'visits_per_year'   => 4,
                'visit_frequency'   => 'Triwulan / Quarterly (4x/Tahun)',
                'response_time_p1'  => '< 2 Jam (24x7 / 8x5)',
                'uptime_target'     => '99.5%',
            ],
            'Silver' => [
                'tier'              => 'Silver',
                'icon'              => '',
                'bg'                => 'bg-slate-100',
                'border'            => 'border-slate-300',
                'text'              => 'text-slate-700',
                'visits_per_year'   => 2,
                'visit_frequency'   => 'Semester / Biannual (2x/Tahun)',
                'response_time_p1'  => '< 4 Jam (8x5)',
                'uptime_target'     => '99.0%',
            ],
            'Bronze' => [
                'tier'              => 'Bronze',
                'icon'              => '',
                'bg'                => 'bg-orange-50',
                'border'            => 'border-orange-200',
                'text'              => 'text-orange-700',
                'visits_per_year'   => 1,
                'visit_frequency'   => 'Tahunan / Annual (1x/Tahun)',
                'response_time_p1'  => '< 8 Jam (8x5)',
                'uptime_target'     => '98.0%',
            ],
        ];

        return $tiers[$tier] ?? null;
    }

    public function getSlaTierInfoAttribute(): ?array
    {
        return static::getSlaTierDetails($this->sla_tier);
    }

    // Helpers
    public function isOverdue()
    {
        return $this->status !== 'Completed' && $this->deadline < now();
    }

    /**
     * Sinkronisasi status project secara otomatis berdasarkan status & progress tasks terkait
     */
    public function syncStatusWithTasks(): void
    {
        $tasks = $this->tasks()->get();
        if ($tasks->isEmpty()) {
            return;
        }

        if ($tasks->every(fn($t) => $t->status === 'Completed')) {
            $newStatus = 'Completed';
        } elseif ($tasks->some(fn($t) => in_array($t->status, ['In Progress', 'Waiting Review']) || $t->progress > 0)) {
            $newStatus = 'On Progress';
        } else {
            $newStatus = $this->status === 'Completed' ? 'Planning' : $this->status;
        }

        if ($this->status !== $newStatus) {
            $this->updateQuietly(['status' => $newStatus]);
        }
    }

    public function projectDocuments()
    {
        return $this->hasMany(ProjectDocument::class, 'project_id');
    }

    public function stageDocuments(int $stageNumber)
    {
        return $this->projectDocuments()->where('stage_number', $stageNumber);
    }

    /**
     * Cek otorisasi akses khusus Berkas Sales (Confidential)
     * Hanya dapat diakses oleh:
     * 1. Direktur / Pimpinan Eksekutif (Pak Hariyadi, Pak Susanto, Director, Direktur)
     * 2. Head Division (Division Head, Head Divisi, Group Leader Commercial & Solution, Group Leader)
     * 3. Sales itu sendiri (Sales PIC pemilik / penanggung jawab proyek ini)
     * 4. Super Admin / Admin
     * 
     * Sesuai ketentuan: Pre-Sales, Solution Architect (SA), dan Business Development (BD) 
     * TIDAK BOLEH melihat atau mengakses Berkas Sales.
     */
    public function canAccessSalesDocs($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return false;
        }

        $userRoles = method_exists($user, 'roles') ? $user->roles->pluck('name')->toArray() : [];
        $lowerName = strtolower($user->name ?? '');
        $lowerEmail = strtolower($user->email ?? '');
        $lowerPos = strtolower($user->position ?? '');

        // 1. BLOKIR MUTLAK: Pre-Sales, Solution Architect (SA), dan Business Development (BD)
        // Sesuai instruksi: Sembunyikan dan jangan ada di Pre-Sales, SA, dan BD.
        $isPresalesOrSaOrBd = !empty(array_intersect([
            'Presales', 'Pre-Sales',
            'Solution Architect', 'Solutions Architect', 'SA', 'Tech Develop', 'Tech.Develp (R&D)', 'R&D',
            'BDM', 'BusDev', 'Business Development', 'Product Manager'
        ], $userRoles))
            || str_contains($lowerPos, 'presales')
            || str_contains($lowerPos, 'pre-sales')
            || str_contains($lowerPos, 'architect')
            || str_contains($lowerPos, 'solution architect')
            || str_contains($lowerPos, 'business development')
            || str_contains($lowerPos, 'busdev')
            || str_contains($lowerPos, 'bdm')
            || str_contains($lowerEmail, 'aris')
            || str_contains($lowerEmail, 'akbar')
            || str_contains($lowerName, 'aris')
            || str_contains($lowerName, 'akbar')
            || str_contains($lowerName, 'novan')
            || str_contains($lowerName, 'kurnijanto');

        if ($isPresalesOrSaOrBd) {
            return false;
        }

        // 2. Direktur / Pimpinan Eksekutif (Pak Hariyadi, Pak Susanto)
        $isDirector = !empty(array_intersect(['Director', 'Direktur', 'HD / Direktur'], $userRoles))
            || (\class_exists(\App\Helpers\ScopeHelper::class) && \App\Helpers\ScopeHelper::isExecutive($user))
            || str_contains($lowerName, 'hariyadi')
            || str_contains($lowerName, 'susanto')
            || str_contains($lowerName, 'santoso');

        if ($isDirector) {
            return true;
        }

        // 3. Head Division / Group Leader Commercial & Solution / Head of Sales (Bukan Lead Engineering/Lead Divisi Teknis)
        $isHeadDivision = !empty(array_intersect([
            'Division Head', 'Head Divisi', 'Head Division',
            'Group Leader Commercial & Solution',
            'Head of Sales', 'Head Sales', 'Commercial Head'
        ], $userRoles))
            || str_contains($lowerName, 'farhan')
            || str_contains($lowerEmail, 'gl.commercial');

        if ($isHeadDivision) {
            return true;
        }

        // 4. Super Admin & Admin
        if (!empty(array_intersect(['Super Admin', 'Admin'], $userRoles))) {
            return true;
        }

        // 5. Sales itu sendiri (Sales PIC pemilik / penanggung jawab proyek ini)
        $isSalesRole = !empty(array_intersect(['Sales', 'Account Manager'], $userRoles))
            || str_contains($lowerPos, 'sales')
            || str_contains($lowerPos, 'account manager');

        $isProjectSales = false;
        if (!empty($this->sales_id) && (int)$this->sales_id === (int)$user->id) {
            $isProjectSales = true;
        }
        if (!empty($this->sales_name)) {
            $cleanSalesName = trim(strtolower($this->sales_name));
            if ($cleanSalesName !== '' && (
                $cleanSalesName === $lowerName ||
                str_contains($lowerName, $cleanSalesName) ||
                str_contains($cleanSalesName, $lowerName)
            )) {
                $isProjectSales = true;
            }
        }
        if (!empty($this->created_by) && (int)$this->created_by === (int)$user->id) {
            $isProjectSales = true;
        }

        if ($isSalesRole && $isProjectSales) {
            return true;
        }

        return false;
    }

    public function clientModel()
    {
        return $this->belongsTo(Client::class, 'client', 'name');
    }

    public function getClientRecordAttribute()
    {
        if (empty($this->client)) {
            return null;
        }

        return Client::where('name', $this->client)
            ->orWhere('department', $this->client)
            ->orWhere('id', $this->client)
            ->first();
    }

    /**
     * Memeriksa apakah berkas Sales Calculator (SC) sudah diunggah oleh Sales
     */
    public function hasSalesCalculator(): bool
    {
        $hasDocTypeCol = \Illuminate\Support\Facades\Schema::hasTable('project_documents') 
            && \Illuminate\Support\Facades\Schema::hasColumn('project_documents', 'document_type');

        return \App\Models\ProjectDocument::where('project_id', $this->id)
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->where(function ($q) use ($hasDocTypeCol) {
                $q->where('stage_name', 'Sales')
                  ->orWhere('document_key', 'SC')
                  ->orWhere('document_key', 'sales_berkas_sc')
                  ->orWhere('document_key', 'like', 'sales_berkas%')
                  ->orWhere('document_title', 'like', '%calculator%')
                  ->orWhere('file_name', 'like', '%calculator%');

                if ($hasDocTypeCol) {
                    $q->orWhere('document_type', 'SC');
                }
            })
            ->exists();
    }

    /**
     * Memeriksa daftar berkas Lampiran Pendukung yang belum diisi/diunggah.
     * Seluruh 16 berkas lampiran pendukung harus diisi lengkap sebelum Closed Won.
     */
    public function getMissingLampiranPendukung(): array
    {
        $documentTemplates = [
            'REQ'   => 'Surat Permohonan (REQ)',
            'INF'   => 'Surat Informasi (INF)',
            'SP'    => 'Surat Penawaran (SP)',
            'BRD'   => 'Dokumen Business Requirement Document (BRD)',
            'PRP'   => 'Dokumen Proposal (PRP)',
            'TND'   => 'Dokumen Tender (TND)',
            'TOR'   => 'Dokumen Terms of Reference (TOR)',
            'BOM'   => 'Daftar Built of Material / BoQ (BOM)',
            'RFP'   => 'Surat Request for Proposal (RFP)',
            'PO'    => 'Purchase Order (PO)',
            'SPK'   => 'Surat Perintah Kerja (SPK)',
            'BA'    => 'Dokumen Berita Acara (BA)',
            'BAST'  => 'Dokumen Berita Acara Serah Terima (BAST)',
            'BALAP' => 'Dokumen Berita Acara Lapangan (BALAP)',
            'PRJ'   => 'Dokumen Project (PRJ)',
            'MOM'   => 'Dokumen Minute Meeting (MOM)',
        ];

        $uploadedDocs = \App\Models\ProjectDocument::where('project_id', $this->id)
            ->where(function ($q) {
                $q->where('stage_name', '!=', 'Sales')
                  ->where('document_key', 'not like', 'sales_berkas%');
            })
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->get();

        $filledCodes = [];

        // Integrasi field berkas langsung di model Project
        if (!empty($this->tor_file))      $filledCodes['TOR'] = true;
        if (!empty($this->boq_file))      $filledCodes['BOM'] = true;
        if (!empty($this->bast_file))     $filledCodes['BAST'] = true;
        if (!empty($this->po_spk_file)) {
            $filledCodes['PO'] = true;
            $filledCodes['SPK'] = true;
        }
        if (!empty($this->contract_file)) {
            $filledCodes['SPK'] = true;
        }

        foreach ($uploadedDocs as $doc) {
            $matchedCode = null;
            $docKeyUpper = strtoupper($doc->document_key ?? '');
            $docTypeUpper = strtoupper($doc->document_type ?? '');
            $docTitle = strtolower($doc->document_title ?? ($doc->name ?? ''));
            $fileName = strtolower($doc->file_name ?? '');

            // 1. Cek kode via document_key atau document_type
            foreach (array_keys($documentTemplates) as $c) {
                if (
                    $docKeyUpper === $c || 
                    $docKeyUpper === 'LAMPIRAN_' . $c ||
                    str_starts_with($docKeyUpper, 'LAMPIRAN_' . $c . '_') ||
                    str_starts_with($docKeyUpper, 'DOC_' . $c) ||
                    $docTypeUpper === $c
                ) {
                    $matchedCode = $c;
                    break;
                }
            }

            // 2. Cek via document_title / template name
            if (!$matchedCode) {
                foreach ($documentTemplates as $c => $name) {
                    $nameLower = strtolower($name);
                    if ($docTitle === $nameLower || str_starts_with($docTitle, $nameLower)) {
                        $matchedCode = $c;
                        break;
                    }
                }
            }

            // 3. Fallback matching
            if (!$matchedCode) {
                if (
                    str_contains($docTitle, 'proposal') || 
                    str_contains($fileName, 'proposal') ||
                    str_contains($docTitle, 'topologi') ||
                    str_contains($docTitle, 'arsitektur') ||
                    str_contains($docTitle, 'sizing') ||
                    str_contains($fileName, 'topologi') ||
                    str_contains($fileName, 'arsitektur') ||
                    str_contains($docKeyUpper, 'SOLUTION_ARCHITECTURE') ||
                    str_contains($docKeyUpper, 'TECHNICAL_PROPOSAL') ||
                    str_contains($docTypeUpper, 'TOPOLOGY') ||
                    ($doc->stage_name === 'Solution')
                ) {
                    $matchedCode = 'PRP';
                } elseif (str_contains($docTitle, 'serah terima') || str_contains($fileName, 'bast')) {
                    $matchedCode = 'BAST';
                } elseif (str_contains($docTitle, 'lapangan') || str_contains($fileName, 'balap')) {
                    $matchedCode = 'BALAP';
                } elseif (str_contains($docTitle, 'berita acara') || str_contains($fileName, 'ba_')) {
                    $matchedCode = 'BA';
                } elseif (str_contains($docTitle, 'perintah kerja') || str_contains($fileName, 'spk')) {
                    $matchedCode = 'SPK';
                } elseif (str_contains($docTitle, 'purchase order') || str_starts_with($docTitle, 'po ') || str_contains($fileName, 'po_')) {
                    $matchedCode = 'PO';
                } elseif (str_contains($docTitle, 'boq') || str_contains($docTitle, 'bom') || str_contains($fileName, 'boq') || str_contains($fileName, 'bom')) {
                    $matchedCode = 'BOM';
                } elseif (str_contains($docTitle, 'tender') || str_contains($fileName, 'tender')) {
                    $matchedCode = 'TND';
                } elseif (str_contains($docTitle, 'tor') || str_contains($fileName, 'tor') || str_contains($docTitle, 'terms of reference') || str_contains($fileName, 'terms_of_reference') || str_contains($docTitle, 'kak') || str_contains($fileName, 'kak') || str_contains($docKeyUpper, 'TOR')) {
                    $matchedCode = 'TOR';
                } elseif (str_contains($docTitle, 'minute') || str_contains($docTitle, 'mom') || str_contains($fileName, 'mom')) {
                    $matchedCode = 'MOM';
                } elseif (str_contains($docTitle, 'requirement') || str_contains($fileName, 'brd')) {
                    $matchedCode = 'BRD';
                } elseif (str_contains($docTitle, 'request for proposal') || str_contains($fileName, 'rfp')) {
                    $matchedCode = 'RFP';
                } elseif (str_contains($docTitle, 'permohonan') || str_contains($fileName, 'req')) {
                    $matchedCode = 'REQ';
                } elseif (str_contains($docTitle, 'informasi') || str_contains($fileName, 'inf')) {
                    $matchedCode = 'INF';
                } elseif (str_contains($docTitle, 'penawaran') || str_contains($fileName, 'penawaran') || str_starts_with($fileName, 'sp_') || str_starts_with($fileName, 'sp-')) {
                    $matchedCode = 'SP';
                } elseif (str_contains($docTitle, 'project') && !str_contains($docTitle, 'lampiran')) {
                    $matchedCode = 'PRJ';
                }
            }

            if ($matchedCode && isset($documentTemplates[$matchedCode])) {
                $filledCodes[$matchedCode] = true;
            }
        }

        $missing = [];
        foreach ($documentTemplates as $code => $label) {
            if (empty($filledCodes[$code])) {
                $missing[$code] = $label;
            }
        }

        return $missing;
    }

    /**
     * Cek apakah seluruh berkas lampiran pendukung sudah lengkap
     */
    public function hasAllLampiranPendukung(): bool
    {
        return empty($this->getMissingLampiranPendukung());
    }
}