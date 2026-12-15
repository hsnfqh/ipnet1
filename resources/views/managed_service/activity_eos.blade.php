@extends('layouts.app')

@section('title', 'Activity EOS - Managed Service')

@push('styles')
<style>
    :root {
        --ipnet-primary: #8F0A0D;
        --ipnet-primary-hover: #73080A;
    }
    .ipnet-card {
        background-color: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 4px 12px rgba(0, 0, 0, 0.02);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .btn-ipnet-gradient {
        background: linear-gradient(135deg, #8F0A0D 0%, #B81525 100%);
        color: #FFFFFF;
        transition: all 0.2s ease;
    }
    .btn-ipnet-gradient:hover {
        background: linear-gradient(135deg, #7A080B 0%, #9E0E1D 100%);
        box-shadow: 0 6px 16px rgba(143, 10, 13, 0.25);
        transform: translateY(-1px);
    }
</style>
@endpush

@section('content')
<div class="flex h-screen overflow-hidden bg-[#F8FAFC] font-sans" x-data="activityEosPrototype()" x-cloak>
    @include('components.sidebar')

    <div class="flex-1 min-w-0 overflow-y-auto">
        @include('components.topbar', ['title' => 'Activity EOS'])

        <div class="p-4 sm:p-6 lg:p-7 space-y-6 max-w-[1600px] mx-auto animate-fade-in">

            {{-- ═══ Page Banner (Konsisten dengan Activity Log) ═══ --}}
            <div class="bg-white border border-[#E2E8F0] rounded-2xl px-6 py-5 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#8F0A0D] inline-block"></span>
                            <span class="text-[10.5px] font-bold text-[#8F0A0D] uppercase tracking-widest">
                                MANAGED SERVICE &bull; ENGINEER ON-SITE
                            </span>
                        </div>
                        <h1 class="text-[20px] font-bold text-[#0F172A] leading-snug">
                            Activity Engineer On-Site (EOS)
                        </h1>
                        <p class="text-[12.5px] text-[#64748B] mt-1">
                            Daftar pencatatan aktivitas harian EOS beserta pratinjau dokumen pendukung.
                        </p>
                    </div>

                    <div class="shrink-0 flex flex-wrap items-center gap-2.5">
                        <button type="button"
                                @click="openInputModal()"
                                class="btn-ipnet-gradient px-5 py-2.5 rounded-xl font-bold text-[12.5px] flex items-center gap-2 transition-all cursor-pointer shadow-md whitespace-nowrap">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            Input Aktivitas
                        </button>
                    </div>
                </div>
            </div>

            {{-- Filter & Periode Bar --}}
            <div class="ipnet-card p-4 sm:p-5 space-y-3.5">
                {{-- Baris 1: Toggle Periode (Semua / Harian / Mingguan / Tahunan) + Search --}}
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="inline-flex items-center p-1 rounded-xl bg-[#F1F5F9] border border-[#E2E8F0] self-start">
                        <button type="button" @click="setPeriodMode('all')"
                                :class="periodMode === 'all' ? 'bg-white text-[#8F0A0D] shadow-xs font-bold' : 'text-[#64748B] hover:text-[#1E293B] font-semibold'"
                                class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer">
                            Semua
                        </button>
                        <button type="button" @click="setPeriodMode('daily')"
                                :class="periodMode === 'daily' ? 'bg-white text-[#8F0A0D] shadow-xs font-bold' : 'text-[#64748B] hover:text-[#1E293B] font-semibold'"
                                class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer">
                            Harian
                        </button>
                        <button type="button" @click="setPeriodMode('weekly')"
                                :class="periodMode === 'weekly' ? 'bg-white text-[#8F0A0D] shadow-xs font-bold' : 'text-[#64748B] hover:text-[#1E293B] font-semibold'"
                                class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer">
                            Mingguan
                        </button>
                        <button type="button" @click="setPeriodMode('yearly')"
                                :class="periodMode === 'yearly' ? 'bg-white text-[#8F0A0D] shadow-xs font-bold' : 'text-[#64748B] hover:text-[#1E293B] font-semibold'"
                                class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer">
                            Tahunan
                        </button>
                    </div>

                    <div class="relative flex-1 max-w-md">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               x-model="searchQuery"
                               placeholder="Cari aktivitas, klien, atau lokasi..."
                               class="w-full pl-10 pr-4 py-2 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-xs text-[#1E293B] outline-none focus:bg-white focus:border-[#8F0A0D] transition">
                    </div>
                </div>

                {{-- Baris 2: Filter by Nama EOS, Nama Project, Tanggal / Tahun --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 pt-2 border-t border-[#F1F5F9] items-end">
                    <div class="lg:col-span-3 relative" @click.outside="filterEngineerOpen = false">
                        <label class="block text-[10.5px] font-bold text-[#64748B] uppercase tracking-wider mb-1">Filter Nama EOS</label>
                        <button type="button"
                                @click="filterEngineerOpen = !filterEngineerOpen; filterProjectOpen = false; if (filterEngineerOpen) { $nextTick(() => $refs.filterEngSearch?.focus()); }"
                                class="w-full px-3 py-2 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-xs text-left flex items-center justify-between gap-2 outline-none focus:bg-white focus:border-[#8F0A0D] hover:border-slate-400 transition cursor-pointer">
                            <span class="truncate font-semibold"
                                  :class="filterEngineer ? 'text-[#1E293B]' : 'text-[#64748B]'"
                                  x-text="filterEngineer || 'Semua Engineer EOS'"></span>
                            <span class="flex items-center gap-1 shrink-0">
                                <span x-show="filterEngineer"
                                      @click.stop="filterEngineer = ''"
                                      class="text-slate-400 hover:text-rose-600 px-1 text-sm leading-none"
                                      title="Reset">&times;</span>
                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="filterEngineerOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </span>
                        </button>

                        <div x-show="filterEngineerOpen"
                             x-transition.opacity
                             class="absolute left-0 right-0 mt-1.5 bg-white border border-[#E2E8F0] rounded-xl shadow-xl z-30 overflow-hidden">
                            <div class="p-2 border-b border-[#F1F5F9] bg-[#F8FAFC]">
                                <input type="text"
                                       x-ref="filterEngSearch"
                                       x-model="filterEngineerSearch"
                                       placeholder="Cari nama EOS..."
                                       class="w-full px-2.5 py-1.5 bg-white border border-[#CBD5E1] rounded-lg text-xs text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                            </div>
                            <div class="max-h-52 overflow-y-auto divide-y divide-[#F8FAFC]">
                                <button type="button"
                                        @click="filterEngineer = ''; filterEngineerOpen = false; filterEngineerSearch = ''"
                                        class="w-full text-left px-3 py-2 text-xs font-semibold hover:bg-slate-50 transition cursor-pointer"
                                        :class="!filterEngineer ? 'bg-rose-50 text-[#8F0A0D]' : 'text-[#64748B]'">
                                    Semua Engineer EOS
                                </button>
                                <template x-for="eng in filteredFilterEngineers" :key="eng.id">
                                    <button type="button"
                                            @click="filterEngineer = eng.name; filterEngineerOpen = false; filterEngineerSearch = ''"
                                            class="w-full text-left px-3 py-2 text-xs font-semibold hover:bg-rose-50/70 transition cursor-pointer flex items-center justify-between gap-2"
                                            :class="filterEngineer === eng.name ? 'bg-rose-50 text-[#8F0A0D]' : 'text-[#1E293B]'">
                                        <span class="truncate" x-text="eng.name"></span>
                                    </button>
                                </template>
                                <div x-show="filteredFilterEngineers.length === 0" class="px-3 py-3 text-center text-xs text-slate-400 italic">
                                    Engineer tidak ditemukan
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-5 relative" @click.outside="filterProjectOpen = false">
                        <label class="block text-[10.5px] font-bold text-[#64748B] uppercase tracking-wider mb-1">Filter Nama Project</label>
                        <button type="button"
                                @click="filterProjectOpen = !filterProjectOpen; filterEngineerOpen = false; if (filterProjectOpen) { $nextTick(() => $refs.filterProjSearch?.focus()); }"
                                class="w-full px-3 py-2 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-xs text-left flex items-center justify-between gap-2 outline-none focus:bg-white focus:border-[#8F0A0D] hover:border-slate-400 transition cursor-pointer">
                            <span class="truncate font-semibold"
                                  :class="filterProject ? 'text-[#1E293B]' : 'text-[#64748B]'"
                                  x-text="filterProject || 'Semua Project'"></span>
                            <span class="flex items-center gap-1 shrink-0">
                                <span x-show="filterProject"
                                      @click.stop="filterProject = ''"
                                      class="text-slate-400 hover:text-rose-600 px-1 text-sm leading-none"
                                      title="Reset">&times;</span>
                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="filterProjectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </span>
                        </button>

                        <div x-show="filterProjectOpen"
                             x-transition.opacity
                             class="absolute left-0 right-0 mt-1.5 bg-white border border-[#E2E8F0] rounded-xl shadow-xl z-30 overflow-hidden">
                            <div class="p-2 border-b border-[#F1F5F9] bg-[#F8FAFC]">
                                <input type="text"
                                       x-ref="filterProjSearch"
                                       x-model="filterProjectSearch"
                                       placeholder="Cari nama project..."
                                       class="w-full px-2.5 py-1.5 bg-white border border-[#CBD5E1] rounded-lg text-xs text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                            </div>
                            <div class="max-h-56 overflow-y-auto divide-y divide-[#F8FAFC]">
                                <button type="button"
                                        @click="filterProject = ''; filterProjectOpen = false; filterProjectSearch = ''"
                                        class="w-full text-left px-3 py-2 text-xs font-semibold hover:bg-slate-50 transition cursor-pointer"
                                        :class="!filterProject ? 'bg-rose-50 text-[#8F0A0D]' : 'text-[#64748B]'">
                                    Semua Project
                                </button>
                                <template x-for="proj in filteredFilterProjects" :key="proj.id">
                                    <button type="button"
                                            @click="filterProject = proj.name; filterProjectOpen = false; filterProjectSearch = ''"
                                            class="w-full text-left px-3 py-2 hover:bg-rose-50/70 transition flex flex-col gap-0.5 cursor-pointer"
                                            :class="filterProject === proj.name ? 'bg-rose-50 text-[#8F0A0D]' : 'text-[#1E293B]'">
                                        <span class="text-xs font-semibold leading-snug break-words" x-text="proj.name"></span>
                                        <span x-show="proj.client" class="text-[10.5px] text-[#64748B]" x-text="proj.client"></span>
                                    </button>
                                </template>
                                <div x-show="filteredFilterProjects.length === 0" class="px-3 py-3 text-center text-xs text-slate-400 italic">
                                    Project tidak ditemukan
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-3" x-show="periodMode !== 'yearly'">
                        <label class="block text-[10.5px] font-bold text-[#64748B] uppercase tracking-wider mb-1"
                               x-text="periodMode === 'weekly' ? 'Acuan Tanggal Minggu' : 'Filter Tanggal'"></label>
                        <input type="date"
                               x-model="filterDate"
                               class="w-full px-3 py-2 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-xs font-semibold text-[#1E293B] outline-none focus:bg-white focus:border-[#8F0A0D] transition">
                    </div>

                    <div class="lg:col-span-3" x-show="periodMode === 'yearly'">
                        <label class="block text-[10.5px] font-bold text-[#64748B] uppercase tracking-wider mb-1">Filter Tahun</label>
                        <select x-model="filterYear" class="w-full px-3 py-2 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-xs font-semibold text-[#1E293B] outline-none focus:bg-white focus:border-[#8F0A0D] cursor-pointer">
                            <template x-for="yr in availableYears" :key="yr">
                                <option :value="yr" x-text="yr"></option>
                            </template>
                        </select>
                    </div>

                    <div class="lg:col-span-1 flex justify-end">
                        <button type="button"
                                @click="resetFilters()"
                                class="w-full px-3 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 transition cursor-pointer text-center">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            {{-- Tabel Utama Activity EOS --}}
            <div class="ipnet-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E8F0] bg-[#F8FAFC] flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-[#1E293B]">Log Aktivitas EOS</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-200/80 text-slate-700"
                              x-text="filteredRows.length + ' Data'"></span>
                    </div>
                    <span class="text-[11px] font-semibold text-[#64748B]" x-text="periodSummaryLabel"></span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[#F8FAFC] text-[10.5px] font-bold tracking-wider text-[#64748B] uppercase border-b border-[#E2E8F0]">
                                <th class="py-3.5 px-4 w-14 text-center whitespace-nowrap">No</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Tanggal</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Engineer</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Start</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Finish</th>
                                <th class="py-3.5 px-4 min-w-[260px]">Activity</th>
                                <th class="py-3.5 px-4 text-center whitespace-nowrap w-44">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9] bg-white">
                            <template x-if="filteredRows.length === 0">
                                <tr>
                                    <td colspan="7" class="py-14 px-6 text-center">
                                        <div class="max-w-sm mx-auto space-y-2.5">
                                            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto border border-slate-200">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                                </svg>
                                            </div>
                                            <p class="text-sm font-bold text-[#1E293B]">Belum ada data Activity EOS</p>
                                            <p class="text-xs text-[#64748B] leading-relaxed">
                                                Klik tombol <strong>Input Aktivitas</strong> untuk mencatat aktivitas harian Engineer On-Site, evidence dokumentasi, dan tanda tangan digital.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <template x-for="(row, idx) in filteredRows" :key="row.id || idx">
                                <tr class="hover:bg-[#F8FAFC]/80 transition">
                                    <td class="py-3.5 px-4 text-center font-bold text-[#64748B]" x-text="idx + 1"></td>
                                    <td class="py-3.5 px-4 whitespace-nowrap font-semibold text-[#1E293B]" x-text="formatDisplayDate(row.tanggal)"></td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-full bg-rose-50 text-[#8F0A0D] border border-rose-200 font-bold text-[10px] flex items-center justify-center shrink-0"
                                                  x-text="(row.identitas?.engineer_pic || 'E').substring(0, 1).toUpperCase()"></span>
                                            <span class="font-semibold text-[#1E293B]" x-text="row.identitas?.engineer_pic || '—'"></span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap font-mono font-bold text-emerald-700" x-text="row.start || '—'"></td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="font-mono font-bold text-slate-700" x-text="row.finish || '—'"></div>
                                        <template x-if="calculateOvertime(row.start, row.finish).hasOvertime">
                                            <span class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold"
                                                  x-text="'Lembur ' + calculateOvertime(row.start, row.finish).durationLabel"></span>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-[#1E293B] text-[12.5px]" x-text="row.activity || '—'"></div>
                                        <div class="text-[11px] text-[#64748B] mt-0.5 flex flex-wrap items-center gap-2">
                                            <span x-show="row.identitas?.nama_project" class="font-semibold text-[#334155]" x-text="row.identitas?.nama_project"></span>
                                            <span x-show="row.identitas?.customer" x-text="'• ' + row.identitas?.customer"></span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center justify-center gap-1.5">
                                            <button type="button"
                                                    @click="openDocumentModal(row)"
                                                    class="w-8 h-8 rounded-lg bg-rose-50 text-[#8F0A0D] hover:bg-rose-100 border border-rose-200 inline-flex items-center justify-center transition cursor-pointer"
                                                    title="Lihat Detail &amp; Dokumen">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </button>
                                            <a :href="`{{ url('/engineer/activity-eos') }}/${row.id}/pdf`"
                                               target="_blank"
                                               class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 inline-flex items-center justify-center transition cursor-pointer"
                                               title="Unduh PDF">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                            </a>
                                            <button type="button"
                                                    @click="openEditModal(row)"
                                                    class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 inline-flex items-center justify-center transition cursor-pointer"
                                                    title="Edit Aktivitas">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>
                                            <button type="button"
                                                    @click="deleteRow(row)"
                                                    class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 inline-flex items-center justify-center transition cursor-pointer"
                                                    title="Hapus Aktivitas">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- MODAL 1: INPUT AKTIVITAS EOS (PROTOTYPE - IDENTITAS, RINCIAN, EVIDENCE, TTD) --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <template x-teleport="body">
        <div x-show="isInputModalOpen"
             x-cloak
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-xs"
             @click.self="isInputModalOpen = false">
            <div class="bg-white rounded-2xl border border-[#E2E8F0] shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
                {{-- Fixed Header --}}
                <div class="px-6 py-4 border-b border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between shrink-0">
                    <div>
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-[#8F0A0D]">FORMULIR LAPORAN HARIAN EOS</span>
                        <h3 class="text-[16px] font-bold text-[#0F172A]" x-text="editingId ? 'Edit Aktivitas Engineer On-Site (EOS)' : 'Input Aktivitas Engineer On-Site (EOS)'"></h3>
                    </div>
                    <button type="button" @click="isInputModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Form Body + Fixed Footer --}}
                <form @submit.prevent="submitPrototypeActivity()" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="p-6 overflow-y-auto flex-1 min-h-0 space-y-5">

                        {{-- BAGIAN 01: IDENTITAS KEGIATAN --}}
                        <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-3.5">
                            <div class="flex items-center gap-2 border-b border-[#E2E8F0] pb-2.5">
                                <span class="w-6 h-6 rounded-lg bg-[#8F0A0D] text-white text-[11px] font-bold flex items-center justify-center">01</span>
                                <div>
                                    <h4 class="text-xs font-bold text-[#0F172A] uppercase tracking-wider">Identitas Kegiatan</h4>
                                    <p class="text-[11px] text-[#64748B]">Informasi waktu, pelanggan, lokasi site, dan PIC Engineer On-Site</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-[#334155] mb-1">Tanggal Aktivitas <span class="text-[#8F0A0D]">*</span></label>
                                    <input type="date" x-model="form.tanggal" required class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs font-semibold text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-[#334155] mb-1">Jam Start <span class="text-[#8F0A0D]">*</span></label>
                                    <input type="time" x-model="form.start" required class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs font-semibold text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-[#334155] mb-1">Jam Finish <span class="text-[#8F0A0D]">*</span></label>
                                    <input type="time" x-model="form.finish" required class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs font-semibold text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                                </div>
                            </div>

                            <template x-if="calculateOvertime(form.start, form.finish).hasOvertime">
                                <div class="px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="flex items-center gap-2 text-amber-900 font-semibold">
                                        <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>
                                            Terhitung Lembur (Di luar jam 17:30):
                                            <strong x-text="calculateOvertime(form.start, form.finish).rangeLabel"></strong>
                                        </span>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 font-bold text-[11px]"
                                          x-text="'Total Lembur: ' + calculateOvertime(form.start, form.finish).durationLabel"></span>
                                </div>
                            </template>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-[#334155] mb-1">Nama Engineer On-Site (EOS) <span class="text-[#8F0A0D]">*</span></label>
                                    <select x-model="form.identitas.engineer_pic" required class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs text-[#1E293B] outline-none focus:border-[#8F0A0D] cursor-pointer">
                                        <option value="">-- Pilih Nama Engineer --</option>
                                        @foreach($eosEngineers ?? [] as $eng)
                                            <option value="{{ $eng->name }}">{{ $eng->name }}{{ $eng->position ? ' (' . $eng->position . ')' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-[#334155] mb-1">Customer / Klien <span class="text-[#8F0A0D]">*</span></label>
                                    <input type="text" x-model="form.identitas.customer" required placeholder="Contoh: Bank Raya / LG Sinarmas" class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-[#334155] mb-1">Site / Lokasi Penugasan</label>
                                    <input type="text" x-model="form.identitas.site_lokasi" placeholder="Contoh: Gedung Pusat Lt. 5 / Data Center" class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                                </div>
                                <div class="relative" @click.outside="projectDropdownOpen = false">
                                    <label class="block text-[11px] font-bold text-[#334155] mb-1">Nama Project</label>
                                    <button type="button"
                                            @click="projectDropdownOpen = !projectDropdownOpen; if (projectDropdownOpen) { $nextTick(() => $refs.projectSearchInput?.focus()); }"
                                            class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs text-left flex items-center justify-between gap-2 outline-none focus:border-[#8F0A0D] hover:border-slate-400 transition cursor-pointer">
                                        <span class="truncate"
                                              :class="form.identitas.nama_project ? 'text-[#1E293B] font-semibold' : 'text-slate-400'"
                                              x-text="form.identitas.nama_project || '-- Pilih Nama Project --'"></span>
                                        <span class="flex items-center gap-1 shrink-0">
                                            <span x-show="form.identitas.nama_project"
                                                  @click.stop="form.identitas.nama_project = ''"
                                                  class="text-slate-400 hover:text-rose-600 px-1 text-sm leading-none"
                                                  title="Hapus pilihan">&times;</span>
                                            <svg class="w-4 h-4 text-slate-400 transition-transform" :class="projectDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </span>
                                    </button>

                                    <div x-show="projectDropdownOpen"
                                         x-transition.opacity
                                         class="absolute left-0 right-0 mt-1.5 bg-white border border-[#E2E8F0] rounded-xl shadow-xl z-30 overflow-hidden">
                                        <div class="p-2 border-b border-[#F1F5F9] bg-[#F8FAFC]">
                                            <input type="text"
                                                   x-ref="projectSearchInput"
                                                   x-model="projectSearch"
                                                   placeholder="Cari nama project..."
                                                   class="w-full px-2.5 py-1.5 bg-white border border-[#CBD5E1] rounded-lg text-xs text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                                        </div>
                                        <div class="max-h-52 overflow-y-auto divide-y divide-[#F8FAFC]">
                                            <template x-for="proj in filteredProjects" :key="proj.id">
                                                <button type="button"
                                                        @click="selectProject(proj)"
                                                        class="w-full text-left px-3 py-2 hover:bg-rose-50/70 transition flex flex-col gap-0.5 cursor-pointer"
                                                        :class="form.identitas.nama_project === proj.name ? 'bg-rose-50 text-[#8F0A0D]' : 'text-[#1E293B]'">
                                                    <span class="text-xs font-semibold leading-snug break-words" x-text="proj.name"></span>
                                                    <span x-show="proj.client" class="text-[10.5px] text-[#64748B]" x-text="proj.client"></span>
                                                </button>
                                            </template>
                                            <div x-show="filteredProjects.length === 0" class="px-3 py-4 text-center text-xs text-slate-400 italic">
                                                Project tidak ditemukan
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label class="block text-[11px] font-bold text-[#334155] mb-1.5">Jenis Aktivitas</label>
                                    <div class="grid grid-cols-3 gap-2 p-2.5 bg-white border border-[#CBD5E1] rounded-xl text-xs text-[#1E293B]">
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                            <input type="checkbox" x-model="form.identitas.jenis_aktivitas.monitoring" class="rounded border-[#CBD5E1] text-[#8F0A0D] focus:ring-[#8F0A0D]">
                                            <span class="font-semibold">Monitoring</span>
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                            <input type="checkbox" x-model="form.identitas.jenis_aktivitas.pm" class="rounded border-[#CBD5E1] text-[#8F0A0D] focus:ring-[#8F0A0D]">
                                            <span class="font-semibold">PM</span>
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                            <input type="checkbox" x-model="form.identitas.jenis_aktivitas.cm" class="rounded border-[#CBD5E1] text-[#8F0A0D] focus:ring-[#8F0A0D]">
                                            <span class="font-semibold">CM</span>
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                            <input type="checkbox" x-model="form.identitas.jenis_aktivitas.incident" class="rounded border-[#CBD5E1] text-[#8F0A0D] focus:ring-[#8F0A0D]">
                                            <span class="font-semibold">Incident</span>
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                            <input type="checkbox" x-model="form.identitas.jenis_aktivitas.request" class="rounded border-[#CBD5E1] text-[#8F0A0D] focus:ring-[#8F0A0D]">
                                            <span class="font-semibold">Request</span>
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                                            <input type="checkbox" x-model="form.identitas.jenis_aktivitas.visit" class="rounded border-[#CBD5E1] text-[#8F0A0D] focus:ring-[#8F0A0D]">
                                            <span class="font-semibold">Visit</span>
                                        </label>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-[#334155] mb-1.5">PIC Customer</label>
                                    <input type="text" x-model="form.identitas.pic_customer" placeholder="Nama PIC / Kontak dari pihak Customer" class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                                </div>
                            </div>
                        </div>

                        {{-- BAGIAN 02: RINCIAN AKTIVITAS --}}
                        <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-3.5">
                            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-[#8F0A0D] text-white text-[11px] font-bold flex items-center justify-center">02</span>
                                    <div>
                                        <h4 class="text-xs font-bold text-[#0F172A] uppercase tracking-wider">Rincian Aktivitas</h4>
                                        <p class="text-[11px] text-[#64748B]">Judul aktivitas utama dan detail langkah pekerjaan di lokasi</p>
                                    </div>
                                </div>
                                <button type="button" @click="addActivityRow()" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white text-[#8F0A0D] border border-rose-200 hover:bg-rose-50 transition cursor-pointer">
                                    + Tambah Baris
                                </button>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-[#334155] mb-1">Ringkasan / Judul Activity Utama <span class="text-[#8F0A0D]">*</span></label>
                                <input type="text" x-model="form.activity" required placeholder="Contoh: Preventive Maintenance Switch Access & Monitoring Link WAN" class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs font-semibold text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                            </div>

                            <div class="space-y-2.5">
                                <template x-for="(item, rIdx) in form.rincian" :key="rIdx">
                                    <div class="p-3.5 rounded-xl bg-white border border-[#E2E8F0] space-y-2.5">
                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                            <div class="sm:col-span-7">
                                                <label class="block text-[10px] font-bold text-[#64748B] mb-1">Perangkat / Area</label>
                                                <input type="text" x-model="item.perangkat" placeholder="Contoh: Core Switch / Firewall" class="w-full px-2.5 py-1.5 border border-[#CBD5E1] rounded-lg text-xs outline-none focus:border-[#8F0A0D]">
                                            </div>
                                            <div class="sm:col-span-4">
                                                <label class="block text-[10px] font-bold text-[#64748B] mb-1">Status</label>
                                                <select x-model="item.status" class="w-full px-2 py-1.5 border border-[#CBD5E1] rounded-lg text-xs bg-white outline-none focus:border-[#8F0A0D]">
                                                    <option value="Selesai">Selesai</option>
                                                    <option value="In Progress">In Progress</option>
                                                    <option value="Pending">Pending</option>
                                                </select>
                                            </div>
                                            <div class="sm:col-span-1 flex justify-end">
                                                <button type="button" @click="removeActivityRow(rIdx)" x-show="form.rincian.length > 1" class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition cursor-pointer" title="Hapus Baris">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-[#64748B] mb-1">Uraian Aktivitas</label>
                                            <textarea x-model="item.aktivitas" rows="3" placeholder="Tuliskan narasi / detail tindakan teknis yang dilakukan di lokasi..." class="w-full px-3 py-2 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-xs text-[#1E293B] leading-relaxed outline-none focus:bg-white focus:border-[#8F0A0D]"></textarea>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- BAGIAN 03: DOKUMENTASI & EVIDENCE --}}
                        <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-3.5">
                            <div class="flex items-center gap-2 border-b border-[#E2E8F0] pb-2.5">
                                <span class="w-6 h-6 rounded-lg bg-[#8F0A0D] text-white text-[11px] font-bold flex items-center justify-center">03</span>
                                <div>
                                    <h4 class="text-xs font-bold text-[#0F172A] uppercase tracking-wider">Dokumentasi &amp; Evidence</h4>
                                    <p class="text-[11px] text-[#64748B]">Unggah foto kegiatan, hasil pengecekan, atau dokumen pendukung (bisa lebih dari 1 file)</p>
                                </div>
                            </div>

                            <label class="flex flex-col items-center justify-center gap-1.5 p-4 rounded-xl border-2 border-dashed border-[#CBD5E1] bg-white hover:border-[#8F0A0D] hover:bg-rose-50/20 transition cursor-pointer">
                                <svg class="w-6 h-6 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                </svg>
                                <span class="text-xs font-bold text-[#1E293B]">Klik untuk memilih file Evidence / Dokumentasi</span>
                                <span class="text-[10.5px] text-[#64748B]">JPG, PNG, PDF, DOC/DOCX (Pratinjau langsung di View Dokumen)</span>
                                <input type="file" multiple accept="image/*,.pdf,.doc,.docx" @change="handleEvidenceFiles($event)" class="hidden">
                            </label>

                            <template x-if="form.evidence.length > 0">
                                <div class="space-y-2">
                                    <template x-for="(ev, eIdx) in form.evidence" :key="eIdx">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 p-2.5 rounded-lg bg-white border border-[#E2E8F0]">
                                            <div class="flex items-center gap-2 min-w-0 sm:w-1/2">
                                                <template x-if="ev.isImage">
                                                    <img :src="ev.url" class="w-9 h-9 rounded object-cover border border-slate-200 shrink-0">
                                                </template>
                                                <template x-if="!ev.isImage">
                                                    <div class="w-9 h-9 rounded bg-rose-50 text-[#8F0A0D] flex items-center justify-center text-[10px] font-bold shrink-0">DOC</div>
                                                </template>
                                                <span class="text-xs font-semibold text-[#1E293B] truncate" x-text="ev.name"></span>
                                            </div>
                                            <div class="flex items-center gap-2 flex-1">
                                                <input type="text" x-model="ev.keterangan" placeholder="Keterangan evidence (opsional)..." class="w-full px-2.5 py-1.5 bg-[#F8FAFC] border border-[#CBD5E1] rounded-lg text-xs text-[#1E293B] outline-none focus:bg-white focus:border-[#8F0A0D]">
                                                <button type="button" @click="removeEvidence(eIdx)" class="text-[11px] font-bold text-rose-600 hover:underline shrink-0 cursor-pointer">Hapus</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <div>
                                <label class="block text-[11px] font-bold text-[#334155] mb-1">Catatan Tambahan / Hasil Akhir</label>
                                <textarea x-model="form.notes" rows="2" placeholder="Catatan hasil pemeriksaan atau tindak lanjut..." class="w-full px-3 py-2 bg-white border border-[#CBD5E1] rounded-xl text-xs text-[#1E293B] outline-none focus:border-[#8F0A0D]"></textarea>
                            </div>
                        </div>

                    </div>

                    {{-- Fixed Footer --}}
                    <div class="px-6 py-3.5 border-t border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-end gap-2.5 shrink-0">
                        <button type="button" @click="isInputModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-bold text-[#334155] bg-white border border-[#CBD5E1] hover:bg-slate-100 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSaving" class="btn-ipnet-gradient px-5 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 cursor-pointer shadow-sm disabled:opacity-60">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span x-text="isSaving ? 'Menyimpan...' : (editingId ? 'Simpan Perubahan' : 'Simpan Aktivitas EOS')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- MODAL 2: VIEW DOKUMEN ACTIVITY EOS (FIXED HEADER & FOOTER) --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <template x-teleport="body">
        <div x-show="isDocModalOpen"
             x-cloak
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-xs"
             @click.self="isDocModalOpen = false">
            <div class="bg-white rounded-2xl border border-[#E2E8F0] shadow-2xl w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden">
                {{-- Fixed Header --}}
                <div class="px-6 py-4 border-b border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between shrink-0">
                    <div class="min-w-0 pr-3">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-[#8F0A0D]">DOKUMEN LAPORAN ACTIVITY EOS</span>
                        <h3 class="text-[15.5px] font-bold text-[#0F172A] truncate" x-text="selectedDocRow ? selectedDocRow.activity : 'Dokumen Aktivitas EOS'"></h3>
                    </div>
                    <button type="button" @click="isDocModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Scrollable Body --}}
                <div class="p-6 overflow-y-auto flex-1 min-h-0 space-y-4 text-xs" x-show="selectedDocRow">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <span class="block text-[10px] font-bold text-[#64748B] uppercase">Tanggal</span>
                            <span class="font-bold text-[#0F172A] mt-0.5 block" x-text="formatDisplayDate(selectedDocRow?.tanggal)"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <span class="block text-[10px] font-bold text-[#64748B] uppercase">Waktu</span>
                            <span class="font-bold text-[#8F0A0D] mt-0.5 block" x-text="(selectedDocRow?.start || '-') + ' - ' + (selectedDocRow?.finish || '-')"></span>
                            <template x-if="calculateOvertime(selectedDocRow?.start, selectedDocRow?.finish).hasOvertime">
                                <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold"
                                      x-text="'Lembur: ' + calculateOvertime(selectedDocRow?.start, selectedDocRow?.finish).rangeLabel + ' (' + calculateOvertime(selectedDocRow?.start, selectedDocRow?.finish).durationLabel + ')'"></span>
                            </template>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <span class="block text-[10px] font-bold text-[#64748B] uppercase">Customer</span>
                            <span class="font-bold text-[#0F172A] mt-0.5 block truncate" x-text="selectedDocRow?.identitas?.customer || '—'"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <span class="block text-[10px] font-bold text-[#64748B] uppercase">Engineer EOS</span>
                            <span class="font-bold text-[#0F172A] mt-0.5 block truncate" x-text="selectedDocRow?.identitas?.engineer_pic || '—'"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <span class="block text-[10px] font-bold text-[#64748B] uppercase">Nama Project</span>
                            <span class="font-bold text-[#0F172A] mt-0.5 block" x-text="selectedDocRow?.identitas?.nama_project || '—'"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <span class="block text-[10px] font-bold text-[#64748B] uppercase">Jenis Aktivitas</span>
                            <span class="font-bold text-[#0F172A] mt-0.5 block" x-text="formatJenisAktivitas(selectedDocRow?.identitas?.jenis_aktivitas)"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <span class="block text-[10px] font-bold text-[#64748B] uppercase">PIC Customer</span>
                            <span class="font-bold text-[#0F172A] mt-0.5 block truncate" x-text="selectedDocRow?.identitas?.pic_customer || '—'"></span>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2">
                        <span class="block text-[10.5px] font-bold text-[#334155] uppercase tracking-wider">Rincian Aktivitas</span>
                        <div class="space-y-1.5">
                            <template x-for="(it, idx) in (selectedDocRow?.rincian || [])" :key="idx">
                                <div class="p-2.5 rounded-lg bg-white border border-[#E2E8F0] flex items-start justify-between gap-3">
                                    <div class="space-y-0.5">
                                        <div class="font-semibold text-[#1E293B] whitespace-pre-line" x-text="(idx + 1) + '. ' + (it.aktivitas || selectedDocRow?.activity)"></div>
                                        <div x-show="it.perangkat" class="text-[11px] text-[#64748B]" x-text="'Perangkat / Area: ' + it.perangkat"></div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0" x-text="it.status || 'Selesai'"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2">
                        <span class="block text-[10.5px] font-bold text-[#334155] uppercase tracking-wider">Dokumentasi &amp; Evidence</span>
                        <template x-if="selectedDocRow?.evidence && selectedDocRow.evidence.length > 0">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <template x-for="(ev, idx) in selectedDocRow.evidence" :key="idx">
                                    <a :href="ev.url" target="_blank" class="p-2 rounded-lg bg-white border border-[#E2E8F0] hover:border-[#8F0A0D] flex items-center gap-2.5 transition">
                                        <template x-if="ev.isImage">
                                            <img :src="ev.url" class="w-12 h-12 rounded object-cover border border-slate-200 shrink-0">
                                        </template>
                                        <template x-if="!ev.isImage">
                                            <div class="w-10 h-10 rounded bg-rose-50 text-[#8F0A0D] flex items-center justify-center font-bold text-[10px] shrink-0">FILE</div>
                                        </template>
                                        <span class="font-semibold text-[#1E293B] truncate" x-text="ev.name"></span>
                                    </a>
                                </template>
                            </div>
                        </template>
                        <template x-if="!selectedDocRow?.evidence || selectedDocRow.evidence.length === 0">
                            <p class="text-slate-400 italic">Tidak ada file evidence terlampir.</p>
                        </template>
                    </div>

                    <template x-if="selectedDocRow?.notes">
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <span class="block text-[10.5px] font-bold text-[#334155] uppercase tracking-wider mb-1">Catatan Tambahan</span>
                            <p class="text-[#1E293B] whitespace-pre-line" x-text="selectedDocRow?.notes"></p>
                        </div>
                    </template>

                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-between gap-4">
                        <div>
                            <span class="block text-[10.5px] font-bold text-[#334155] uppercase tracking-wider">Tanda Tangan Engineer EOS</span>
                            <p class="text-[11px] text-[#64748B] mt-0.5" x-text="selectedDocRow?.identitas?.engineer_pic || 'Engineer On-Site'"></p>
                        </div>
                        <template x-if="selectedDocRow?.signature">
                            <img :src="selectedDocRow?.signature" class="h-16 bg-white border border-[#E2E8F0] rounded-lg px-3 py-1 object-contain">
                        </template>
                        <template x-if="!selectedDocRow?.signature">
                            <span class="text-slate-400 italic">Belum ditandatangani</span>
                        </template>
                    </div>
                </div>

                {{-- Fixed Footer --}}
                <div class="px-6 py-3.5 border-t border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-end gap-2.5 shrink-0">
                    <a x-show="selectedDocRow"
                       :href="selectedDocRow ? `{{ url('/engineer/activity-eos') }}/${selectedDocRow.id}/pdf` : '#'"
                       target="_blank"
                       class="btn-ipnet-gradient px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Unduh PDF
                    </a>
                    <button type="button" @click="isDocModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-bold text-[#334155] bg-white border border-[#CBD5E1] hover:bg-slate-100 transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
    function activityEosPrototype() {
        const todayIso = new Date().toISOString().split('T')[0];
        return {
            searchQuery: '',
            filterDate: '',
            filterEngineer: '',
            filterProject: '',
            filterEngineerOpen: false,
            filterProjectOpen: false,
            filterEngineerSearch: '',
            filterProjectSearch: '',
            filterYear: String(new Date().getFullYear()),
            periodMode: 'all',
            rows: @json($activities ?? []),
            engineerList: @json($eosEngineers ?? []),
            projectList: @json($projects ?? []),
            projectDropdownOpen: false,
            projectSearch: '',
            isInputModalOpen: false,
            isDocModalOpen: false,
            selectedDocRow: null,
            editingId: null,
            isSaving: false,
            hasSignature: false,
            isDrawing: false,
            form: {
                tanggal: todayIso,
                start: '09:00',
                finish: '17:00',
                project_id: null,
                activity: '',
                notes: '',
                identitas: {
                    engineer_pic: @json(auth()->user()?->name ?? ''),
                    customer: '',
                    site_lokasi: '',
                    nama_project: '',
                    pic_customer: '',
                    jenis_aktivitas: {
                        monitoring: false,
                        pm: false,
                        cm: false,
                        incident: false,
                        request: false,
                        visit: false,
                    },
                },
                rincian: [
                    { waktu: '09:00', aktivitas: '', perangkat: '', status: 'Selesai' }
                ],
                evidence: [],
            },

            get availableYears() {
                const yrs = new Set([String(new Date().getFullYear()), String(new Date().getFullYear() - 1), String(new Date().getFullYear() + 1)]);
                (this.rows || []).forEach(r => {
                    if (r.tanggal && String(r.tanggal).length >= 4) {
                        yrs.add(String(r.tanggal).substring(0, 4));
                    }
                });
                return Array.from(yrs).sort().reverse();
            },

            get weekRange() {
                const refIso = this.filterDate || todayIso;
                const d = new Date(refIso + 'T00:00:00');
                const day = d.getDay();
                const diffToMon = (day === 0 ? -6 : 1 - day);
                const mon = new Date(d);
                mon.setDate(d.getDate() + diffToMon);
                const sun = new Date(mon);
                sun.setDate(mon.getDate() + 6);
                const toIso = (dt) => dt.getFullYear() + '-' + String(dt.getMonth() + 1).padStart(2, '0') + '-' + String(dt.getDate()).padStart(2, '0');
                return { start: toIso(mon), end: toIso(sun) };
            },

            get periodSummaryLabel() {
                if (this.periodMode === 'daily') {
                    return 'Tampilan Harian: ' + this.formatDisplayDate(this.filterDate || todayIso);
                }
                if (this.periodMode === 'weekly') {
                    const wr = this.weekRange;
                    return 'Tampilan Mingguan: ' + this.formatDisplayDate(wr.start) + ' s/d ' + this.formatDisplayDate(wr.end);
                }
                if (this.periodMode === 'yearly') {
                    return 'Tampilan Tahunan: Tahun ' + this.filterYear;
                }
                return this.filterDate ? ('Tanggal: ' + this.formatDisplayDate(this.filterDate)) : 'Semua Periode';
            },

            get filteredRows() {
                const q = (this.searchQuery || '').trim().toLowerCase();
                const dt = (this.filterDate || '').trim();
                const eng = (this.filterEngineer || '').trim().toLowerCase();
                const proj = (this.filterProject || '').trim().toLowerCase();
                const yr = (this.filterYear || '').trim();
                const wr = this.weekRange;

                return (this.rows || []).filter(r => {
                    const rDate = String(r.tanggal || '').substring(0, 10);
                    const matchText = !q
                        || String(r.activity || '').toLowerCase().includes(q)
                        || String(r.identitas?.customer || '').toLowerCase().includes(q)
                        || String(r.identitas?.site_lokasi || '').toLowerCase().includes(q)
                        || String(r.identitas?.nama_project || '').toLowerCase().includes(q)
                        || String(r.identitas?.engineer_pic || '').toLowerCase().includes(q)
                        || rDate.includes(q);
                    const matchEng = !eng || String(r.identitas?.engineer_pic || '').toLowerCase() === eng;
                    const matchProj = !proj || String(r.identitas?.nama_project || '').toLowerCase() === proj;

                    let matchPeriod = true;
                    if (this.periodMode === 'daily') {
                        const target = dt || todayIso;
                        matchPeriod = (rDate === target);
                    } else if (this.periodMode === 'weekly') {
                        matchPeriod = (rDate >= wr.start && rDate <= wr.end);
                    } else if (this.periodMode === 'yearly') {
                        matchPeriod = rDate.startsWith(yr);
                    } else if (dt) {
                        matchPeriod = (rDate === dt);
                    }

                    return matchText && matchEng && matchProj && matchPeriod;
                });
            },

            setPeriodMode(mode) {
                this.periodMode = mode;
                if (mode === 'daily' && !this.filterDate) {
                    this.filterDate = todayIso;
                }
            },

            resetFilters() {
                this.searchQuery = '';
                this.filterDate = '';
                this.filterEngineer = '';
                this.filterProject = '';
                this.filterEngineerOpen = false;
                this.filterProjectOpen = false;
                this.filterEngineerSearch = '';
                this.filterProjectSearch = '';
                this.filterYear = String(new Date().getFullYear());
                this.periodMode = 'all';
            },

            get filteredProjects() {
                const q = (this.projectSearch || '').trim().toLowerCase();
                if (!q) return this.projectList || [];
                return (this.projectList || []).filter(p =>
                    String(p.name || '').toLowerCase().includes(q)
                    || String(p.client || '').toLowerCase().includes(q)
                );
            },

            get filteredFilterEngineers() {
                const q = (this.filterEngineerSearch || '').trim().toLowerCase();
                if (!q) return this.engineerList || [];
                return (this.engineerList || []).filter(e =>
                    String(e.name || '').toLowerCase().includes(q)
                );
            },

            get filteredFilterProjects() {
                const q = (this.filterProjectSearch || '').trim().toLowerCase();
                if (!q) return this.projectList || [];
                return (this.projectList || []).filter(p =>
                    String(p.name || '').toLowerCase().includes(q)
                    || String(p.client || '').toLowerCase().includes(q)
                );
            },

            calculateOvertime(startStr, finishStr) {
                const empty = { hasOvertime: false, minutes: 0, rangeLabel: '', durationLabel: '' };
                if (!finishStr || !String(finishStr).includes(':')) return empty;

                const parseMin = (t) => {
                    const parts = String(t).trim().split(':');
                    if (parts.length < 2) return null;
                    const h = parseInt(parts[0], 10);
                    const m = parseInt(parts[1], 10);
                    if (isNaN(h) || isNaN(m)) return null;
                    return h * 60 + m;
                };

                const startMin = parseMin(startStr);
                let finishMin = parseMin(finishStr);
                if (finishMin === null) return empty;

                if (startMin !== null && finishMin < startMin) {
                    finishMin += 1440;
                }

                const cutoffMin = 17 * 60 + 30; // 17:30 WIB
                if (finishMin <= cutoffMin) return empty;

                const otStartMin = (startMin !== null && startMin > cutoffMin) ? startMin : cutoffMin;
                const otMin = finishMin - otStartMin;
                if (otMin <= 0) return empty;

                const fmtMin = (total) => {
                    const norm = ((total % 1440) + 1440) % 1440;
                    return String(Math.floor(norm / 60)).padStart(2, '0') + ':' + String(norm % 60).padStart(2, '0');
                };

                const hrs = Math.floor(otMin / 60);
                const mins = otMin % 60;
                const durParts = [];
                if (hrs > 0) durParts.push(hrs + ' Jam');
                if (mins > 0) durParts.push(mins + ' Menit');

                return {
                    hasOvertime: true,
                    minutes: otMin,
                    rangeLabel: fmtMin(otStartMin) + ' - ' + fmtMin(finishMin) + ' WIB',
                    durationLabel: durParts.join(' ') || '0 Menit',
                };
            },

            formatDisplayDate(iso) {
                if (!iso) return '—';
                const parts = String(iso).split('-');
                if (parts.length === 3) return `${parts[2]}/${parts[1]}/${parts[0]}`;
                return iso;
            },

            formatJenisAktivitas(ja) {
                if (!ja) return '—';
                const labels = [];
                if (ja.monitoring) labels.push('Monitoring');
                if (ja.pm) labels.push('PM');
                if (ja.cm) labels.push('CM');
                if (ja.incident) labels.push('Incident');
                if (ja.request) labels.push('Request');
                if (ja.visit) labels.push('Visit');
                return labels.length > 0 ? labels.join(', ') : '—';
            },

            openInputModal() {
                this.editingId = null;
                this.form = {
                    tanggal: todayIso,
                    start: '09:00',
                    finish: '17:00',
                    project_id: null,
                    activity: '',
                    notes: '',
                    identitas: {
                        engineer_pic: @json(auth()->user()?->name ?? ''),
                        customer: '',
                        site_lokasi: '',
                        nama_project: '',
                        pic_customer: '',
                        jenis_aktivitas: {
                            monitoring: false,
                            pm: false,
                            cm: false,
                            incident: false,
                            request: false,
                            visit: false,
                        },
                    },
                    rincian: [
                        { waktu: '09:00', aktivitas: '', perangkat: '', status: 'Selesai' }
                    ],
                    evidence: [],
                };
                if ((this.projectList || []).length === 1) {
                    this.selectProject(this.projectList[0]);
                }
                this.hasSignature = false;
                this.projectDropdownOpen = false;
                this.projectSearch = '';
                this.isInputModalOpen = true;
                this.$nextTick(() => this.clearSignature());
            },

            openEditModal(row) {
                if (!row) return;
                this.editingId = row.id;
                const ja = row.identitas?.jenis_aktivitas || {};
                this.form = {
                    tanggal: row.tanggal || todayIso,
                    start: row.start || '09:00',
                    finish: row.finish || '17:00',
                    project_id: row.project_id || null,
                    activity: row.activity || '',
                    notes: row.notes || '',
                    identitas: {
                        engineer_pic: row.identitas?.engineer_pic || '',
                        customer: row.identitas?.customer || '',
                        site_lokasi: row.identitas?.site_lokasi || '',
                        nama_project: row.identitas?.nama_project || '',
                        pic_customer: row.identitas?.pic_customer || '',
                        jenis_aktivitas: {
                            monitoring: !!ja.monitoring,
                            pm: !!ja.pm,
                            cm: !!ja.cm,
                            incident: !!ja.incident,
                            request: !!ja.request,
                            visit: !!ja.visit,
                        },
                    },
                    rincian: (row.rincian && row.rincian.length > 0)
                        ? row.rincian.map(r => ({ ...r }))
                        : [{ waktu: row.start || '09:00', aktivitas: '', perangkat: '', status: 'Selesai' }],
                    evidence: (row.evidence || []).map(ev => ({ ...ev })),
                };
                this.projectDropdownOpen = false;
                this.projectSearch = '';
                this.isInputModalOpen = true;
                this.$nextTick(() => {
                    this.clearSignature();
                    if (row.signature && this.$refs.sigCanvas) {
                        const canvas = this.$refs.sigCanvas;
                        const ctx = canvas.getContext('2d');
                        const img = new Image();
                        img.onload = () => {
                            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                            this.hasSignature = true;
                        };
                        img.src = row.signature;
                    }
                });
            },

            async deleteRow(row) {
                if (!row) return;
                if (!confirm('Hapus aktivitas EOS "' + (row.activity || 'ini') + '"?')) return;
                try {
                    const res = await fetch(`{{ url('/engineer/activity-eos') }}/${row.id}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                    });
                    if (res.ok) {
                        this.rows = (this.rows || []).filter(r => r.id !== row.id);
                        if (this.selectedDocRow && this.selectedDocRow.id === row.id) {
                            this.isDocModalOpen = false;
                            this.selectedDocRow = null;
                        }
                    } else {
                        alert('Gagal menghapus data Activity EOS.');
                    }
                } catch (err) {
                    alert('Terjadi gangguan jaringan saat menghapus data.');
                }
            },

            selectProject(proj) {
                if (!proj) return;
                this.form.project_id = proj.id || null;
                this.form.identitas.nama_project = proj.name || '';
                this.form.identitas.customer = proj.client || '';
                this.form.identitas.site_lokasi = proj.location || '';
                this.form.identitas.pic_customer = proj.pic_customer || '';
                this.projectDropdownOpen = false;
                this.projectSearch = '';
            },

            onProjectChange(projectName) {
                if (!projectName) return;
                const found = (this.projectList || []).find(p => p.name === projectName);
                if (found && found.client && !this.form.identitas.customer) {
                    this.form.identitas.customer = found.client;
                }
            },

            addActivityRow() {
                this.form.rincian.push({ waktu: this.form.start || '09:00', aktivitas: '', perangkat: '', status: 'Selesai' });
            },

            removeActivityRow(idx) {
                if (this.form.rincian.length > 1) {
                    this.form.rincian.splice(idx, 1);
                }
            },

            handleEvidenceFiles(event) {
                const files = Array.from(event.target.files || []);
                files.forEach(file => {
                    const url = URL.createObjectURL(file);
                    const isImage = (file.type || '').startsWith('image/');
                    this.form.evidence.push({ name: file.name, url, isImage, keterangan: '', file });
                });
                event.target.value = '';
            },

            removeEvidence(idx) {
                this.form.evidence.splice(idx, 1);
            },

            getCanvasPoint(e) {
                const canvas = this.$refs.sigCanvas;
                const rect = canvas.getBoundingClientRect();
                const clientX = e.touches ? e.touches[0].clientX : e.clientX;
                const clientY = e.touches ? e.touches[0].clientY : e.clientY;
                return {
                    x: (clientX - rect.left) * (canvas.width / rect.width),
                    y: (clientY - rect.top) * (canvas.height / rect.height),
                };
            },

            startSig(e) {
                const canvas = this.$refs.sigCanvas;
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                const pt = this.getCanvasPoint(e);
                ctx.lineWidth = 2.2;
                ctx.lineCap = 'round';
                ctx.strokeStyle = '#0F172A';
                ctx.beginPath();
                ctx.moveTo(pt.x, pt.y);
                this.isDrawing = true;
            },

            drawSig(e) {
                if (!this.isDrawing) return;
                const canvas = this.$refs.sigCanvas;
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                const pt = this.getCanvasPoint(e);
                ctx.lineTo(pt.x, pt.y);
                ctx.stroke();
                this.hasSignature = true;
            },

            endSig() {
                this.isDrawing = false;
            },

            clearSignature() {
                const canvas = this.$refs.sigCanvas;
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                this.hasSignature = false;
            },

            async submitPrototypeActivity() {
                if (this.isSaving) return;
                this.isSaving = true;
                try {
                    let sigDataUrl = '';
                    if (this.hasSignature && this.$refs.sigCanvas) {
                        sigDataUrl = this.$refs.sigCanvas.toDataURL('image/png');
                    } else if (this.editingId) {
                        const existingRow = (this.rows || []).find(r => r.id === this.editingId);
                        sigDataUrl = existingRow?.signature || '';
                    }

                    const fd = new FormData();
                    fd.append('tanggal', this.form.tanggal || '');
                    fd.append('start', this.form.start || '');
                    fd.append('finish', this.form.finish || '');
                    fd.append('activity', this.form.activity || '');
                    if (this.form.project_id) {
                        fd.append('project_id', String(this.form.project_id));
                    }
                    fd.append('notes', this.form.notes || '');
                    fd.append('signature', sigDataUrl);
                    fd.append('identitas', JSON.stringify({
                        ...this.form.identitas,
                        jenis_aktivitas: { ...(this.form.identitas?.jenis_aktivitas || {}) },
                    }));
                    fd.append('rincian', JSON.stringify(this.form.rincian || []));

                    const existingEv = [];
                    (this.form.evidence || []).forEach(ev => {
                        if (ev.file) {
                            fd.append('evidence_files[]', ev.file);
                            fd.append('evidence_notes[]', ev.keterangan || '');
                        } else if (ev.path || ev.url) {
                            existingEv.push({ name: ev.name, path: ev.path || '', url: ev.url || '', isImage: !!ev.isImage, keterangan: ev.keterangan || '' });
                        }
                    });
                    fd.append('existing_evidence', JSON.stringify(existingEv));

                    let endpoint = `{{ route('engineer.activity_eos.store') }}`;
                    if (this.editingId) {
                        endpoint = `{{ url('/engineer/activity-eos') }}/${this.editingId}`;
                        fd.append('_method', 'PUT');
                    }

                    const res = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: fd,
                    });

                    const json = await res.json();
                    if (!res.ok || !json.success) {
                        alert(json.message || 'Gagal menyimpan Activity EOS. Pastikan semua field wajib terisi.');
                        return;
                    }

                    if (this.editingId) {
                        const idx = this.rows.findIndex(r => r.id === this.editingId);
                        if (idx !== -1) {
                            this.rows.splice(idx, 1, json.record);
                        } else {
                            this.rows.unshift(json.record);
                        }
                    } else {
                        this.rows.unshift(json.record);
                    }

                    this.editingId = null;
                    this.isInputModalOpen = false;
                } catch (err) {
                    alert('Terjadi gangguan jaringan saat menyimpan Activity EOS.');
                } finally {
                    this.isSaving = false;
                }
            },

            openDocumentModal(row) {
                this.selectedDocRow = row;
                this.isDocModalOpen = true;
            }
        };
    }
</script>
@endsection
