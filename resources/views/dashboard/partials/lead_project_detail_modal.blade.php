{{-- ================================================================= --}}
{{-- MODAL DETAIL PROYEK READ-ONLY LEAD ENGINEER (PMO & MS + BOQ)     --}}
{{-- Tanpa Expenses / Anggaran, tanpa link masuk ke dapur PM / MS     --}}
{{-- ================================================================= --}}
<template x-teleport="body">
    <div x-show="detailModalOpen"
         x-cloak
         @keydown.escape.window="detailModalOpen = false"
         class="fixed inset-0 z-[99999] bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="detailModalOpen = false"
             class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden">

            {{-- Header Modal --}}
            <div class="px-6 py-4 border-b border-slate-100 bg-[#F8FAFC] flex items-start justify-between gap-3 shrink-0">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider border"
                          :class="detailItem?.is_ms ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-[#8F0A0D] border-red-200'"
                          x-text="detailItem?.category || 'DETAIL PROYEK'"></span>
                    <h3 class="text-base font-bold text-slate-900 mt-1.5 leading-snug" x-text="detailItem?.name || '-'"></h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <span class="font-semibold text-slate-700" x-text="detailItem?.client || '-'"></span>
                        <span> &bull; </span>
                        <span x-text="detailItem?.location || 'On-Site Klien'"></span>
                    </p>
                </div>
                <button type="button" @click="detailModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-200 transition cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Body Modal --}}
            <div class="px-6 py-4 overflow-y-auto flex-1 min-h-0">
                {{-- Loading indicator --}}
                <div x-show="detailLoading" class="py-6 flex items-center justify-center gap-2.5 text-xs font-semibold text-slate-500">
                    <svg class="w-4 h-4 animate-spin text-[#8F0A0D]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Menarik data sinkronisasi proyek &amp; BOQ...</span>
                </div>

                <div x-show="!detailLoading" class="space-y-4">
                    {{-- 3 Pilar Utama (Durasi, Resources, Progress & Status — Tanpa Expenses) --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        {{-- 1. Durasi Project --}}
                        <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-1">
                            <div class="text-[10.5px] font-semibold text-slate-500 uppercase tracking-wider">Durasi Project</div>
                            <div class="text-base font-bold text-slate-800" x-text="detailItem?.duration_label || '-'"></div>
                            <div class="text-[11px] text-slate-500" x-text="detailItem?.date_range_label || '-'"></div>
                            <div class="text-[11px] font-semibold text-emerald-700" x-text="detailItem?.days_rem_label || '-'"></div>
                        </div>

                        {{-- 2. Resources --}}
                        <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-1.5">
                            <div class="text-[10.5px] font-semibold text-slate-500 uppercase tracking-wider">Resources</div>
                            <div class="text-xs font-semibold text-slate-800">
                                <span x-text="(detailItem?.pm_role_label || 'PIC / PM') + ':'"></span>
                                <span class="text-[#8F0A0D]" x-text="detailItem?.pm_name || '-'"></span>
                            </div>
                            <div class="flex flex-wrap gap-1 pt-0.5">
                                <template x-if="!detailItem?.sdm_names || detailItem.sdm_names.length === 0">
                                    <span class="text-[11px] text-amber-700 font-medium">Belum ada personil ditugaskan</span>
                                </template>
                                <template x-for="(nm, idx) in (detailItem?.sdm_names || [])" :key="idx">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200" x-text="nm"></span>
                                </template>
                            </div>
                        </div>

                        {{-- 3. Progress & Status --}}
                        <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-1.5">
                            <div class="text-[10.5px] font-semibold text-slate-500 uppercase tracking-wider">Progress &amp; Status</div>
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <span class="text-base font-bold text-[#8F0A0D]" x-text="(detailItem?.progress_pct ?? 0) + '%'"></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap" x-text="detailItem?.health_status || '-'"></span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200">
                                <div class="h-2 rounded-full bg-[#8F0A0D]" :style="'width:' + Math.min(100, detailItem?.progress_pct ?? 0) + '%'"></div>
                            </div>
                            <div class="text-[11px] text-slate-500" x-text="detailItem?.progress_sub || '-'"></div>
                        </div>
                    </div>

                    {{-- Daftar Bill of Quantities (BOQ) - Read-Only --}}
                    <div class="pt-3 border-t border-slate-100 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Bill of Quantities (BOQ)</h4>
                                <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-700 border border-slate-200"
                                      x-text="(detailItem?.boq_total_items || 0) + ' Item • Total Qty ' + (detailItem?.boq_total_qty || 0)"></span>
                            </div>
                            <template x-if="detailItem?.boq_locations && detailItem.boq_locations.length > 0">
                                <span class="text-[11px] text-slate-500" x-text="detailItem.boq_locations.length + ' Lokasi Implementasi'"></span>
                            </template>
                        </div>

                        <template x-if="detailItem?.boq_locations && detailItem.boq_locations.length > 0">
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="(loc, lidx) in detailItem.boq_locations" :key="lidx">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] bg-slate-50 text-slate-700 border border-slate-200"
                                          :title="loc.address || ''">
                                        <span class="font-bold" x-text="loc.location_name"></span>
                                        <template x-if="loc.address && loc.address !== '-'">
                                            <span class="text-slate-400" x-text="'— ' + loc.address"></span>
                                        </template>
                                    </span>
                                </template>
                            </div>
                        </template>

                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <div class="max-h-56 overflow-y-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead class="bg-slate-50 sticky top-0 border-b border-slate-200 text-[10.5px] uppercase text-slate-500">
                                        <tr>
                                            <th class="py-2 px-3 w-10 text-center">No</th>
                                            <th class="py-2 px-3 w-24">Brand</th>
                                            <th class="py-2 px-3 w-36">Item</th>
                                            <th class="py-2 px-3">Description</th>
                                            <th class="py-2 px-3 w-16 text-center">Qty</th>
                                            <th class="py-2 px-3 w-16 text-center">Unit</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        <template x-if="!detailItem?.boq_items || detailItem.boq_items.length === 0">
                                            <tr>
                                                <td colspan="6" class="py-4 px-3 text-center text-xs text-slate-400">
                                                    Belum ada item Bill of Quantities (BOQ) pada proyek ini.
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-for="(boq, bidx) in (detailItem?.boq_items || [])" :key="bidx">
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="py-2 px-3 text-center font-bold text-slate-600" x-text="boq.item_no || (bidx + 1)"></td>
                                                <td class="py-2 px-3 font-semibold text-slate-800" x-text="boq.brand || '-'"></td>
                                                <td class="py-2 px-3 font-bold text-slate-900" x-text="boq.item || '-'"></td>
                                                <td class="py-2 px-3 text-slate-600 text-[11.5px]" x-text="boq.description || '-'"></td>
                                                <td class="py-2 px-3 text-center font-bold text-slate-900" x-text="boq.formatted_qty || boq.qty || 0"></td>
                                                <td class="py-2 px-3 text-center text-slate-600" x-text="boq.unit || 'pcs'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Hasil Export Laporan Proyek (PDF) - Read-Only (Tanpa Expenses) --}}
                    <div class="pt-3 border-t border-slate-100 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Hasil Export Laporan Proyek (PDF)</h4>
                            <span class="text-[10.5px] font-mono text-slate-500" x-text="detailItem?.last_doc_number || '-'"></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <template x-for="(exp, eidx) in (detailItem?.exports || [])" :key="eidx">
                                <a :href="exp.url"
                                   target="_blank"
                                   class="flex items-center justify-between gap-2.5 p-3 rounded-xl border border-slate-200 hover:border-[#8F0A0D] hover:bg-red-50/40 transition text-left">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-bold text-slate-800 truncate" x-text="exp.label"></div>
                                        <div class="text-[10.5px] text-slate-500 truncate mt-0.5" x-text="exp.desc"></div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-md text-[10px] font-bold bg-[#8F0A0D] text-white shrink-0 whitespace-nowrap" x-text="exp.badge"></span>
                                </a>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Modal (Tetap di Bawah, Konsisten) --}}
            <div class="px-6 py-3.5 border-t border-slate-100 bg-[#F8FAFC] flex items-center justify-end shrink-0">
                <button type="button"
                        @click="detailModalOpen = false"
                        class="px-4 py-2 text-xs font-bold rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</template>
