@php
    $initTab = $defaultTab ?? ($activeTab ?? 'all');
    $rowLimit = isset($maxRows) && (int) $maxRows > 0 ? (int) $maxRows : null;
    $visiblePmoRows = $rowLimit ? ($pmoRows ?? collect())->take($rowLimit) : ($pmoRows ?? collect());
    $visibleMsRows  = $rowLimit ? ($msRows ?? collect())->take($rowLimit) : ($msRows ?? collect());
    $pmoTotalRows   = ($pmoRows ?? collect())->count();
    $msTotalRows    = ($msRows ?? collect())->count();
@endphp

<div x-data="{
        activeTab: '{{ $initTab }}',
        detailModalOpen: false,
        detailItem: null,
        openDetailModal(item) {
            this.detailItem = item;
            this.detailModalOpen = true;
        }
     }"
     class="space-y-5">

    {{-- ========================================================== --}}
    {{-- 3 CARD RINGKASAN REPORTING (KLIK-ABLE)                     --}}
    {{-- ========================================================== --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 anim-fade-up anim-delay-1">
        {{-- Card 1: Total Keseluruhan --}}
        <button type="button"
                @click="activeTab = 'all'"
                :class="activeTab === 'all' ? 'ring-2 ring-[#8F0A0D] border-[#8F0A0D]/40 shadow-md' : 'border-[#E2E8F0] hover:border-[#CBD5E1]'"
                class="ipnet-card p-5 flex flex-col justify-between space-y-3 text-left transition-all cursor-pointer">
            <div class="flex items-center justify-between w-full">
                <span class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider">Semua Reporting Proyek</span>
                <div class="w-9 h-9 rounded-xl bg-red-50 border border-red-100 text-[#8F0A0D] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-black text-[#1E293B] tracking-tight">
                    {{ $totalDeliveryProjects ?? 0 }} <span class="text-xs font-semibold text-[#94A3B8]">Total Proyek</span>
                </div>
                <p class="text-[11.5px] text-[#64748B] font-medium mt-1">
                    Klik untuk menampilkan Reporting PMO &amp; Managed Service
                </p>
            </div>
        </button>

        {{-- Card 2: Reporting PMO (Implementasi) --}}
        <button type="button"
                @click="activeTab = 'pmo'"
                :class="activeTab === 'pmo' ? 'ring-2 ring-blue-600 border-blue-400 shadow-md' : 'border-[#E2E8F0] hover:border-blue-300'"
                class="ipnet-card p-5 flex flex-col justify-between space-y-3 text-left transition-all cursor-pointer">
            <div class="flex items-center justify-between w-full">
                <span class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider">Reporting PMO (Implementasi)</span>
                <div class="w-9 h-9 rounded-xl bg-blue-50 border border-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-black text-[#1E293B] tracking-tight">
                    {{ $pmoCount ?? 0 }} <span class="text-xs font-semibold text-[#94A3B8]">Proyek PMO</span>
                </div>
                <p class="text-[11.5px] text-[#64748B] font-medium mt-1">
                    Rata-rata Progres: <strong class="text-blue-700">{{ $pmoAvgProgress ?? 0 }}%</strong> &bull; Expenses: <strong class="text-slate-700">Rp {{ number_format($pmoExpenses ?? 0, 0, ',', '.') }}</strong>
                </p>
            </div>
        </button>

        {{-- Card 3: Reporting Managed Service --}}
        <button type="button"
                @click="activeTab = 'ms'"
                :class="activeTab === 'ms' ? 'ring-2 ring-emerald-600 border-emerald-400 shadow-md' : 'border-[#E2E8F0] hover:border-emerald-300'"
                class="ipnet-card p-5 flex flex-col justify-between space-y-3 text-left transition-all cursor-pointer">
            <div class="flex items-center justify-between w-full">
                <span class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider">Reporting Managed Service</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-black text-[#1E293B] tracking-tight">
                    {{ $msCount ?? 0 }} <span class="text-xs font-semibold text-[#94A3B8]">Kontrak Layanan</span>
                </div>
                <p class="text-[11.5px] text-[#64748B] font-medium mt-1">
                    Siklus PM: <strong class="text-emerald-700">{{ $msAvgPmProgress ?? 0 }}%</strong> &bull; SLA: <strong class="text-slate-700">{{ $msAvgSlaCompliance ?? 100 }}%</strong>
                </p>
            </div>
        </button>
    </div>

    {{-- ========================================================== --}}
    {{-- SEKSI 1: REPORTING PROYEK IMPLEMENTASI PMO                 --}}
    {{-- ========================================================== --}}
    <div x-show="activeTab === 'all' || activeTab === 'pmo'" x-cloak class="ipnet-card overflow-hidden anim-fade-up anim-delay-2">
        <div class="p-5 sm:p-6 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <p class="text-[#8F0A0D] text-[11.5px] font-bold inline-flex items-center uppercase tracking-wider">
                    <span class="ipnet-badge-dot"></span> REPORTING IMPLEMENTASI PMO
                </p>
                <h3 class="text-[17px] font-bold text-[#1E293B] tracking-tight">Rekapitulasi Proyek Implementasi (Read-Only)</h3>
                <p class="text-[12px] text-[#64748B] mt-0.5">Menampilkan realisasi expenses, durasi proyek, resources, serta progres dan hasil export laporan PDF PMO.</p>
            </div>
            @if(false)
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('pmo.reporting.export_portfolio_pdf', request()->query()) }}"
                   target="_blank"
                   class="px-3.5 py-2 text-xs font-bold text-[#8F0A0D] bg-white border border-[#FCA5A5] hover:bg-[#FEF2F2] hover:border-[#8F0A0D] rounded-xl shadow-xs transition flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11v6m0 0l-2.5-2.5M12 17l2.5-2.5"/>
                    </svg>
                    <span>Export PDF Portofolio PMO</span>
                </a>
            </div>
            @endif
        </div>

        @if(($pmoRows ?? collect())->isEmpty())
            <div class="p-10 text-center text-xs text-slate-500">
                Belum ada data proyek implementasi PMO yang sesuai filter saat ini.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[10.5px] font-extrabold tracking-wider text-[#64748B] uppercase">
                            <th class="py-3.5 px-4">Proyek &amp; Klien</th>
                            <th class="py-3.5 px-4">Expenses</th>
                            <th class="py-3.5 px-4">Durasi Project</th>
                            <th class="py-3.5 px-4">Resources</th>
                            <th class="py-3.5 px-4">Progress</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @foreach($visiblePmoRows as $row)
                            @php
                                $p = $row['project'];
                                $actualProgress = (float) ($row['actual_progress'] ?? 0);
                                $health = $row['health_status'] ?? 'On-Track';
                                $daysRem = $row['days_remaining'] ?? null;
                                $healthBadge = match($health) {
                                    'Completed' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'Delayed'   => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'At-Risk'   => 'bg-amber-50 text-amber-800 border-amber-200',
                                    default     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                };
                                $poOrSo = $p->so_number ?: ($p->po_spk_number ?: ($p->po_number ?: null));
                                $sdmNames = $row['sdm_names'] ?? [];
                                $pmoDetailPayload = [
                                    'category'          => 'PMO Implementasi',
                                    'name'              => $p->name,
                                    'client'            => $p->client ?: '-',
                                    'location'          => $p->location ?: '-',
                                    'code'              => $poOrSo ?: '-',
                                    'expenses_label'    => 'Rp ' . number_format($row['total_spend'] ?? 0, 0, ',', '.'),
                                    'budget_label'      => 'Budget: Rp ' . number_format($row['contract_value'] ?? 0, 0, ',', '.'),
                                    'budget_pct_label'  => ($row['budget_percent'] ?? 0) . '% Terpakai',
                                    'duration_label'    => ($row['total_days'] ? $row['total_days'] . ' Hari Total' : 'Durasi Terjadwal'),
                                    'date_range_label'  => ($row['start_date_formatted'] ?? '-') . ' s/d ' . ($row['deadline_formatted'] ?? '-'),
                                    'days_rem_label'    => $daysRem !== null && $health !== 'Completed'
                                        ? ($daysRem < 0 ? 'Terlambat ' . abs($daysRem) . ' Hari' : $daysRem . ' Hari Sisa')
                                        : ($health === 'Completed' ? 'Selesai' : '-'),
                                    'pm_name'           => $p->pm ? $p->pm->name : 'Belum Ditentukan',
                                    'sdm_names'         => $sdmNames,
                                    'division_name'     => $row['division_name'] ?? '-',
                                    'progress_pct'      => $actualProgress,
                                    'progress_sub'      => ($row['completed_tasks'] ?? 0) . ' / ' . ($row['total_tasks'] ?? 0) . ' Tasks selesai',
                                    'health_status'     => $health,
                                    'last_doc_number'   => $row['last_doc_number'] ?: '-',
                                    'exports'           => [
                                        [
                                            'label' => 'Laporan Lengkap PMO (PDF)',
                                            'desc'  => 'Kurva S, WBS Deliverables & Realisasi Expenses',
                                            'url'   => route('pmo.projects.export_pdf', ['project' => $p->id, 'type' => 'full', 'readonly' => 1]),
                                            'badge' => 'Full',
                                        ],
                                        [
                                            'label' => 'Weekly Progress & WBS (PDF)',
                                            'desc'  => 'Rincian jadwal kerja & status deliverable mingguan',
                                            'url'   => route('pmo.projects.export_pdf', ['project' => $p->id, 'type' => 'weekly', 'readonly' => 1]),
                                            'badge' => 'WBS',
                                        ],
                                        [
                                            'label' => 'Laporan Kurva S (PDF)',
                                            'desc'  => 'Grafik Kurva S & capaian progres kumulatif',
                                            'url'   => route('pmo.projects.export_pdf', ['project' => $p->id, 'type' => 'scurve', 'readonly' => 1]),
                                            'badge' => 'Kurva S',
                                        ],
                                        [
                                            'label' => 'Laporan Expenses & Anggaran (PDF)',
                                            'desc'  => 'Rekap budget & realisasi pengeluaran proyek',
                                            'url'   => route('pmo.projects.export_pdf', ['project' => $p->id, 'type' => 'expenses', 'readonly' => 1]),
                                            'badge' => 'Biaya',
                                        ],
                                    ],
                                ];
                            @endphp
                            <tr class="hover:bg-[#F8FAFC]/80 transition">
                                {{-- 1. Proyek & Klien (Plain text — tanpa link ke dapur PMO) --}}
                                <td class="py-3.5 px-4">
                                    <div class="max-w-[290px]">
                                        <div class="font-bold text-[#1E293B] text-[13px] line-clamp-1" title="{{ $p->name }}">
                                            {{ $p->name }}
                                        </div>
                                        <div class="text-[11.5px] text-[#64748B] mt-0.5 font-medium line-clamp-1">
                                            {{ $p->client ?: '-' }}
                                            @if($p->location)
                                                <span class="text-slate-400 font-normal">&bull; {{ $p->location }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                                            @if($poOrSo)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                    {{ $poOrSo }}
                                                </span>
                                            @endif
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-slate-50 text-slate-600 border border-slate-200">
                                                {{ $row['division_name'] }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                {{-- 2. Expenses --}}
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="space-y-0.5">
                                        <div class="font-bold text-[#1E293B] text-xs">
                                            Rp {{ number_format($row['total_spend'] ?? 0, 0, ',', '.') }}
                                        </div>
                                        <div class="text-[10px] text-slate-500">
                                            Budget: Rp {{ number_format($row['contract_value'] ?? 0, 0, ',', '.') }}
                                        </div>
                                        <span class="inline-block text-[10px] font-bold {{ ($row['budget_percent'] ?? 0) > 90 ? 'text-rose-600' : 'text-emerald-700' }}">
                                            {{ $row['budget_percent'] ?? 0 }}% Terpakai
                                        </span>
                                    </div>
                                </td>

                                {{-- 3. Durasi Project --}}
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="space-y-0.5">
                                        <div class="font-bold text-[#1E293B] text-xs">
                                            {{ $row['total_days'] ? ($row['total_days'] . ' Hari') : '-' }}
                                        </div>
                                        <div class="text-[10.5px] text-slate-500">
                                            {{ $row['start_date_formatted'] ?? '-' }} &ndash; {{ $row['deadline_formatted'] ?? '-' }}
                                        </div>
                                        @if($daysRem !== null && $health !== 'Completed')
                                            <span class="inline-block text-[10px] {{ $daysRem < 0 ? 'text-rose-600 font-bold' : ($daysRem <= 7 ? 'text-amber-700 font-semibold' : 'text-emerald-700 font-semibold') }}">
                                                {{ $daysRem < 0 ? ('Terlambat ' . abs($daysRem) . ' Hari') : ($daysRem . ' Hari Sisa') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- 4. SDM yang Ikut --}}
                                <td class="py-3.5 px-4">
                                    <div class="max-w-[230px] space-y-1">
                                        <div class="text-[11px] text-slate-700 font-semibold">
                                            PM: {{ $p->pm ? $p->pm->name : 'Belum Ditentukan' }}
                                        </div>
                                        @if(!empty($sdmNames))
                                            <div class="flex flex-wrap gap-1">
                                                @foreach(array_slice($sdmNames, 0, 3) as $sdm)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        {{ $sdm }}
                                                    </span>
                                                @endforeach
                                                @if(count($sdmNames) > 3)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                        +{{ count($sdmNames) - 3 }} lainnya
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-[10px] text-amber-700">Menunggu delegasi tim</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- 5. Progress --}}
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between text-xs gap-2">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $healthBadge }}">
                                                {{ $health }}
                                            </span>
                                            <span class="font-extrabold text-[11px] {{ $actualProgress >= 80 ? 'text-emerald-700' : 'text-[#8F0A0D]' }}">
                                                {{ number_format($actualProgress, 1) }}%
                                            </span>
                                        </div>
                                        <div class="w-36 bg-slate-100 rounded-full h-1.5 overflow-hidden border border-slate-200">
                                            <div class="h-1.5 rounded-full transition-all {{ $actualProgress >= 80 ? 'bg-emerald-600' : 'bg-[#8F0A0D]' }}" style="width: {{ min(100, $actualProgress) }}%"></div>
                                        </div>
                                        <p class="text-[10px] text-slate-400">
                                            {{ $row['completed_tasks'] ?? 0 }} / {{ $row['total_tasks'] ?? 0 }} Tasks
                                        </p>
                                    </div>
                                </td>

                                {{-- 6. Aksi: View Detail + Hasil Export PDF --}}
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <button type="button"
                                                @click='openDetailModal(@json($pmoDetailPayload))'
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white border border-[#CBD5E1] hover:border-[#8F0A0D] text-[#1E293B] hover:text-[#8F0A0D] text-[11px] font-bold transition shadow-2xs cursor-pointer"
                                                title="Lihat Ringkasan & Hasil Laporan Proyek">
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>View Detail</span>
                                        </button>
                                        <a href="{{ route('pmo.projects.export_pdf', ['project' => $p->id, 'type' => 'full', 'readonly' => 1]) }}"
                                           target="_blank"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#FEF2F2] border border-[#FECACA] hover:bg-[#FEE2E2] hover:border-[#F87171] text-[#991B1B] text-[11px] font-bold transition shadow-2xs"
                                           title="Lihat Hasil Export PDF Proyek PMO">
                                            <svg class="w-3.5 h-3.5 text-[#DC2626]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                            </svg>
                                            <span>PDF Report</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($rowLimit && $pmoTotalRows > 0)
                <div class="px-5 py-3.5 bg-[#F8FAFC] border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span class="text-[11.5px] text-[#64748B] font-medium">
                        Menampilkan <strong class="text-[#1E293B]">{{ $visiblePmoRows->count() }}</strong> dari <strong class="text-[#1E293B]">{{ $pmoTotalRows }}</strong> proyek PMO terbaru
                    </span>
                    <a href="{{ route('head.projects.index', ['tab' => 'pmo']) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-bold text-[#8F0A0D] hover:underline">
                        <span>Lihat Semua Proyek PMO</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            @endif
        @endif
    </div>

    {{-- ========================================================== --}}
    {{-- SEKSI 2: REPORTING MANAGED SERVICE                         --}}
    {{-- ========================================================== --}}
    <div x-show="activeTab === 'all' || activeTab === 'ms'" x-cloak class="ipnet-card overflow-hidden anim-fade-up anim-delay-3">
        <div class="p-5 sm:p-6 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <p class="text-emerald-700 text-[11.5px] font-bold inline-flex items-center uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 inline-block mr-2"></span> REPORTING MANAGED SERVICE &amp; SLA
                </p>
                <h3 class="text-[17px] font-bold text-[#1E293B] tracking-tight">Rekapitulasi Proyek Managed Service (Read-Only)</h3>
                <p class="text-[12px] text-[#64748B] mt-0.5">Menampilkan kontrak layanan, durasi periode, resources yang menangani, siklus PM, SLA, dan hasil export PDF SLA.</p>
            </div>
            @if(false)
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('ms.reporting.export_portfolio_pdf', request()->query()) }}"
                   target="_blank"
                   class="px-3.5 py-2 text-xs font-bold text-emerald-800 bg-white border border-emerald-300 hover:bg-emerald-50 hover:border-emerald-600 rounded-xl shadow-xs transition flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11v6m0 0l-2.5-2.5M12 17l2.5-2.5"/>
                    </svg>
                    <span>Export PDF Portofolio MS</span>
                </a>
            </div>
            @endif
        </div>

        @if(($msRows ?? collect())->isEmpty())
            <div class="p-10 text-center text-xs text-slate-500">
                Belum ada kontrak Managed Service yang sesuai filter saat ini.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[10.5px] font-extrabold tracking-wider text-[#64748B] uppercase">
                            <th class="py-3.5 px-4">Proyek, Klien &amp; Tier</th>
                            <th class="py-3.5 px-4">Kontrak &amp; Expenses</th>
                            <th class="py-3.5 px-4">Durasi Kontrak</th>
                            <th class="py-3.5 px-4">Resources</th>
                            <th class="py-3.5 px-4">Progress PM &amp; SLA</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @foreach($visibleMsRows as $msRow)
                            @php
                                $mp = $msRow['project'];
                                $pmPercent = (int) ($msRow['pm_percent'] ?? 0);
                                $slaPct = (float) ($msRow['sla_compliance_percent'] ?? 100.0);
                                $daysRemMs = $msRow['days_remaining'] ?? null;
                                $tierBadge = match(strtolower($msRow['sla_tier'] ?? 'gold')) {
                                    'platinum' => 'bg-purple-50 text-purple-700 border-purple-200',
                                    'silver'   => 'bg-slate-100 text-slate-700 border-slate-200',
                                    default    => 'bg-amber-50 text-amber-800 border-amber-200',
                                };
                                $msSdmNames = $msRow['sdm_names'] ?? ['Tim Managed Service'];
                                $msDetailPayload = [
                                    'category'          => 'Managed Service (SLA)',
                                    'name'              => $mp->name,
                                    'client'            => $mp->client ?: '-',
                                    'location'          => $mp->location ?: '-',
                                    'code'              => 'Tier ' . ($msRow['sla_tier'] ?? 'Gold') . ' • ' . ($msRow['pm_frequency_label'] ?? '1 Tahun'),
                                    'expenses_label'    => ($msRow['total_spend'] ?? 0) > 0
                                        ? ('Rp ' . number_format($msRow['total_spend'], 0, ',', '.'))
                                        : (($msRow['contract_value'] ?? 0) > 0 ? 'Rp ' . number_format($msRow['contract_value'], 0, ',', '.') : 'Kontrak SLA'),
                                    'budget_label'      => ($msRow['contract_value'] ?? 0) > 0
                                        ? ('Nilai Kontrak: Rp ' . number_format($msRow['contract_value'], 0, ',', '.'))
                                        : ('Kuota CM: ' . ($msRow['remaining_quota'] ?? 0) . ' / ' . ($msRow['cm_quota'] ?? 18) . ' Sisa'),
                                    'budget_pct_label'  => 'Target SLA: ' . number_format($msRow['target_sla'] ?? 99.5, 2) . '%',
                                    'duration_label'    => $msRow['total_days'] ? ($msRow['total_days'] . ' Hari Kontrak') : ($msRow['pm_frequency_label'] ?? '1 Tahun'),
                                    'date_range_label'  => ($msRow['start_date_formatted'] ?? '-') . ' s/d ' . ($msRow['deadline_formatted'] ?? '-'),
                                    'days_rem_label'    => $daysRemMs !== null
                                        ? ($daysRemMs < 0 ? 'Berakhir ' . abs($daysRemMs) . ' Hari lalu' : $daysRemMs . ' Hari Sisa')
                                        : 'Kontrak Berjalan',
                                    'pm_name'           => $mp->msAcceptedBy ? $mp->msAcceptedBy->name : 'Tim Managed Service',
                                    'sdm_names'         => $msSdmNames,
                                    'division_name'     => 'Managed Service & Maintenance',
                                    'progress_pct'      => $pmPercent,
                                    'progress_sub'      => ($msRow['completed_cycles'] ?? 0) . ' / ' . ($msRow['total_cycles'] ?? 0) . ' Siklus PM • Tiket CM: ' . ($msRow['active_tickets'] ?? 0) . ' Aktif / ' . ($msRow['closed_tickets'] ?? 0) . ' Closed',
                                    'health_status'     => ($msRow['is_sla_met'] ?? true) ? ('SLA Terpenuhi (' . $slaPct . '%)') : ('Perlu Perhatian (' . $slaPct . '%)'),
                                    'last_doc_number'   => 'SLA Report #' . $mp->id,
                                    'exports'           => [
                                        [
                                            'label' => 'Laporan Kinerja & SLA Proyek (PDF)',
                                            'desc'  => 'Rekap siklus Preventive Maintenance, Tiket CM & kepatuhan SLA',
                                            'url'   => route('ms.reporting.project_pdf', $mp->id),
                                            'badge' => 'PDF SLA',
                                        ],
                                        [
                                            'label' => 'Laporan Portofolio Managed Service (PDF)',
                                            'desc'  => 'Rekapitulasi menyeluruh seluruh kontrak layanan MS',
                                            'url'   => route('ms.reporting.export_portfolio_pdf', request()->query()),
                                            'badge' => 'Portofolio',
                                        ],
                                    ],
                                ];
                            @endphp
                            <tr class="hover:bg-[#F8FAFC]/80 transition">
                                {{-- 1. Proyek, Klien & Tier (Plain text — tanpa link ke dapur MS) --}}
                                <td class="py-3.5 px-4">
                                    <div class="max-w-[290px]">
                                        <div class="font-bold text-[#1E293B] text-[13px] line-clamp-1" title="{{ $mp->name }}">
                                            {{ $mp->name }}
                                        </div>
                                        <div class="text-[11.5px] text-[#64748B] mt-0.5 font-medium line-clamp-1">
                                            {{ $mp->client ?: '-' }}
                                            @if($mp->location)
                                                <span class="text-slate-400 font-normal">&bull; {{ $mp->location }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-1.5 mt-1.5">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-bold border {{ $tierBadge }}">
                                                Tier: {{ $msRow['sla_tier'] ?? 'Gold' }}
                                            </span>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-slate-50 text-slate-600 border border-slate-200">
                                                {{ $msRow['pm_frequency_label'] ?? '1 Tahun' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                {{-- 2. Kontrak & Expenses --}}
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="space-y-0.5">
                                        @if(($msRow['total_spend'] ?? 0) > 0)
                                            <div class="font-bold text-[#1E293B] text-xs">
                                                Rp {{ number_format($msRow['total_spend'], 0, ',', '.') }}
                                            </div>
                                        @elseif(($msRow['contract_value'] ?? 0) > 0)
                                            <div class="font-bold text-[#1E293B] text-xs">
                                                Rp {{ number_format($msRow['contract_value'], 0, ',', '.') }}
                                            </div>
                                        @else
                                            <div class="font-bold text-slate-700 text-xs">Kontrak Layanan SLA</div>
                                        @endif
                                        <div class="text-[10px] text-slate-500">
                                            Kuota CM: {{ $msRow['remaining_quota'] ?? 0 }} / {{ $msRow['cm_quota'] ?? 18 }} Sisa
                                        </div>
                                        <span class="inline-block text-[10px] font-bold text-emerald-700">
                                            Tiket: {{ $msRow['active_tickets'] ?? 0 }} Aktif &bull; {{ $msRow['closed_tickets'] ?? 0 }} Closed
                                        </span>
                                    </div>
                                </td>

                                {{-- 3. Durasi Kontrak --}}
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="space-y-0.5">
                                        <div class="font-bold text-[#1E293B] text-xs">
                                            {{ $msRow['total_days'] ? ($msRow['total_days'] . ' Hari') : ($msRow['pm_frequency_label'] ?? '1 Tahun') }}
                                        </div>
                                        <div class="text-[10.5px] text-slate-500">
                                            {{ $msRow['start_date_formatted'] ?? '-' }} &ndash; {{ $msRow['deadline_formatted'] ?? '-' }}
                                        </div>
                                        @if($daysRemMs !== null)
                                            <span class="inline-block text-[10px] {{ $daysRemMs < 0 ? 'text-rose-600 font-bold' : ($daysRemMs <= 30 ? 'text-amber-700 font-semibold' : 'text-emerald-700 font-semibold') }}">
                                                {{ $daysRemMs < 0 ? ('Lewat ' . abs($daysRemMs) . ' Hari') : ($daysRemMs . ' Hari Sisa') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- 4. SDM yang Ikut --}}
                                <td class="py-3.5 px-4">
                                    <div class="max-w-[230px] flex flex-wrap gap-1">
                                        @foreach(array_slice($msSdmNames, 0, 3) as $sdm)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                {{ $sdm }}
                                            </span>
                                        @endforeach
                                        @if(count($msSdmNames) > 3)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                +{{ count($msSdmNames) - 3 }} lainnya
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- 5. Progress PM & SLA --}}
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between text-xs gap-2">
                                            <span class="font-bold text-[#1E293B]">{{ $msRow['completed_cycles'] ?? 0 }} / {{ $msRow['total_cycles'] ?? 0 }} PM</span>
                                            <span class="font-extrabold text-[11px] {{ $pmPercent >= 80 ? 'text-emerald-700' : 'text-[#8F0A0D]' }}">{{ $pmPercent }}%</span>
                                        </div>
                                        <div class="w-36 bg-slate-100 rounded-full h-1.5 overflow-hidden border border-slate-200">
                                            <div class="h-1.5 rounded-full transition-all {{ $pmPercent >= 80 ? 'bg-emerald-600' : 'bg-[#8F0A0D]' }}" style="width: {{ min(100, $pmPercent) }}%"></div>
                                        </div>
                                        <p class="text-[10px] {{ ($msRow['is_sla_met'] ?? true) ? 'text-emerald-700 font-semibold' : 'text-amber-700 font-semibold' }}">
                                            SLA: {{ number_format($slaPct, 1) }}% (Target {{ number_format($msRow['target_sla'] ?? 99.5, 2) }}%)
                                        </p>
                                    </div>
                                </td>

                                {{-- 6. Aksi: View Detail + PDF SLA --}}
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <button type="button"
                                                @click='openDetailModal(@json($msDetailPayload))'
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white border border-[#CBD5E1] hover:border-emerald-600 text-[#1E293B] hover:text-emerald-800 text-[11px] font-bold transition shadow-2xs cursor-pointer"
                                                title="Lihat Ringkasan & Hasil Laporan Managed Service">
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>View Detail</span>
                                        </button>
                                        <a href="{{ route('ms.reporting.project_pdf', $mp->id) }}"
                                           target="_blank"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 hover:border-emerald-400 text-emerald-800 text-[11px] font-bold transition shadow-2xs"
                                           title="Lihat Hasil Export PDF SLA">
                                            <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                            </svg>
                                            <span>PDF SLA</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($rowLimit && $msTotalRows > 0)
                <div class="px-5 py-3.5 bg-[#F8FAFC] border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span class="text-[11.5px] text-[#64748B] font-medium">
                        Menampilkan <strong class="text-[#1E293B]">{{ $visibleMsRows->count() }}</strong> dari <strong class="text-[#1E293B]">{{ $msTotalRows }}</strong> kontrak Managed Service terbaru
                    </span>
                    <a href="{{ route('head.projects.index', ['tab' => 'ms']) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:underline">
                        <span>Lihat Semua Proyek Managed Service</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            @endif
        @endif
    </div>

    {{-- ========================================================== --}}
    {{-- MODAL VIEW DETAIL (4 PILAR + HASIL EXPORT PDF)             --}}
    {{-- ========================================================== --}}
    <template x-teleport="body">
        <div x-show="detailModalOpen"
             x-cloak
             @keydown.escape.window="detailModalOpen = false"
             class="fixed inset-0 z-[99999] bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.outside="detailModalOpen = false"
                 class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden">
                {{-- Header Modal --}}
                <div class="px-6 py-4 border-b border-slate-100 bg-[#F8FAFC] flex items-start justify-between gap-3 shrink-0">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-red-50 text-[#8F0A0D] border border-red-200"
                              x-text="detailItem?.category || 'REPORTING PROYEK'"></span>
                        <h3 class="text-base font-extrabold text-slate-900 mt-1 leading-snug" x-text="detailItem?.name"></h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            <span class="font-semibold text-slate-700" x-text="detailItem?.client"></span>
                            <span> &bull; </span>
                            <span x-text="detailItem?.location"></span>
                        </p>
                    </div>
                    <button type="button" @click="detailModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-200 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Body Modal: 4 Pilar Utama + Daftar Export PDF --}}
                <div class="p-6 overflow-y-auto space-y-5 flex-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        {{-- 1. Expenses --}}
                        <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-1">
                            <div class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Expenses &amp; Anggaran</div>
                            <div class="text-lg font-black text-slate-900" x-text="detailItem?.expenses_label"></div>
                            <div class="text-[11px] text-slate-500" x-text="detailItem?.budget_label"></div>
                            <div class="text-[11px] font-bold text-[#8F0A0D]" x-text="detailItem?.budget_pct_label"></div>
                        </div>

                        {{-- 2. Durasi Project --}}
                        <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-1">
                            <div class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Durasi Project</div>
                            <div class="text-lg font-black text-slate-900" x-text="detailItem?.duration_label"></div>
                            <div class="text-[11px] text-slate-500" x-text="detailItem?.date_range_label"></div>
                            <div class="text-[11px] font-bold text-emerald-700" x-text="detailItem?.days_rem_label"></div>
                        </div>

                        {{-- 3. Resources --}}
                        <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-1.5">
                            <div class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Resources</div>
                            <div class="text-xs font-bold text-slate-800">
                                PIC / PM: <span class="text-[#8F0A0D]" x-text="detailItem?.pm_name"></span>
                            </div>
                            <div class="flex flex-wrap gap-1 pt-0.5">
                                <template x-for="(nm, idx) in (detailItem?.sdm_names || [])" :key="idx">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200" x-text="nm"></span>
                                </template>
                            </div>
                        </div>

                        {{-- 4. Progress --}}
                        <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-1.5">
                            <div class="text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Progress &amp; Status</div>
                            <div class="flex items-center justify-between">
                                <span class="text-lg font-black text-[#8F0A0D]" x-text="(detailItem?.progress_pct ?? 0) + '%'"></span>
                                <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-700 border border-slate-200" x-text="detailItem?.health_status"></span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200">
                                <div class="h-2 rounded-full bg-[#8F0A0D]" :style="'width:' + Math.min(100, detailItem?.progress_pct ?? 0) + '%'"></div>
                            </div>
                            <div class="text-[11px] text-slate-500" x-text="detailItem?.progress_sub"></div>
                        </div>
                    </div>

                    {{-- Hasil Export Laporan PDF (Read-Only) --}}
                    <div class="pt-2 border-t border-slate-100 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Hasil Export Laporan Proyek (PDF)</h4>
                            <span class="text-[10.5px] font-mono text-slate-500" x-text="detailItem?.last_doc_number"></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <template x-for="(exp, eidx) in (detailItem?.exports || [])" :key="eidx">
                                <a :href="exp.url"
                                   target="_blank"
                                   class="flex items-center justify-between gap-2 p-3 rounded-xl border border-slate-200 hover:border-[#8F0A0D] hover:bg-red-50/40 transition text-left">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 truncate" x-text="exp.label"></div>
                                        <div class="text-[10.5px] text-slate-500 line-clamp-1 mt-0.5" x-text="exp.desc"></div>
                                    </div>
                                    <span class="px-2 py-1 rounded-md text-[10px] font-bold bg-[#8F0A0D] text-white shrink-0" x-text="exp.badge"></span>
                                </a>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
