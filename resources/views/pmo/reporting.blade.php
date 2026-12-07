@extends('layouts.app')

@section('title', 'Reporting Kinerja Proyek Implementasi PMO - PT IP Network Solusindo')

@push('styles')
<style>
    [x-cloak] { display: none !important; }

    .ipnet-card {
        background-color: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 20px;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .ipnet-badge-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #8F0A0D;
        display: inline-block;
        margin-right: 8px;
    }
    @keyframes fadeUpStagger {
        0% { opacity: 0; transform: translateY(16px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .anim-fade-up {
        animation: fadeUpStagger 0.4s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    .anim-delay-1 { animation-delay: 0.05s !important; }
    .anim-delay-2 { animation-delay: 0.1s !important; }
    .anim-delay-3 { animation-delay: 0.15s !important; }
</style>
@endpush

@section('content')
<div class="flex h-screen overflow-hidden bg-[#F8FAFC] font-sans"
     x-data="{
         exportModalOpen: false,
         exportProjectId: null,
         exportProjectName: '',
         exportLastDocNo: '',
         exportDocNo: '',
         openExportModal(id, name, lastDoc, nextDoc) {
             this.exportProjectId = id;
             this.exportProjectName = name;
             this.exportLastDocNo = lastDoc || '-';
             this.exportDocNo = nextDoc || '';
             this.exportModalOpen = true;
         },
         getRowExportUrl(type) {
             if (!this.exportProjectId) return '#';
             let url = '{{ url('pmo/projects') }}/' + this.exportProjectId + '/export-pdf?type=' + type;
             if (this.exportDocNo && this.exportDocNo.trim() !== '') {
                 url += '&doc_number=' + encodeURIComponent(this.exportDocNo.trim());
             }
             url += '&_t=' + Date.now();
             return url;
         }
     }">
    @include('components.sidebar')

    <div class="flex-1 min-w-0 overflow-y-auto">
        @include('components.topbar', ['title' => 'Reporting Kinerja Proyek PMO'])

        <div class="p-4 sm:p-6 lg:p-7 space-y-6 max-w-[1680px] mx-auto anim-fade-up">

            {{-- Flash Messages --}}
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between text-[13px] font-semibold shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between text-[13px] font-semibold shadow-xs">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- ========================================================== -->
            <!-- 1. HEADER CARD                                             -->
            <!-- ========================================================== -->
            <div class="ipnet-card p-5 sm:p-6 anim-fade-up anim-delay-1">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                            <span class="ipnet-badge-dot"></span> MONITORING IMPLEMENTASI &amp; KURVA S PMO
                        </p>
                        <h2 class="text-[20px] font-bold text-[#1E293B] tracking-tight mt-0.5">Reporting Kinerja &amp; Rekapitulasi Proyek</h2>
                        <p class="text-[13px] text-[#64748B] mt-0.5">Monitoring real-time capaian WBS deliverables, progres Kurva S, realisasi anggaran (expenses), dan ekspor laporan PDF proyek implementasi PMO.</p>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0 self-start lg:self-center flex-wrap">
                        <a href="{{ route('pmo.reporting.export_portfolio_pdf', request()->query()) }}"
                           target="_blank"
                           class="px-3.5 py-2 text-xs font-bold text-[#8F0A0D] bg-white border border-[#FCA5A5] hover:bg-[#FEF2F2] hover:border-[#8F0A0D] rounded-xl shadow-xs transition flex items-center gap-2 cursor-pointer active:scale-95"
                           title="Unduh Rekapitulasi Portofolio Proyek Implementasi PMO dalam bentuk PDF">
                            <svg class="w-4 h-4 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11v6m0 0l-2.5-2.5M12 17l2.5-2.5"/>
                            </svg>
                            <span>Export PDF Portofolio</span>
                        </a>

                        <a href="{{ route('pmo.implementations.index') }}"
                           class="btn-ipnet-gradient px-4 py-2 text-xs font-bold text-white rounded-xl shadow-md transition flex items-center gap-2 cursor-pointer active:scale-95">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                            <span>Daftar Proyek</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- ========================================================== -->
            <!-- 2. FILTER CONTROLS                                         -->
            <!-- ========================================================== -->
            <div class="ipnet-card p-4 sm:p-5 anim-fade-up anim-delay-2">
                <form method="GET" action="{{ route('pmo.reporting.index') }}" class="flex flex-col md:flex-row flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-col sm:flex-row flex-wrap items-center gap-3 w-full md:w-auto flex-1">
                        {{-- Search Input --}}
                        <div class="relative flex-1 min-w-[260px] w-full sm:w-auto">
                            <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-[#94A3B8]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="Cari nama project, nomor SO/PO, client, lokasi, atau PM..."
                                   class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-[#CBD5E1] text-[12.5px] font-semibold text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition-all shadow-xs placeholder-[#94A3B8]">
                        </div>

                        {{-- Filter Status Kesehatan --}}
                        <select name="health" onchange="this.form.submit()"
                                class="w-full sm:w-48 px-3 py-2 rounded-xl border border-[#CBD5E1] text-[12.5px] font-semibold text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] cursor-pointer shadow-xs">
                            <option value="all">Semua Status Kesehatan</option>
                            <option value="On-Track" {{ request('health') === 'On-Track' ? 'selected' : '' }}>On-Track</option>
                            <option value="At-Risk" {{ request('health') === 'At-Risk' ? 'selected' : '' }}>At-Risk</option>
                            <option value="Delayed" {{ request('health') === 'Delayed' ? 'selected' : '' }}>Delayed</option>
                            <option value="Completed" {{ request('health') === 'Completed' ? 'selected' : '' }}>Completed</option>
                        </select>

                        {{-- Reset Filter Button --}}
                        @if(request('search') || (request('health') && request('health') !== 'all') || (request('per_page') && request('per_page') != 10))
                            <a href="{{ route('pmo.reporting.index') }}"
                               class="px-3 py-2 text-[12px] font-bold text-[#64748B] hover:text-[#8F0A0D] bg-[#F8FAFC] hover:bg-[#FEF2F2] border border-[#E2E8F0] hover:border-[#FCA5A5] rounded-xl transition cursor-pointer">
                                Reset Filter
                            </a>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 self-end md:self-center shrink-0">
                        <span class="text-[12px] font-semibold text-[#64748B]">Tampilkan:</span>
                        <select name="per_page" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-xl border border-[#CBD5E1] text-[12px] font-bold text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] cursor-pointer shadow-xs">
                            <option value="5" {{ request('per_page', $perPage ?? 10) == 5 ? 'selected' : '' }}>5 baris</option>
                            <option value="10" {{ request('per_page', $perPage ?? 10) == 10 ? 'selected' : '' }}>10 baris</option>
                            <option value="25" {{ request('per_page', $perPage ?? 10) == 25 ? 'selected' : '' }}>25 baris</option>
                            <option value="50" {{ request('per_page', $perPage ?? 10) == 50 ? 'selected' : '' }}>50 baris</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- ========================================================== -->
            <!-- 3. TABEL REPORTING KINERJA PROYEK IMPLEMENTASI PMO         -->
            <!-- ========================================================== -->
            <div class="ipnet-card anim-fade-up anim-delay-3">
                @if($projects->isEmpty())
                    <div class="p-12 text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-gray-50 border border-gray-200 flex items-center justify-center text-gray-400 mx-auto">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <h4 class="text-sm font-bold text-[#1E293B]">Tidak ada data proyek implementasi yang sesuai filter</h4>
                        <p class="text-xs text-[#64748B]">Silakan reset filter pencarian atau tambahkan proyek implementasi pada menu Projects.</p>
                    </div>
                @else
                    <div class="overflow-x-auto rounded-[20px]">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[10.5px] font-extrabold tracking-wider text-[#64748B] uppercase">
                                    <th class="py-3.5 px-4">Nama Project &amp; Client</th>
                                    <th class="py-3.5 px-4">Progress WBS &amp; Kurva S</th>
                                    <th class="py-3.5 px-4">Status Kesehatan</th>
                                    <th class="py-3.5 px-4">Anggaran &amp; Expenses</th>
                                    <th class="py-3.5 px-4">Dokumen &amp; No. Report</th>
                                    <th class="py-3.5 px-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F1F5F9]">
                                @foreach($projects as $row)
                                    @php
                                        $p = $row['project'];
                                        $actualProgress = $row['actual_progress'];
                                        $health = $row['health_status'];
                                        $daysRem = $row['days_remaining'];
                                        $healthBadge = match($health) {
                                            'Completed' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'Delayed'   => 'bg-rose-50 text-rose-700 border-rose-200',
                                            'At-Risk'   => 'bg-amber-50 text-amber-800 border-amber-200',
                                            default     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        };
                                        $poOrSo = $p->so_number ?: ($p->po_spk_number ?: ($p->po_number ?: null));
                                    @endphp
                                    <tr class="hover:bg-[#F8FAFC]/80 transition">
                                        {{-- 1. Nama Project & Client --}}
                                        <td class="py-3.5 px-4">
                                            <div class="max-w-[320px]">
                                                <a href="{{ route('pmo.projects.show', $p->id) }}" class="font-bold text-[#1E293B] text-[13px] hover:text-[#8F0A0D] transition line-clamp-1" title="{{ $p->name }}">
                                                    {{ $p->name }}
                                                </a>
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
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                        {{ $p->project_type ?: 'One-Time Project' }}
                                                    </span>
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-slate-50 text-slate-600 border border-slate-200">
                                                        {{ $row['division_name'] }}
                                                    </span>
                                                    @if(!empty($row['assigned_engineers']) && count($row['assigned_engineers']) > 0)
                                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                                              title="Engineer: {{ collect($row['assigned_engineers'])->pluck('name')->implode(', ') }}">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                                            <span class="truncate max-w-[180px]">{{ collect($row['assigned_engineers'])->pluck('name')->implode(', ') }}</span>
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                                            Menunggu Lead Engineer
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>

                                        {{-- 2. Progress WBS & Kurva S --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="space-y-1.5">
                                                <div class="flex items-center justify-between text-xs gap-2">
                                                    <span class="font-bold text-[#1E293B]">{{ $row['completed_tasks'] }} / {{ $row['total_tasks'] }} Tasks</span>
                                                    <span class="font-extrabold text-[11px] {{ $actualProgress >= 80 ? 'text-emerald-700' : 'text-[#8F0A0D]' }}">{{ number_format($actualProgress, 1) }}%</span>
                                                </div>
                                                <div class="w-36 bg-slate-100 rounded-full h-1.5 overflow-hidden border border-slate-200">
                                                    <div class="h-1.5 rounded-full transition-all {{ $actualProgress >= 80 ? 'bg-emerald-600' : 'bg-[#8F0A0D]' }}" style="width: {{ min(100, $actualProgress) }}%"></div>
                                                </div>
                                                <p class="text-[10px] text-slate-400">
                                                    PM: <span class="text-slate-600 font-semibold">{{ $p->pm ? $p->pm->name : 'Belum Ditentukan' }}</span>
                                                </p>
                                            </div>
                                        </td>

                                        {{-- 3. Status Kesehatan --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="space-y-1">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border shadow-2xs {{ $healthBadge }}">
                                                    {{ $health }}
                                                </span>
                                                <div class="text-[10.5px] font-mono text-slate-600 font-semibold">
                                                    Deadline: {{ $p->deadline ? \Carbon\Carbon::parse($p->deadline)->format('d M Y') : '-' }}
                                                </div>
                                                @if($daysRem !== null && $health !== 'Completed')
                                                    <p class="text-[10px] {{ $daysRem < 0 ? 'text-rose-600 font-bold' : ($daysRem <= 7 ? 'text-amber-700 font-semibold' : 'text-slate-400') }}">
                                                        {{ $daysRem < 0 ? ('Terlambat ' . abs($daysRem) . ' Hari') : ($daysRem . ' Hari Sisa') }}
                                                    </p>
                                                @endif
                                            </div>
                                        </td>

                                        {{-- 4. Anggaran & Expenses --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="space-y-0.5">
                                                <div class="font-bold text-[#1E293B] text-xs">
                                                    Rp {{ number_format($row['total_spend'], 0, ',', '.') }}
                                                </div>
                                                <div class="text-[10px] text-slate-500">
                                                    Budget: Rp {{ number_format($row['contract_value'], 0, ',', '.') }}
                                                </div>
                                                <span class="inline-block text-[10px] font-bold {{ $row['budget_percent'] > 90 ? 'text-rose-600' : 'text-emerald-700' }}">
                                                    {{ $row['budget_percent'] }}% Terpakai
                                                </span>
                                            </div>
                                        </td>

                                        {{-- 5. Dokumen & No. Report --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="space-y-1">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold {{ $row['docs_completed_count'] >= 11 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                                    {{ $row['docs_completed_count'] }} / {{ $row['docs_total_count'] }} Dokumen
                                                </span>
                                                <div class="text-[10px] font-mono text-slate-500 truncate max-w-[180px]" title="{{ $row['last_doc_number'] ?: 'Belum pernah export PDF' }}">
                                                    Last: <strong class="text-slate-700">{{ $row['last_doc_number'] ?: '-' }}</strong>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- 6. Aksi --}}
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            <div class="inline-flex items-center justify-center gap-1.5">
                                                <a href="{{ route('pmo.projects.show', $p->id) }}"
                                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white border border-[#CBD5E1] hover:border-[#8F0A0D] text-[#1E293B] hover:text-[#8F0A0D] text-[11px] font-bold transition shadow-2xs cursor-pointer"
                                                   title="Buka Dashboard Proyek PMO">
                                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                    <span>Detail</span>
                                                </a>

                                                <button type="button"
                                                        @click="openExportModal({{ $p->id }}, {{ Js::from($p->name) }}, {{ Js::from($row['last_doc_number'] ?: '-') }}, {{ Js::from($row['next_doc_number']) }})"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#FEF2F2] border border-[#FECACA] hover:bg-[#FEE2E2] hover:border-[#F87171] text-[#991B1B] text-[11px] font-bold transition shadow-2xs cursor-pointer"
                                                        title="Unduh Laporan PDF Proyek">
                                                    <svg class="w-3.5 h-3.5 text-[#DC2626]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11v6m0 0l-2.5-2.5M12 17l2.5-2.5"/>
                                                    </svg>
                                                    <span>Export PDF</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination Controls --}}
                    @if($projects->hasPages())
                        <div class="p-4 border-t border-[#E2E8F0] bg-[#F8FAFC] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs rounded-b-[20px]">
                            <span class="text-slate-500">
                                Menampilkan {{ $projects->firstItem() }} s/d {{ $projects->lastItem() }} dari {{ $projects->total() }} proyek
                            </span>
                            <div>
                                {{ $projects->links() }}
                            </div>
                        </div>
                    @endif
                @endif
            </div>

        </div>
    </div>

    {{-- MODAL EXPORT PDF LAPORAN PROYEK --}}
    <template x-teleport="body">
        <div x-show="exportModalOpen"
             x-cloak
             @keydown.escape.window="exportModalOpen = false"
             class="fixed inset-0 z-[99999] bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.outside="exportModalOpen = false"
                 class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-md w-full p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <p class="text-[10px] font-bold text-[#8F0A0D] uppercase tracking-wider">EXPORT LAPORAN PDF PMO</p>
                        <h3 class="text-sm font-bold text-slate-900 mt-0.5 line-clamp-2" x-text="exportProjectName"></h3>
                    </div>
                    <button type="button" @click="exportModalOpen = false" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1.5">
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                        <span>Nama Dokumen Terakhir:</span>
                        <span class="font-mono font-bold text-slate-700" x-text="exportLastDocNo"></span>
                    </div>
                    <label class="block text-[11px] font-bold text-slate-700">Nama Dokumen Keluaran (Bisa Diedit Manual):</label>
                    <input type="text"
                           x-model="exportDocNo"
                           placeholder="IPNET/PMO-RPT/..."
                           class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono font-bold text-[#8F0A0D] focus:border-[#8F0A0D] outline-none">
                </div>

                <div class="space-y-2 text-xs">
                    <a :href="getRowExportUrl('weekly')" target="_blank" @click="exportModalOpen = false"
                       class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-200 hover:border-[#8F0A0D] hover:bg-slate-50 transition text-slate-800 font-semibold">
                        <div>
                            <div class="font-bold">1. Weekly Progress</div>
                            <div class="text-[10.5px] text-slate-400 font-normal">Jadwal kerja &amp; WBS deliverables mingguan</div>
                        </div>
                        <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">WBS</span>
                    </a>

                    <a :href="getRowExportUrl('scurve')" target="_blank" @click="exportModalOpen = false"
                       class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-200 hover:border-[#8F0A0D] hover:bg-slate-50 transition text-slate-800 font-semibold">
                        <div>
                            <div class="font-bold">2. Curva S</div>
                            <div class="text-[10.5px] text-slate-400 font-normal">Grafik Kurva S &amp; matriks kumulatif</div>
                        </div>
                        <span class="text-[10px] px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 font-bold">Grafik</span>
                    </a>

                    <a :href="getRowExportUrl('expenses')" target="_blank" @click="exportModalOpen = false"
                       class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-200 hover:border-[#8F0A0D] hover:bg-slate-50 transition text-slate-800 font-semibold">
                        <div>
                            <div class="font-bold">3. Expenses</div>
                            <div class="text-[10.5px] text-slate-400 font-normal">Rekap budget &amp; realisasi pengeluaran</div>
                        </div>
                        <span class="text-[10px] px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 font-bold">Biaya</span>
                    </a>

                    <a :href="getRowExportUrl('full')" target="_blank" @click="exportModalOpen = false"
                       class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-[#FCA5A5] bg-red-50/50 hover:bg-red-50 hover:border-[#8F0A0D] transition text-[#8F0A0D] font-bold">
                        <div>
                            <div class="font-bold">4. Versi Lengkap</div>
                            <div class="text-[10.5px] text-red-700/70 font-normal">Semua bagian: Kurva S, WBS &amp; Expenses</div>
                        </div>
                        <span class="text-[10px] px-2 py-0.5 rounded bg-[#8F0A0D] text-white font-bold">Full</span>
                    </a>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection
