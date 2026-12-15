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
                                MANAGED SERVICE &bull; PROTOTYPE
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
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-[11.5px] font-bold">
                            <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Mode Prototipe (Belum Terhubung Data)
                        </span>
                    </div>
                </div>
            </div>

            {{-- Filter & Pencarian Bar (Siap Pakai) --}}
            <div class="ipnet-card p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="relative flex-1 max-w-md">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               x-model="searchQuery"
                               placeholder="Cari aktivitas EOS atau tanggal..."
                               class="w-full pl-10 pr-4 py-2 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-xs text-[#1E293B] outline-none focus:bg-white focus:border-[#8F0A0D] transition">
                    </div>

                    <div class="flex items-center gap-2.5">
                        <input type="date"
                               x-model="filterDate"
                               class="px-3 py-2 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-xs font-semibold text-[#1E293B] outline-none focus:bg-white focus:border-[#8F0A0D] transition">
                        <button type="button"
                                @click="searchQuery = ''; filterDate = ''"
                                x-show="searchQuery || filterDate"
                                class="px-3 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 transition cursor-pointer">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            {{-- Tabel Utama Activity EOS --}}
            <div class="ipnet-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-[#1E293B]">Log Aktivitas EOS</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-200/80 text-slate-700"
                              x-text="filteredRows.length + ' Data'"></span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[#F8FAFC] text-[10.5px] font-bold tracking-wider text-[#64748B] uppercase border-b border-[#E2E8F0]">
                                <th class="py-3.5 px-4 w-14 text-center whitespace-nowrap">No</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Tanggal</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Start</th>
                                <th class="py-3.5 px-4 whitespace-nowrap">Finish</th>
                                <th class="py-3.5 px-4 min-w-[280px]">Activity</th>
                                <th class="py-3.5 px-4 text-center whitespace-nowrap w-40">Dokumen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9] bg-white">
                            <template x-if="filteredRows.length === 0">
                                <tr>
                                    <td colspan="6" class="py-14 px-6 text-center">
                                        <div class="max-w-sm mx-auto space-y-2.5">
                                            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto border border-slate-200">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                                </svg>
                                            </div>
                                            <p class="text-sm font-bold text-[#1E293B]">Belum ada data Activity EOS</p>
                                            <p class="text-xs text-[#64748B] leading-relaxed">
                                                Halaman ini masih dalam tahap prototipe UI dan belum dihubungkan ke sumber data. Kolom <strong>No</strong>, <strong>Tanggal</strong>, <strong>Start</strong>, <strong>Finish</strong>, <strong>Activity</strong>, serta tombol <strong>View Dokumen</strong> sudah siap digunakan.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <template x-for="(row, idx) in filteredRows" :key="idx">
                                <tr class="hover:bg-[#F8FAFC]/80 transition">
                                    <td class="py-3.5 px-4 text-center font-bold text-[#64748B]" x-text="idx + 1"></td>
                                    <td class="py-3.5 px-4 whitespace-nowrap font-semibold text-[#1E293B]" x-text="row.tanggal || '—'"></td>
                                    <td class="py-3.5 px-4 whitespace-nowrap font-mono font-bold text-emerald-700" x-text="row.start || '—'"></td>
                                    <td class="py-3.5 px-4 whitespace-nowrap font-mono font-bold text-slate-700" x-text="row.finish || '—'"></td>
                                    <td class="py-3.5 px-4 text-[#1E293B] font-medium leading-relaxed" x-text="row.activity || '—'"></td>
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <button type="button"
                                                @click="openDocumentModal(row)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-[11.5px] font-bold bg-rose-50 text-[#8F0A0D] hover:bg-rose-100 border border-rose-200 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            View Dokumen
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    {{-- Modal Prototype View Dokumen (Fixed Header & Footer, Scrollable Body) --}}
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
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-[#8F0A0D]">PRATINJAU DOKUMEN ACTIVITY EOS</span>
                        <h3 class="text-[15.5px] font-bold text-[#1E293B] truncate" x-text="selectedDocRow ? (selectedDocRow.document_name || 'Dokumen Aktivitas EOS') : 'Dokumen Aktivitas EOS'"></h3>
                    </div>
                    <button type="button" @click="isDocModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Scrollable Body --}}
                <div class="p-6 overflow-y-auto flex-1 min-h-0 space-y-4">
                    <template x-if="selectedDocRow && selectedDocRow.document_url">
                        <div class="rounded-xl border border-[#E2E8F0] overflow-hidden bg-slate-50">
                            <iframe :src="selectedDocRow.document_url" class="w-full h-[420px] border-0"></iframe>
                        </div>
                    </template>
                    <template x-if="!selectedDocRow || !selectedDocRow.document_url">
                        <div class="py-12 px-6 text-center rounded-xl border border-dashed border-slate-300 bg-slate-50">
                            <p class="text-sm font-bold text-slate-700">Dokumen Belum Tersedia</p>
                            <p class="text-xs text-slate-500 mt-1">Pratinjau dokumen akan tampil di sini setelah data Activity EOS dihubungkan.</p>
                        </div>
                    </template>
                </div>

                {{-- Fixed Footer --}}
                <div class="px-6 py-3.5 border-t border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-end gap-2 shrink-0">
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
        return {
            searchQuery: '',
            filterDate: '',
            rows: @json($activities ?? []),
            isDocModalOpen: false,
            selectedDocRow: null,

            get filteredRows() {
                const q = (this.searchQuery || '').trim().toLowerCase();
                const dt = (this.filterDate || '').trim();
                return (this.rows || []).filter(r => {
                    const matchText = !q
                        || String(r.activity || '').toLowerCase().includes(q)
                        || String(r.tanggal || '').toLowerCase().includes(q);
                    const matchDate = !dt || String(r.tanggal || '').startsWith(dt);
                    return matchText && matchDate;
                });
            },

            openDocumentModal(row) {
                this.selectedDocRow = row;
                this.isDocModalOpen = true;
            }
        };
    }
</script>
@endsection
