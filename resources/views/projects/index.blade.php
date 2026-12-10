@extends('layouts.app')

@section('title', 'Daftar Proyek - PT IP Network Solusindo')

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
        animation: fadeUpStagger 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    .anim-delay-1 { animation-delay: 0.06s !important; }
    .anim-delay-2 { animation-delay: 0.12s !important; }
    .anim-delay-3 { animation-delay: 0.18s !important; }
</style>
@endpush

@section('content')
<div class="flex h-screen overflow-hidden bg-[#F8FAFC] font-sans" x-data="projectsManager()">
    @include('components.sidebar')
    
    <div class="flex-1 min-w-0 overflow-y-auto">
        @include('components.topbar', ['title' => 'Daftar Proyek'])
        
        <div class="p-4 sm:p-6 lg:p-7 space-y-5 max-w-[1600px] mx-auto">
            
            <!-- ========================================================== -->
            <!-- SECTION HEADER & FILTER CONTROLS                           -->
            <!-- ========================================================== -->
            <div class="ipnet-card p-5 sm:p-6 anim-fade-up anim-delay-1">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 mb-4 border-b border-[#E2E8F0]">
                    <div>
                        <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                            <span class="ipnet-badge-dot"></span> MANAJEMEN PORTOFOLIO
                        </p>
                        <h2 class="text-[20px] font-bold text-[#1E293B] tracking-tight">Daftar Proyek & Integrasi Lapangan</h2>
                        <p class="text-[13px] text-[#64748B] mt-0.5">Kelola pelaksanaan proyek klien, jadwal visit berkala, dan monitoring progres instalasi</p>
                    </div>

                    @if($canCreate ?? false)
                    <div class="shrink-0">
                        <button @click="openModal()" class="btn-ipnet-gradient px-4 py-2.5 rounded-xl font-bold text-[13px] flex items-center gap-2 cursor-pointer shadow-md">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span>Tambah Proyek Baru</span>
                        </button>
                    </div>
                    @endif
                </div>

                <!-- Filter Controls -->
                <div class="flex flex-col sm:flex-row flex-wrap items-center gap-3">
                    <div class="relative flex-1 min-w-[240px] w-full sm:w-auto">
                        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-[#94A3B8]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" 
                               x-model="search"
                               @input="currentPage = 1"
                               placeholder="Cari nama project, client, sales, atau lokasi..." 
                               class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-[#CBD5E1] text-[12.5px] font-semibold text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition-all shadow-xs placeholder-[#94A3B8]">
                    </div>
                    
                    <select x-model="statusFilter" @change="currentPage = 1" 
                            class="w-full sm:w-44 px-3 py-2 rounded-xl border border-[#CBD5E1] text-[12.5px] font-semibold text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition-all shadow-xs cursor-pointer">
                        <option value="Semua">Semua Status</option>
                        <option value="Draft">Draft (Menunggu Approval)</option>
                        <option value="Planning">Planning</option>
                        <option value="On Progress">On Progress</option>
                        <option value="Completed">Completed</option>
                    </select>

                    <select x-model="typeFilter" @change="currentPage = 1" 
                            class="w-full sm:w-52 px-3 py-2 rounded-xl border border-[#CBD5E1] text-[12.5px] font-semibold text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition-all shadow-xs cursor-pointer">
                        <option value="Semua">Semua Tipe Proyek</option>
                        <option value="Implementasi">Implementasi</option>
                        <option value="Managed Service">Managed Service</option>
                    </select>

                    {{-- Reset Button --}}
                    <button type="button"
                            x-show="search || statusFilter !== 'Semua' || typeFilter !== 'Semua'"
                            @click="search = ''; statusFilter = 'Semua'; typeFilter = 'Semua'; currentPage = 1;"
                            class="px-3 py-2 text-[12px] font-bold text-[#64748B] hover:text-[#8F0A0D] bg-[#F8FAFC] hover:bg-[#FEF2F2] border border-[#E2E8F0] hover:border-[#FCA5A5] rounded-xl transition cursor-pointer">
                        Reset Filter
                    </button>
                </div>
            </div>

            <!-- ========================================================== -->
            <!-- 3. PROJECTS TABLE CARD                                     -->
            <!-- ========================================================== -->
            <div class="ipnet-card overflow-hidden anim-fade-up anim-delay-3">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] border-collapse text-[13px] text-left">
                        <thead>
                            <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0]">
                                <th class="py-3 px-4 text-[11px] font-semibold text-[#64748B] uppercase tracking-wider">Nama Project & Tipe</th>
                                <th class="py-3 px-4 text-[11px] font-semibold text-[#64748B] uppercase tracking-wider">Client & Sales</th>
                                <th class="py-3 px-4 text-[11px] font-semibold text-[#64748B] uppercase tracking-wider">Lokasi</th>
                                <th class="py-3 px-4 text-[11px] font-semibold text-[#64748B] uppercase tracking-wider">Durasi & Deadline</th>
                                <th class="py-3 px-4 text-[11px] font-semibold text-[#64748B] uppercase tracking-wider">Progress</th>
                                <th class="py-3 px-4 text-[11px] font-semibold text-[#64748B] uppercase tracking-wider">Status</th>
                                <th class="py-3 px-4 text-[11px] font-semibold text-[#64748B] uppercase tracking-wider text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9]">
                            <template x-for="project in paginatedProjects" :key="project.id">
                                <tr class="hover:bg-[#F8FAFC]/80 transition-colors duration-150">
                                    {{-- Nama Project & Tipe --}}
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            @if($isLead ?? false)
                                                <button type="button" @click="openDetailModal(project)" class="text-left font-medium text-[#1E293B] hover:text-[#8F0A0D] hover:underline text-[13px] leading-snug transition-colors cursor-pointer" x-text="project.name"></button>
                                            @else
                                                <a :href="'/projects/' + project.id" class="font-medium text-[#1E293B] hover:text-[#8F0A0D] hover:underline text-[13px] leading-snug transition-colors" x-text="project.name"></a>
                                            @endif
                                            <template x-if="project.sla_tier">
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-extrabold border"
                                                      :class="{
                                                          'bg-purple-50 text-purple-700 border-purple-200': project.sla_tier === 'Platinum',
                                                          'bg-amber-50 text-amber-700 border-amber-200': project.sla_tier === 'Gold',
                                                          'bg-slate-100 text-slate-700 border-slate-300': project.sla_tier === 'Silver',
                                                          'bg-orange-50 text-orange-700 border-orange-200': project.sla_tier === 'Bronze'
                                                      }">
                                                    <span x-text="project.sla_tier === 'Platinum' ? '💎' : (project.sla_tier === 'Gold' ? '🥇' : (project.sla_tier === 'Silver' ? '🥈' : '🥉'))"></span>
                                                    <span x-text="project.sla_tier"></span>
                                                </span>
                                            </template>
                                        </div>
                                        <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                            <span class="inline-block text-[10.5px] font-bold px-2 py-0.5 rounded border"
                                                  :class="isManagedServiceProject(project) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-[#8F0A0D] border-red-200'"
                                                  x-text="getProjectCategory(project)"></span>
                                            <template x-if="project.visit_schedule && project.visit_schedule !== 'None' && project.visit_schedule !== '-'">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-medium bg-[#EEF2FF] text-[#4F46E5] border border-[#E0E7FF]" title="Proyek dengan jadwal visit berkala">
                                                    <svg class="w-3 h-3 text-[#4F46E5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                    <span x-text="'Visit: ' + project.visit_schedule"></span>
                                                </span>
                                            </template>
                                        </div>
                                    </td>

                                    {{-- Client & Sales --}}
                                    <td class="py-3 px-4">
                                        <div class="font-medium text-[#334155] text-[13px]" x-text="project.client"></div>
                                        <div class="text-[11.5px] text-[#64748B] flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[#94A3B8]">Sales:</span>
                                            <span class="text-[#475569]" x-text="project.sales_name || '-'"></span>
                                        </div>
                                        <div class="text-[11px] flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[#94A3B8]" x-text="isManagedServiceProject(project) ? 'PIC MS:' : 'PM:'"></span>
                                            <span class="font-medium"
                                                  :class="isManagedServiceProject(project) ? 'text-emerald-700' : 'text-[#475569]'"
                                                  x-text="isManagedServiceProject(project) ? (project.ms_accepted_by?.name || 'Tim Managed Service') : (project.pm?.name || 'Tim PMO')"></span>
                                        </div>
                                    </td>

                                    {{-- Lokasi --}}
                                    <td class="py-3 px-4 text-[#475569] text-[12.5px]" x-text="project.location"></td>

                                    {{-- Durasi & Deadline --}}
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-mono text-[12px] text-[#334155]" x-text="formatDeadline(project.deadline)"></div>
                                        <div class="text-[11px] text-[#64748B] mt-0.5 flex items-center gap-1">
                                            <span>Durasi:</span>
                                            <span class="font-medium text-[#8F0A0D]" x-text="getDurationText(project)"></span>
                                        </div>
                                    </td>

                                    {{-- Progress --}}
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="w-28">
                                            <div class="w-full bg-[#F1F5F9] border border-[#E2E8F0] rounded-full h-2 overflow-hidden mb-1">
                                                <div class="h-full rounded-full transition-all duration-300"
                                                     style="background: linear-gradient(90deg, #8F0A0D, #D62E3C);"
                                                     :style="{ width: getProjectProgress(project) + '%' }"></div>
                                            </div>
                                            <div class="flex items-center justify-between text-[10.5px]">
                                                <span class="font-medium text-[#1E293B]" x-text="getProjectProgress(project) + '%'"></span>
                                                <span class="text-[#94A3B8]" x-text="project.status === 'Completed' ? 'Selesai' : 'Progres'"></span>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Status --}}
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span x-html="getStatusBadge(project.status)"></span>
                                    </td>

                                    {{-- Aksi --}}
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="flex justify-end items-center gap-1">
                                            @if($isLead ?? false)
                                            {{-- Delegasikan Tim Teknis Lapangan (Lead) --}}
                                            <button type="button" 
                                                    @click="openAssignModal(project)" 
                                                    :title="isManagedServiceProject(project) ? 'Kelola Tim & PM/CM (Managed Service)' : (hasAssignedEngineers(project) ? 'Kelola Tim Lapangan (Sudah Ditugaskan)' : 'Delegasikan Tim Lapangan (Belum Ditugaskan)')"
                                                    :class="hasAssignedEngineers(project) ? 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100 hover:text-emerald-800' : 'text-slate-400 bg-slate-50 hover:bg-slate-100 hover:text-slate-600'"
                                                    class="p-1.5 rounded-lg transition cursor-pointer flex items-center justify-center">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                                </svg>
                                            </button>
                                            <button type="button"
                                                    @click="openDetailModal(project)"
                                                    title="Lihat Detail Proyek, BOQ &amp; Export PDF"
                                                    class="p-1.5 rounded-lg text-slate-500 bg-slate-50 hover:bg-slate-100 hover:text-[#8F0A0D] transition cursor-pointer flex items-center justify-center">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                                </svg>
                                            </button>
                                            @endif
                                            
                                            @if($canCreate ?? false)
                                            {{-- Edit --}}
                                            <button @click="editProject(project)" title="Edit Project" class="p-1.5 rounded-lg text-[#64748B] hover:text-[#1E293B] hover:bg-[#F1F5F9] transition cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>
                                            @endif
                                            
                                            @if($canDelete ?? false)
                                            {{-- Delete --}}
                                            <button @click="confirmDelete(project)" title="Hapus Project" class="p-1.5 rounded-lg text-[#8F0A0D] hover:bg-[#FEF2F2] transition cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-4v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                
                {{-- Empty State --}}
                <div x-show="filteredProjects.length === 0" class="text-center py-12 text-[#64748B]">
                    <div class="w-12 h-12 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-center mx-auto mb-3 text-[#94A3B8]">
                        <svg class="w-6 h-6 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                        </svg>
                    </div>
                    <h4 class="text-[14px] font-bold text-[#1E293B]">Tidak Ada Data Project</h4>
                    <p class="text-[12.5px] text-[#64748B] mt-1">Tidak ada project yang sesuai dengan kata kunci pencarian atau filter.</p>
                </div>

                {{-- Pagination Footer --}}
                <div class="p-3.5 sm:px-5 sm:py-3.5 border-t border-[#E2E8F0] bg-white flex flex-col sm:flex-row items-center justify-between gap-3 text-[12px] text-[#64748B]">
                    <div class="flex items-center gap-2 flex-wrap justify-center sm:justify-start">
                        <span>Tampilkan:</span>
                        <select x-model="perPage" @change="currentPage = 1" class="px-2 py-1 bg-white border border-[#CBD5E1] rounded-lg text-[12px] font-bold text-[#1E293B] outline-none hover:border-[#94A3B8] transition cursor-pointer">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="30">30</option>
                            <option value="all">Semua</option>
                        </select>
                        <span class="text-[#CBD5E1]">&bull;</span>
                        <div>
                            Menampilkan 
                            <strong class="text-[#1E293B]" x-text="filteredProjects.length > 0 ? (perPage === 'all' ? 1 : (currentPage - 1) * (parseInt(perPage) || 10) + 1) : 0"></strong> &ndash; 
                            <strong class="text-[#1E293B]" x-text="perPage === 'all' ? filteredProjects.length : Math.min(currentPage * (parseInt(perPage) || 10), filteredProjects.length)"></strong> 
                            dari <strong class="text-[#1E293B]" x-text="filteredProjects.length"></strong> project
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-1.5" x-show="totalPages > 1 && perPage !== 'all'">
                        <button @click="prevPage()" :disabled="currentPage === 1" title="Sebelumnya" class="w-8 h-8 rounded-lg border border-[#CBD5E1] hover:bg-[#F8FAFC] text-[#334155] disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                        <template x-for="p in totalPages" :key="p">
                            <button @click="goToPage(p)" 
                                    :class="currentPage === p ? 'btn-ipnet-gradient shadow-xs' : 'bg-white text-[#1E293B] border border-[#CBD5E1] hover:bg-[#F8FAFC]'"
                                    class="w-8 h-8 rounded-lg text-xs font-bold flex items-center justify-center transition cursor-pointer"
                                    x-text="p">
                            </button>
                        </template>
                        <button @click="nextPage()" :disabled="currentPage === totalPages" title="Berikutnya" class="w-8 h-8 rounded-lg border border-[#CBD5E1] hover:bg-[#F8FAFC] text-[#334155] disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CREATE / EDIT MODAL                                          -->
            <!-- ============================================================ -->
            <template x-teleport="body">
                <div x-show="modalOpen"
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="fixed inset-0 bg-[#0F172A]/65 z-50 flex items-center justify-center p-4 sm:p-6 backdrop-blur-sm"
                     @click.self="modalOpen = false">
                    <div class="bg-white rounded-2xl w-[700px] max-w-full max-h-[90vh] flex flex-col overflow-hidden shadow-[0_24px_64px_rgba(15,23,42,0.28)] border border-[#E2E8F0]">

                        {{-- ── Modal Header ── --}}
                        <div class="flex items-center justify-between px-6 py-4 border-b border-[#E2E8F0] flex-shrink-0" style="background: linear-gradient(135deg, #F8FAFC 0%, #FEF2F2 100%);">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0" style="background: linear-gradient(135deg, #8F0A0D, #D62E3C);">
                                    <svg style="width:18px;height:18px;" fill="none" stroke="white" viewBox="0 0 24 24" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-[15px] font-bold text-[#1E293B] leading-tight" x-text="modalTitle"></h3>
                                    <p class="text-[11.5px] text-[#64748B] mt-0.5">Lengkapi semua informasi proyek dengan benar</p>
                                </div>
                            </div>
                            <button @click="modalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-[#64748B] hover:text-[#1E293B] hover:bg-[#E2E8F0] transition-colors cursor-pointer">
                                <svg style="width:18px;height:18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        {{-- ── Modal Body ── --}}
                        <div class="overflow-y-auto flex-1 bg-[#F8FAFC]">
                            <form id="projectForm" @submit.prevent="saveProject()">

                                {{-- ════ SECTION 1: Informasi Proyek ════ --}}
                                <div class="px-6 pt-5 pb-4">
                                    <div class="flex items-center gap-2.5 mb-4">
                                        <div class="w-1 h-4 rounded-full bg-[#8F0A0D]"></div>
                                        <span class="text-[11.5px] font-extrabold text-[#8F0A0D] uppercase tracking-widest">Informasi Proyek</span>
                                    </div>

                                    <div class="bg-white rounded-xl border border-[#E2E8F0] p-4 space-y-4 shadow-sm">
                                        {{-- Project Name --}}
                                        <div>
                                            <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">
                                                Nama Project <span class="text-[#8F0A0D]">*</span>
                                            </label>
                                            <input type="text" x-model="form.name" required
                                                   class="w-full py-2.5 px-3.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B] placeholder-[#94A3B8]"
                                                   placeholder="Contoh: Implementasi Jaringan VLAN PT Telkom Regional 3">
                                        </div>

                                        {{-- Project Detail / Deskripsi --}}
                                        <div>
                                            <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">
                                                Detail Proyek <span class="text-[#94A3B8] font-normal normal-case">(opsional)</span>
                                            </label>
                                            <textarea x-model="form.description" rows="3"
                                                      class="w-full py-2.5 px-3.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B] resize-none placeholder-[#94A3B8]"
                                                      placeholder="Deskripsi teknis, ruang lingkup pekerjaan, SLA, atau catatan penting lainnya..."></textarea>
                                        </div>

                                        {{-- Client Name --}}
                                        <div>
                                            <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">
                                                Nama Client <span class="text-[#8F0A0D]">*</span>
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none">
                                                    <svg class="w-4 h-4 text-[#94A3B8]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                                    </svg>
                                                </div>
                                                <input type="text" x-model="form.client" required
                                                       class="w-full pl-10 pr-3.5 py-2.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B] placeholder-[#94A3B8]"
                                                       placeholder="Contoh: PT Bank Central Asia Tbk">
                                            </div>
                                        </div>

                                        {{-- 2-Col: Tipe Proyek + Sales PIC --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                            <div>
                                                <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">
                                                    Tipe Proyek <span class="text-[#8F0A0D]">*</span>
                                                </label>
                                                <select x-model="form.project_type"
                                                        class="w-full py-2.5 px-3.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B] cursor-pointer">
                                                    <option value="Implementasi">Implementasi (PMO / Deployment)</option>
                                                    <option value="Managed Service">Managed Service (Pemeliharaan / SLA)</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">
                                                    Nama Sales / PIC <span class="text-[#8F0A0D]">*</span>
                                                </label>
                                                <div class="relative">
                                                    <div class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none">
                                                        <svg class="w-4 h-4 text-[#94A3B8]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                                        </svg>
                                                    </div>
                                                    <input type="text" x-model="form.sales_name" required
                                                           class="w-full pl-10 pr-3.5 py-2.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B] placeholder-[#94A3B8]"
                                                           placeholder="Contoh: Donny / Erie / Hendry">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- ════ SECTION 2: Detail & Jadwal Proyek ════ --}}
                                <div class="px-6 pb-4">
                                    <div class="flex items-center gap-2.5 mb-4">
                                        <div class="w-1 h-4 rounded-full bg-[#4F46E5]"></div>
                                        <span class="text-[11.5px] font-extrabold text-[#4F46E5] uppercase tracking-widest">Detail &amp; Jadwal Proyek</span>
                                    </div>

                                    <div class="bg-white rounded-xl border border-[#E2E8F0] p-4 space-y-4 shadow-sm">

                                        {{-- Lokasi --}}
                                        <div>
                                            <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">
                                                Lokasi Proyek <span class="text-[#8F0A0D]">*</span>
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none">
                                                    <svg class="w-4 h-4 text-[#94A3B8]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    </svg>
                                                </div>
                                                <input type="text" x-model="form.location" required
                                                       class="w-full pl-10 pr-3.5 py-2.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B] placeholder-[#94A3B8]"
                                                       placeholder="Gedung / Data Center / Alamat lengkap proyek">
                                            </div>
                                        </div>

                                        {{-- 2-Col: Tanggal Mulai + Deadline --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                            <div>
                                                <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">
                                                    Tanggal Mulai <span class="text-[#8F0A0D]">*</span>
                                                </label>
                                                <div class="relative">
                                                    <div class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none">
                                                        <svg class="w-4 h-4 text-[#94A3B8]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                        </svg>
                                                    </div>
                                                    <input type="date" x-model="form.start_date" required
                                                           class="w-full pl-10 pr-3 py-2.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B]">
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">
                                                    Deadline / Akhir Kontrak <span class="text-[#8F0A0D]">*</span>
                                                </label>
                                                <div class="relative">
                                                    <div class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none">
                                                        <svg class="w-4 h-4 text-[#94A3B8]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        </svg>
                                                    </div>
                                                    <input type="date" x-model="form.deadline" required
                                                           class="w-full pl-10 pr-3 py-2.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B]">
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Estimasi Durasi --}}
                                        <template x-if="form.start_date && form.deadline">
                                            <div class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-[#FEF2F2] border border-[#FECACA]">
                                                <svg class="w-4 h-4 text-[#8F0A0D] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                <span class="text-[12px] text-[#64748B]">Estimasi Durasi Proyek:</span>
                                                <span class="text-[12.5px] font-extrabold text-[#8F0A0D] ml-auto" x-text="calculateFormDuration()"></span>
                                            </div>
                                        </template>

                                        {{-- 2-Col: SLA Tier + Visit Schedule --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                            <div>
                                                <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">Tier SLA / Paket</label>
                                                <select x-model="form.sla_tier"
                                                        @change="if(form.sla_tier === 'Platinum') { form.visit_schedule = 'Bulanan (Monthly)'; } else if(form.sla_tier === 'Gold') { form.visit_schedule = 'Triwulanan (Quarterly)'; } else if(form.sla_tier === 'Silver') { form.visit_schedule = 'Semesteran (Semi-Annual)'; } else if(form.sla_tier === 'Bronze') { form.visit_schedule = 'On-Call (Incidental)'; }"
                                                        class="w-full py-2.5 px-3.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B] cursor-pointer">
                                                    <option value="">— Tanpa Tier SLA —</option>
                                                    <option value="Platinum">&#128142; Platinum (12x/Thn)</option>
                                                    <option value="Gold">&#129351; Gold (4x/Thn)</option>
                                                    <option value="Silver">&#129352; Silver (2x/Thn)</option>
                                                    <option value="Bronze">&#129353; Bronze (1x/Thn)</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">Jadwal Visit Berkala</label>
                                                <select x-model="form.visit_schedule"
                                                        class="w-full py-2.5 px-3.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B] cursor-pointer">
                                                    <option value="None">Tidak Ada Visit Rutin</option>
                                                    <option value="Mingguan (Weekly)">Mingguan (Weekly Visit)</option>
                                                    <option value="Bulanan (Monthly)">Bulanan (Monthly SLA)</option>
                                                    <option value="Triwulanan (Quarterly)">Triwulanan (Quarterly)</option>
                                                    <option value="Semesteran (Semi-Annual)">Semesteran (6 Bulanan)</option>
                                                    <option value="On-Call (Incidental)">On-Call (Incidental)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- ════ SECTION 3: Status & Progress (Lead Engineer) ════ --}}
                                @if($canEditProgress ?? true)
                                <div class="px-6 pb-5">
                                    <div class="flex items-center gap-2.5 mb-4">
                                        <div class="w-1 h-4 rounded-full bg-[#D97706]"></div>
                                        <span class="text-[11.5px] font-extrabold text-[#D97706] uppercase tracking-widest">Status &amp; Progress</span>
                                        <span class="ml-auto text-[10.5px] font-bold text-[#64748B] bg-[#F1F5F9] px-2.5 py-0.5 rounded-full border border-[#E2E8F0]">Otoritas Teknis</span>
                                    </div>

                                    <div class="bg-white rounded-xl border border-[#E2E8F0] p-4 space-y-4 shadow-sm">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                            <div>
                                                <label class="block text-[11.5px] font-bold text-[#475569] uppercase tracking-wider mb-1.5">Status Proyek</label>
                                                <select x-model="form.status"
                                                        @change="if(form.status === 'Completed' && form.progress < 100) { form.progress = 100; } else if(form.status === 'Planning' && form.progress > 0) { form.progress = 0; }"
                                                        class="w-full py-2.5 px-3.5 text-[13px] bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl focus:outline-none focus:border-[#8F0A0D] focus:ring-2 focus:ring-[#8F0A0D]/10 focus:bg-white transition text-[#1E293B] cursor-pointer font-semibold">
                                                    <option value="Planning">&#9898; Planning</option>
                                                    <option value="On Progress">&#128993; On Progress</option>
                                                    <option value="Completed">&#128994; Completed</option>
                                                </select>
                                            </div>
                                            <div>
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <label class="text-[11.5px] font-bold text-[#475569] uppercase tracking-wider">Persentase Progress</label>
                                                    <span class="text-[13px] font-extrabold text-[#8F0A0D]" x-text="(form.progress || 0) + '%'"></span>
                                                </div>
                                                <div class="flex items-center gap-2.5">
                                                    <input type="range" min="0" max="100" step="5" x-model.number="form.progress"
                                                           @input="if(form.progress == 100) { form.status = 'Completed'; } else if(form.progress > 0 && form.status === 'Planning') { form.status = 'On Progress'; } else if(form.progress == 0 && form.status === 'Completed') { form.status = 'Planning'; }"
                                                           class="flex-1 h-2 bg-[#E2E8F0] rounded-lg appearance-none cursor-pointer accent-[#8F0A0D]">
                                                    <input type="number" min="0" max="100" x-model.number="form.progress"
                                                           @input="if(form.progress == 100) { form.status = 'Completed'; } else if(form.progress > 0 && form.status === 'Planning') { form.status = 'On Progress'; } else if(form.progress == 0 && form.status === 'Completed') { form.status = 'Planning'; }"
                                                           class="w-16 py-2 px-2 text-[12.5px] font-bold text-center bg-[#F8FAFC] border border-[#CBD5E1] rounded-lg focus:outline-none focus:border-[#8F0A0D] text-[#1E293B]">
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Live Progress Bar --}}
                                        <div>
                                            <div class="w-full bg-[#E2E8F0] rounded-full h-2 overflow-hidden">
                                                <div class="h-full rounded-full transition-all duration-500"
                                                     style="background: linear-gradient(90deg, #8F0A0D, #D62E3C);"
                                                     :style="{ width: (form.progress || 0) + '%' }"></div>
                                            </div>
                                            <div class="flex justify-between mt-1.5">
                                                <span class="text-[10.5px] text-[#94A3B8]">0%</span>
                                                <span class="text-[10.5px] text-[#94A3B8]">100%</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endif

                            </form>
                        </div>

                        {{-- ── Modal Footer ── --}}
                        <div class="flex items-center gap-3 px-6 py-4 border-t border-[#E2E8F0] bg-white flex-shrink-0">
                            <button type="button"
                                    @click="modalOpen = false"
                                    class="flex-1 flex items-center justify-center gap-2 h-[42px] bg-white hover:bg-[#F8FAFC] text-[#475569] border border-[#CBD5E1] px-4 rounded-xl font-bold text-[13px] transition-all cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                Batal
                            </button>
                            <button type="submit"
                                    form="projectForm"
                                    class="flex-[2] flex items-center justify-center gap-2 h-[42px] px-6 rounded-xl font-bold text-[13px] text-white cursor-pointer shadow-md transition-all hover:opacity-90 active:scale-[0.98]"
                                    style="background: linear-gradient(135deg, #8F0A0D 0%, #D62E3C 100%);">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span x-text="editing ? 'Simpan Perubahan' : 'Buat Project Baru'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>


            <!-- ============================================================ -->
            <!-- DETAIL MODAL                                                 -->
            <!-- ============================================================ -->
            <template x-teleport="body">
                <div x-show="detailOpen" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-[#0F172A]/60 z-50 flex items-center justify-center p-3 sm:p-5 backdrop-blur-xs"
                     @click.self="detailOpen = false">
                    <div class="bg-white rounded-2xl w-[600px] max-w-full max-h-[90vh] flex flex-col animate-fade-in-up shadow-[0_20px_60px_rgba(15,23,42,0.25)] overflow-hidden border border-[#E2E8F0]">
                        
                        {{-- Modal Header --}}
                        <div class="flex items-start justify-between p-5 sm:p-6 bg-[#F8FAFC] border-b border-[#E2E8F0] flex-shrink-0">
                            <div class="min-w-0 flex-1 pr-3">
                                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                    <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-[#8F0A0D] bg-[#FEF2F2] border border-[#FECACA] px-2 py-0.5 rounded-md">Detail Project</span>
                                    <span x-html="detailProject ? getStatusBadge(detailProject.status) : ''"></span>
                                    <template x-if="detailProject?.visit_schedule && detailProject?.visit_schedule !== 'None' && detailProject?.visit_schedule !== '-'">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-[#EEF2FF] text-[#4F46E5] border border-[#E0E7FF]">
                                            <svg class="w-3 h-3 text-[#4F46E5]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                            </svg>
                                            <span>Visit: <span x-text="detailProject.visit_schedule"></span></span>
                                        </span>
                                    </template>
                                </div>
                                <h3 class="font-display text-[17px] sm:text-[19px] font-bold text-[#1E293B] leading-snug" x-text="detailProject?.name"></h3>
                                <p class="text-[12.5px] text-[#64748B] font-medium mt-0.5" x-text="detailProject?.client"></p>
                            </div>
                            <button @click="detailOpen = false" class="rounded-lg p-1.5 text-[#64748B] hover:text-[#1E293B] hover:bg-[#E2E8F0] transition-colors cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        {{-- Modal Body --}}
                        <div class="p-5 sm:p-6 overflow-y-auto space-y-4 flex-1 text-[13px]">
                            
                            {{-- Overall Progress Card --}}
                            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl p-4">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-[11.5px] font-bold text-[#64748B] uppercase tracking-wider">Progress Keseluruhan</span>
                                    <span class="text-[14px] font-extrabold text-[#8F0A0D]" x-text="detailProject ? getProjectProgress(detailProject) + '%' : '0%'"></span>
                                </div>
                                <div class="w-full bg-[#E2E8F0] rounded-full h-2.5 overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-300"
                                         style="background: linear-gradient(90deg, #8F0A0D, #D62E3C);"
                                         :style="{ width: (detailProject ? getProjectProgress(detailProject) : 0) + '%' }"></div>
                                </div>
                            </div>

                            {{-- Metadata Grid --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="border border-[#E2E8F0] rounded-xl p-3.5 bg-white">
                                    <div class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider mb-1 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Lokasi Project
                                    </div>
                                    <div class="font-bold text-[#1E293B]" x-text="detailProject?.location || '-'"></div>
                                </div>

                                <div class="border border-[#E2E8F0] rounded-xl p-3.5 bg-white">
                                    <div class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider mb-1 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        Sales / Account Exec
                                    </div>
                                    <div class="font-bold text-[#1E293B]" x-text="detailProject?.sales_name || 'Tidak Ditentukan'"></div>
                                </div>

                                <div class="border border-[#E2E8F0] rounded-xl p-3.5 bg-white">
                                    <div class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider mb-1 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        Tipe & Jadwal Visit
                                    </div>
                                    <div class="font-bold text-[#1E293B]">
                                        <span x-text="detailProject ? getProjectCategory(detailProject) : 'Implementasi'"></span>
                                        <template x-if="detailProject?.visit_schedule && detailProject.visit_schedule !== 'None'">
                                            <span class="text-[#4F46E5] block text-[11.5px] mt-0.5" x-text="'• Visit: ' + detailProject.visit_schedule"></span>
                                        </template>
                                    </div>
                                </div>

                                <div class="border border-[#E2E8F0] rounded-xl p-3.5 bg-white">
                                    <div class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider mb-1 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        Periode & Total Durasi
                                    </div>
                                    <div class="text-[#1E293B] font-mono text-[12px]">
                                        <span x-text="formatDeadline(detailProject?.start_date)"></span> &ndash; <span class="font-bold text-[#8F0A0D]" x-text="formatDeadline(detailProject?.deadline)"></span>
                                        <div class="text-[11.5px] font-sans font-bold text-[#8F0A0D] mt-0.5" x-text="'Total: ' + (detailProject ? getDurationText(detailProject) : '-')"></div>
                                    </div>
                                </div>
                            </div>

                            {{-- Deskripsi --}}
                            <div class="border border-[#E2E8F0] rounded-xl p-3.5 bg-white">
                                <div class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider mb-1.5">Deskripsi Proyek & SLA</div>
                                <p class="text-[#334155] leading-relaxed break-words text-[13px] whitespace-pre-line" x-text="detailProject?.description || 'Tidak ada deskripsi tambahan.'"></p>
                            </div>

                            {{-- Personel & Tim Lapangan Terlibat --}}
                            <div class="border border-[#E2E8F0] rounded-xl p-3.5 bg-white" x-show="detailProject?.tasks && detailProject.tasks.length > 0">
                                <div class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider mb-2.5 flex items-center justify-between">
                                    <span>Personel & Tugas Terkait</span>
                                    <span class="text-[11px] font-bold text-[#8F0A0D]" x-text="(detailProject?.tasks?.length || 0) + ' Tugas Terkait'"></span>
                                </div>
                                <div class="space-y-2 max-h-48 overflow-y-auto">
                                    <template x-for="task in detailProject?.tasks" :key="task.id">
                                        <div class="flex items-center justify-between p-2.5 rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] text-[12.5px]">
                                            <div class="min-w-0 flex-1 pr-2">
                                                <div class="font-bold text-[#1E293B] truncate" x-text="task.title"></div>
                                                <div class="text-[11px] text-[#64748B] flex items-center gap-1.5 mt-0.5">
                                                    <span class="font-semibold text-[#475569]" x-text="task.engineer?.name || 'Belum Ditugaskan'"></span>
                                                    <span>&bull;</span>
                                                    <span :class="task.status === 'Completed' ? 'text-[#16A34A] font-bold' : (task.status === 'In Progress' ? 'text-[#D97706] font-bold' : 'text-[#2563EB] font-bold')" x-text="task.status"></span>
                                                </div>
                                            </div>
                                            <span class="text-[11px] font-mono font-bold text-[#1E293B] bg-white px-2 py-0.5 rounded border border-[#CBD5E1]" x-text="(task.progress || 0) + '%'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- ============================================================ -->
            <!-- CONFIRM DELETE MODAL                                         -->
            <!-- ============================================================ -->
            <template x-teleport="body">
                <div x-show="confirmOpen" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-[#0F172A]/60 z-[99999] flex items-center justify-center p-4 backdrop-blur-xs"
                     @click.self="confirmOpen = false"
                     @keydown.escape.window="confirmOpen = false">
                    
                    <div class="bg-white rounded-2xl w-[420px] max-w-full p-6 text-left shadow-[0_20px_60px_rgba(15,23,42,0.25)] animate-fade-in-up border border-[#E2E8F0]">
                        <div class="w-12 h-12 rounded-full bg-[#FEF2F2] flex items-center justify-center mx-auto mb-4 text-[#8F0A0D]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-4v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </div>

                        <h3 class="text-center font-display text-[16px] font-bold text-[#1E293B] mb-1.5">Yakin Hapus Project?</h3>
                        <p class="text-center text-[12.5px] text-[#64748B] mb-6 break-words" x-text="'Project &quot;' + (confirmData ? confirmData.name : '') + '&quot; akan dihapus secara permanen.'"></p>

                        <div class="flex gap-2.5">
                            <button type="button" @click="confirmOpen = false" class="flex-1 py-2.5 px-4 rounded-xl bg-white text-[#334155] border border-[#CBD5E1] font-bold text-[12.5px] hover:bg-[#F8FAFC] transition cursor-pointer">
                                Batal
                            </button>
                            <button type="button" @click="confirmDeleteAction()" class="flex-1 py-2.5 px-4 rounded-xl btn-ipnet-gradient font-bold text-[12.5px] transition cursor-pointer shadow-md">
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            @if($isLead ?? false)
            <!-- ============================================================ -->
            <!-- MODAL DELEGASI PERSONIL TIM LAPANGAN (LEAD: IMPL & MS)       -->
            <!-- ============================================================ -->
            <template x-teleport="body">
                <div x-show="showAssignModal" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-[#0F172A]/60 z-[99999] flex items-center justify-center p-4 backdrop-blur-xs"
                     @click.self="showAssignModal = false; activePmDropdown = null"
                     @keydown.escape.window="showAssignModal = false; activePmDropdown = null">
                    
                    <div class="bg-white rounded-2xl max-w-full p-5 sm:p-6 text-left shadow-[0_20px_60px_rgba(15,23,42,0.25)] animate-fade-in-up border border-[#E2E8F0] space-y-4 max-h-[90vh] overflow-y-auto transition-all"
                         :class="isManagedServiceProject(selectedAssignProject) ? 'w-[672px]' : 'w-[520px]'">
                        
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 border"
                                     :class="isManagedServiceProject(selectedAssignProject) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-[#8F0A0D] border-red-100'">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900" x-text="isManagedServiceProject(selectedAssignProject) ? 'Delegasi Engineer Managed Service (PM & CM)' : 'Delegasi Personil Tim Lapangan'"></h3>
                                    <p class="text-xs text-slate-400 mt-0.5" x-text="isManagedServiceProject(selectedAssignProject) ? 'Tetapkan engineer per siklus PM maupun tiket CM aktif tanpa mengubah historis selesai' : 'Tentukan personil yang turun mengerjakan proyek'"></p>
                                </div>
                            </div>
                            <button type="button" @click="showAssignModal = false; activePmDropdown = null" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Ringkasan Proyek Sasaran -->
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Proyek Sasaran</p>
                                <span x-show="isManagedServiceProject(selectedAssignProject)" class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Managed Service</span>
                                <span x-show="selectedAssignProject && !isManagedServiceProject(selectedAssignProject)" class="text-[10px] font-bold px-2 py-0.5 rounded bg-red-50 text-[#8F0A0D] border border-red-200">Implementasi</span>
                            </div>
                            <h4 class="text-xs font-bold text-slate-900" x-text="selectedAssignProject ? selectedAssignProject.name : '-'"></h4>
                            <p class="text-[11px] text-slate-500" x-text="selectedAssignProject ? ((selectedAssignProject.client || '-') + (isManagedServiceProject(selectedAssignProject) ? (' • PIC MS: ' + (selectedAssignProject.ms_accepted_by?.name || 'Tim Managed Service')) : (' • PM: ' + (selectedAssignProject.pm?.name || 'Belum Ditunjuk')))) : ''"></p>
                        </div>

                        <!-- Form Pemilihan Personil -->
                        <form @submit.prevent="submitDelegation()" class="space-y-4">
                            <!-- MODE IMPLEMENTASI -->
                            <div x-show="!isManagedServiceProject(selectedAssignProject)">
                                <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span>Pilih Personil Teknisi Lapangan</span>
                                    <span class="text-[11px] font-normal text-slate-400" x-text="selectedEngineers.length + ' dipilih'"></span>
                                </label>

                                <div class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-56 overflow-y-auto">
                                    @forelse($assignableEngineers ?? [] as $eng)
                                        <div class="p-2.5 flex items-center justify-between gap-3 hover:bg-slate-50 transition">
                                            <label class="flex items-center gap-2.5 cursor-pointer min-w-0 flex-1">
                                                <input type="checkbox" 
                                                       value="{{ $eng->id }}" 
                                                       x-model="selectedEngineers"
                                                       class="w-4 h-4 rounded text-[#8F0A0D] focus:ring-[#8F0A0D]/20 cursor-pointer">
                                                <div class="min-w-0">
                                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $eng->name }}</p>
                                                    <p class="text-[10.5px] text-slate-400 truncate">{{ $eng->position ?? 'Engineer' }} &bull; {{ $eng->division ? preg_replace('/^Divisi\s+/i', 'Tim ', $eng->division->name) : 'Tim Network' }}</p>
                                                </div>
                                            </label>
                                        </div>
                                    @empty
                                        <div class="p-4 text-center text-xs text-slate-400">Tidak ada personil teknisi yang dapat ditugaskan.</div>
                                    @endforelse
                                </div>
                            </div>

                            <!-- MODE MANAGED SERVICE (PM & CM) -->
                            <div x-show="isManagedServiceProject(selectedAssignProject)" class="space-y-4">
                                <div class="px-3.5 py-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200/80 flex items-start gap-2.5">
                                    <svg class="w-4 h-4 text-emerald-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                    <p class="text-[11px] text-emerald-900 leading-relaxed">
                                        Siklus PM berstatus <span class="font-bold">Completed</span> menjaga data engineer sebelumnya (tidak di-reset). Atur penugasan untuk siklus PM berikutnya maupun tiket CM aktif; hasil delegasi otomatis masuk ke jadwal &amp; task engineer terkait.
                                    </p>
                                </div>

                                <!-- A. Siklus Preventive Maintenance (PM) -->
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <h5 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            A. Siklus Preventive Maintenance (PM)
                                        </h5>
                                        <span class="text-[11px] text-slate-400" x-text="modalPmCycles.length + ' Siklus'"></span>
                                    </div>

                                    <div class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-60 overflow-y-auto">
                                        <template x-if="modalPmCycles.length === 0">
                                            <div class="p-4 text-center text-xs text-slate-400">Belum ada siklus Preventive Maintenance yang dibuat oleh Tim MS.</div>
                                        </template>
                                        <template x-for="cycle in modalPmCycles" :key="cycle.id">
                                            <div class="p-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 transition"
                                                 :class="cycle.is_completed ? 'bg-slate-50/80' : 'hover:bg-slate-50/60'">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200" x-text="'PM ' + cycle.cycle_number"></span>
                                                        <span class="text-xs font-semibold text-slate-800" x-text="cycle.period_label"></span>
                                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded border"
                                                              :class="cycle.is_completed ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (cycle.activity_status === 'In Progress' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200')"
                                                              x-text="cycle.activity_status"></span>
                                                    </div>
                                                    <p class="text-[10.5px] text-slate-400 mt-0.5" x-text="'Jadwal: ' + cycle.scheduled_date"></p>
                                                </div>

                                                <template x-if="cycle.is_completed">
                                                    <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-[11px] text-slate-600 shrink-0">
                                                        <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                                        </svg>
                                                        <span class="font-medium truncate max-w-[200px]" x-text="cycle.assigned_names.length > 0 ? cycle.assigned_names.join(', ') : 'Data Historis Selesai'"></span>
                                                    </div>
                                                </template>

                                                <template x-if="!cycle.is_completed">
                                                    <div class="relative shrink-0 sm:w-60">
                                                        <button type="button"
                                                                @click="activePmDropdown = (activePmDropdown === cycle.id ? null : cycle.id)"
                                                                class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-slate-300 text-left text-xs flex items-center justify-between gap-2 cursor-pointer">
                                                            <span class="truncate font-medium"
                                                                  :class="(pmAssignments[cycle.id] && pmAssignments[cycle.id].length > 0) ? 'text-slate-800' : 'text-slate-400'"
                                                                  x-text="formatPmAssignedNames(cycle.id)"></span>
                                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                                            </svg>
                                                        </button>

                                                        <div x-show="activePmDropdown === cycle.id"
                                                             x-transition
                                                             class="mt-1.5 p-2 rounded-xl border border-slate-200 bg-white shadow-lg space-y-1 max-h-44 overflow-y-auto z-20">
                                                            @forelse($assignableEngineers ?? [] as $eng)
                                                                <label class="flex items-center gap-2 px-2 py-1 rounded-lg hover:bg-slate-50 cursor-pointer">
                                                                    <input type="checkbox"
                                                                           value="{{ $eng->id }}"
                                                                           x-model="pmAssignments[cycle.id]"
                                                                           class="w-3.5 h-3.5 rounded text-[#8F0A0D] focus:ring-[#8F0A0D]/20 cursor-pointer">
                                                                    <div class="min-w-0">
                                                                        <p class="text-[11px] font-semibold text-slate-800 truncate">{{ $eng->name }}</p>
                                                                        <p class="text-[9.5px] text-slate-400 truncate">{{ $eng->position ?? 'Field Engineer' }}</p>
                                                                    </div>
                                                                </label>
                                                            @empty
                                                                <p class="text-[11px] text-slate-400 p-2 text-center">Belum ada engineer tersedia.</p>
                                                            @endforelse
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- B. Tiket Corrective Maintenance (CM Aktif) -->
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <h5 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#8F0A0D]"></span>
                                            B. Tiket Corrective Maintenance (CM Aktif)
                                        </h5>
                                        <span class="text-[11px] text-slate-400" x-text="modalCmTickets.length + ' Tiket Aktif'"></span>
                                    </div>

                                    <div class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-48 overflow-y-auto">
                                        <template x-if="modalCmTickets.length === 0">
                                            <div class="p-3.5 text-center text-xs text-slate-400">Tidak ada tiket CM aktif (Open / In Progress / Pending Vendor) saat ini.</div>
                                        </template>
                                        <template x-for="ticket in modalCmTickets" :key="ticket.id">
                                            <div class="p-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-slate-50/60 transition">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="text-[10.5px] font-mono font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200" x-text="ticket.ticket_number"></span>
                                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded border"
                                                              :class="ticket.priority === 'Critical' || ticket.priority === 'High' ? 'bg-red-50 text-[#8F0A0D] border-red-200' : 'bg-amber-50 text-amber-700 border-amber-200'"
                                                              x-text="ticket.priority"></span>
                                                        <span class="text-[10px] font-semibold text-slate-500" x-text="ticket.status"></span>
                                                    </div>
                                                    <p class="text-xs font-semibold text-slate-800 mt-0.5 truncate" x-text="ticket.title"></p>
                                                    <p class="text-[10px] text-slate-400" x-text="'Laporan: ' + ticket.incident_date"></p>
                                                </div>

                                                <div class="shrink-0 sm:w-56">
                                                    <select x-model="cmAssignments[ticket.id]"
                                                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-800 outline-none focus:border-[#8F0A0D]">
                                                        <option value="">-- Belum Ditugaskan --</option>
                                                        @foreach($assignableEngineers ?? [] as $eng)
                                                            <option value="{{ $eng->id }}">{{ $eng->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Delegasi dari Lead (Opsional)</label>
                                <textarea x-model="assignNotes" 
                                          rows="2" 
                                          placeholder="Instruksi awal, prioritas lapangan, atau catatan khusus tim..." 
                                          class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 outline-none focus:border-[#8F0A0D]"></textarea>
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                                <button type="button" 
                                        @click="showAssignModal = false; activePmDropdown = null" 
                                        class="px-4 py-2 text-xs font-bold rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 transition cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" 
                                        :disabled="isSubmittingDelegation"
                                        class="px-4 py-2 text-xs font-bold rounded-xl bg-[#8F0A0D] hover:bg-[#73080A] text-white shadow-xs transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                                    <span x-text="isSubmittingDelegation ? 'Menyimpan...' : (isManagedServiceProject(selectedAssignProject) ? 'Simpan Delegasi PM & CM' : 'Simpan &amp; Delegasikan Tim')"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
            @include('dashboard.partials.lead_project_detail_modal')
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        const engineerDirectory = @json(collect($assignableEngineers ?? [])->mapWithKeys(fn($e) => [(string) $e->id => $e->name]));

        Alpine.data('projectsManager', () => ({
            projects: @json($projects),
            search: '',
            statusFilter: (new URLSearchParams(window.location.search).get('status')) || 'Semua',
            typeFilter: 'Semua',
            currentPage: 1,
            perPage: 10,
            modalOpen: false,
            detailOpen: false,
            editing: false,
            confirmOpen: false,
            confirmData: null,
            showAssignModal: false,
            detailModalOpen: false,
            detailLoading: false,
            detailItem: null,
            selectedAssignProject: null,
            selectedEngineers: [],
            pmAssignments: {},
            cmAssignments: {},
            modalPmCycles: [],
            modalCmTickets: [],
            activePmDropdown: null,
            assignNotes: '',
            isSubmittingDelegation: false,
            form: {
                id: null,
                name: '',
                client: '',
                sales_name: '',
                project_type: 'Implementasi',
                visit_schedule: 'None',
                location: '',
                description: '',
                start_date: '',
                deadline: '',
                status: 'Planning',
                progress: 0
            },
            detailProject: null,

            isManagedServiceProject(p) {
                if (!p) return false;
                if (p.handover_target === 'managed_service') return true;
                const stage = String(p.stage || '').toLowerCase();
                if (stage === 'operate') return true;
                const pt = String(p.project_type || '').toLowerCase();
                if (pt.includes('implementation') || pt.includes('implementasi') || pt.includes('one-time')) return false;
                const msStatus = String(p.ms_handover_status || '').toLowerCase();
                return msStatus === 'accepted'
                    || msStatus === 'approved'
                    || pt.includes('managed service')
                    || pt.includes('maintenance');
            },

            getProjectCategory(p) {
                return this.isManagedServiceProject(p) ? 'Managed Service' : 'Implementasi';
            },

            get filteredProjects() {
                return this.projects.filter(p => {
                    if (p.project_type === 'Meeting / Internal') return false;
                    const s = this.search.toLowerCase();
                    const matchSearch = (p.name || '').toLowerCase().includes(s) ||
                                       (p.client || '').toLowerCase().includes(s) ||
                                       (p.sales_name || '').toLowerCase().includes(s) ||
                                       (p.location || '').toLowerCase().includes(s);
                    const matchStatus = this.statusFilter === 'Semua' || p.status === this.statusFilter;
                    const matchType = this.typeFilter === 'Semua' || this.getProjectCategory(p) === this.typeFilter;
                    return matchSearch && matchStatus && matchType;
                });
            },

            get paginatedProjects() {
                if (this.perPage === 'all') return this.filteredProjects;
                const limit = parseInt(this.perPage, 10) || 10;
                const start = (this.currentPage - 1) * limit;
                return this.filteredProjects.slice(start, start + limit);
            },

            get totalPages() {
                if (this.perPage === 'all') return 1;
                const limit = parseInt(this.perPage, 10) || 10;
                return Math.max(1, Math.ceil(this.filteredProjects.length / limit));
            },

            goToPage(page) { this.currentPage = page; },
            prevPage() { if (this.currentPage > 1) this.currentPage--; },
            nextPage() { if (this.currentPage < this.totalPages) this.currentPage++; },

            get modalTitle() {
                return this.editing ? 'Edit Project' : 'Tambah Project Baru';
            },

            calculateFormDuration() {
                if (!this.form.start_date || !this.form.deadline) return '-';
                const s = new Date(this.form.start_date);
                const d = new Date(this.form.deadline);
                const diffTime = d - s;
                if (diffTime < 0) return 'Deadline harus setelah tanggal mulai';
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                if (diffDays < 30) return diffDays + ' Hari';
                const months = Math.round((diffDays / 30) * 10) / 10;
                return months + ' Bulan (' + diffDays + ' Hari)';
            },

            getDurationText(project) {
                if (project.duration_formatted) return project.duration_formatted;
                if (!project.start_date || !project.deadline) return '-';
                const s = new Date(project.start_date);
                const d = new Date(project.deadline);
                const diffTime = d - s;
                if (diffTime < 0) return '-';
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                if (diffDays < 30) return diffDays + ' Hari';
                const months = Math.round((diffDays / 30) * 10) / 10;
                return months + ' Bulan';
            },

            openModal(project = null) {
                if (project) {
                    this.editing = true;
                    this.form = { 
                        id: project.id,
                        name: project.name || '',
                        client: project.client || '',
                        sales_name: project.sales_name || '',
                        project_type: this.getProjectCategory(project),
                        sla_tier: project.sla_tier || '',
                        visit_schedule: project.visit_schedule || 'None',
                        location: project.location || '',
                        description: project.description || '',
                        start_date: project.start_date ? String(project.start_date).substring(0, 10) : '',
                        deadline: project.deadline ? String(project.deadline).substring(0, 10) : '',
                        status: project.status || 'Planning',
                        progress: this.getProjectProgress(project)
                    };
                } else {
                    this.editing = false;
                    this.form = {
                        id: null,
                        name: '',
                        client: '',
                        sales_name: '',
                        project_type: 'Implementasi',
                        sla_tier: '',
                        visit_schedule: 'None',
                        location: '',
                        description: '',
                        start_date: '',
                        deadline: '',
                        status: 'Planning',
                        progress: 0
                    };
                }
                this.modalOpen = true;
            },

            editProject(project) {
                this.openModal(project);
            },

            viewProject(project) {
                this.detailProject = project;
                this.detailOpen = true;
            },

            confirmDelete(project) {
                this.confirmData = project;
                this.confirmOpen = true;
            },

            confirmDeleteAction() {
                if (this.confirmData) {
                    this.deleteProject(this.confirmData);
                }
                this.confirmOpen = false;
            },

            async saveProject() {
                try {
                    const url = this.editing ? `/projects/${this.form.id}` : '/projects';
                    const method = this.editing ? 'PUT' : 'POST';
                    
                    const response = await fetch(url, {
                        method: method,
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify(this.form)
                    });

                    if (response.ok) {
                        const data = await response.json();
                        if (this.editing) {
                            const index = this.projects.findIndex(p => p.id === this.form.id);
                            if (index !== -1) {
                                this.projects[index] = { ...this.projects[index], ...data, status: this.form.status, progress: this.form.progress };
                            }
                        } else {
                            this.projects.unshift(data);
                        }
                        this.projects = JSON.parse(JSON.stringify(this.projects));
                        this.modalOpen = false;
                        this.showToast('Project berhasil ' + (this.editing ? 'diperbarui' : 'ditambahkan') + '!');
                    } else {
                        const error = await response.json();
                        this.showToast('Error: ' + (error.message || 'Terjadi kesalahan'));
                    }
                } catch (error) {
                    console.error('Error saving project:', error);
                    this.showToast('Terjadi kesalahan saat menyimpan project.');
                }
            },

            async deleteProject(project) {
                try {
                    const response = await fetch(`/projects/${project.id}`, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });

                    if (response.ok) {
                        this.projects = this.projects.filter(p => p.id !== project.id);
                        this.showToast('Project berhasil dihapus!');
                    } else {
                        const error = await response.json();
                        console.error('Error response:', error);
                        this.showToast('Error: ' + (error.message || 'Gagal menghapus project'));
                    }
                } catch (error) {
                    console.error('Error deleting project:', error);
                    this.showToast('Terjadi kesalahan saat menghapus project.');
                }
            },

            getStatusBadge(status) {
                const styles = {
                    'Draft': { bg: '#FEF2F2', fg: '#991B1B', border: '#FECACA', dot: '#DC2626' },
                    'Planning': { bg: '#F1F5F9', fg: '#475569', border: '#E2E8F0', dot: '#94A3B8' },
                    'On Progress': { bg: '#FFFBEB', fg: '#D97706', border: '#FDE68A', dot: '#D97706' },
                    'Completed': { bg: '#F0FDF4', fg: '#16A34A', border: '#BBF7D0', dot: '#16A34A' }
                };
                const s = styles[status] || styles['Planning'];
                return `<span style="background: ${s.bg}; color: ${s.fg}; border: 1px solid ${s.border}; font-size: 11px; font-weight: 600; padding: 2.5px 8px 2.5px 6px; border-radius: 9999px; white-space: nowrap; display: inline-flex; align-items: center; gap: 4.5px;">
                            <span style="width: 5.5px; height: 5.5px; border-radius: 50%; background: ${s.dot}; flex-shrink: 0;"></span>
                            ${status === 'Draft' ? 'Draft (Menunggu Approval)' : status}
                        </span>`;
            },

            formatDeadline(dateStr) {
                if (!dateStr) return '-';
                const d = new Date(dateStr);
                if (isNaN(d.getTime())) return dateStr;
                const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
                return String(d.getUTCDate()).padStart(2,'0') + ' ' + months[d.getUTCMonth()] + ' ' + d.getUTCFullYear();
            },

            getProjectProgress(project) {
                if (project.status === 'Completed') return 100;
                if (project.status === 'Planning') {
                    return (project.progress !== undefined && project.progress !== null) ? (parseInt(project.progress) || 0) : 0;
                }
                if (project.progress !== undefined && project.progress !== null) {
                    const p = parseInt(project.progress);
                    if (!isNaN(p)) return p;
                }
                if (project.tasks && project.tasks.length > 0) {
                    const total = project.tasks.reduce((sum, t) => sum + (parseInt(t.progress) || 0), 0);
                    const avg = Math.round(total / project.tasks.length);
                    return avg;
                }
                return 0;
            },

            formatPmAssignedNames(cycleId) {
                const ids = this.pmAssignments[cycleId] || [];
                if (!Array.isArray(ids) || ids.length === 0) {
                    return 'Pilih Engineer...';
                }
                return ids.map(id => engineerDirectory[String(id)] || ('Engineer #' + id)).join(', ');
            },

            formatSimpleDate(dateStr) {
                if (!dateStr) return 'Belum dijadwalkan';
                const d = new Date(dateStr);
                if (isNaN(d.getTime())) return String(dateStr);
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                return `${String(d.getDate()).padStart(2, '0')} ${months[d.getMonth()]} ${d.getFullYear()}`;
            },

            async openDetailModal(project) {
                if (!project) return;
                const isMs = this.isManagedServiceProject(project);
                this.detailItem = {
                    id: project.id,
                    name: project.name,
                    client: project.client || '-',
                    location: project.location || 'On-Site Klien',
                    is_ms: isMs,
                    category: isMs ? 'MANAGED SERVICE' : 'PMO IMPLEMENTASI'
                };
                this.detailLoading = true;
                this.detailModalOpen = true;

                try {
                    const res = await fetch(`/pmo/projects/${project.id}/lead-detail-summary`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (res.ok && data.success && data.item) {
                        this.detailItem = data.item;
                    }
                } catch (e) {
                    console.error('Gagal memuat ringkasan detail proyek:', e);
                } finally {
                    this.detailLoading = false;
                }
            },

            hasAssignedEngineers(project) {
                if (!project) return false;
                const hd = project.handover_data;
                if (hd && Array.isArray(hd.assigned_engineers) && hd.assigned_engineers.length > 0) {
                    return true;
                }
                if (this.isManagedServiceProject(project)) {
                    const cycles = project.pm_cycles || [];
                    if (cycles.some(c => (Array.isArray(c.assigned_engineers) && c.assigned_engineers.length > 0) || Boolean(c.assigned_engineer_id))) {
                        return true;
                    }
                    const tickets = project.managed_service_tickets || [];
                    if (tickets.some(t => !['Resolved', 'Closed'].includes(t.status) && Boolean(t.assigned_to))) {
                        return true;
                    }
                }
                return false;
            },

            openAssignModal(project) {
                this.selectedAssignProject = project;
                this.selectedEngineers = [];
                this.pmAssignments = {};
                this.cmAssignments = {};
                this.modalPmCycles = [];
                this.modalCmTickets = [];
                this.activePmDropdown = null;
                this.assignNotes = '';

                const hd = project.handover_data || {};
                if (this.isManagedServiceProject(project)) {
                    const rawCycles = Array.isArray(project.pm_cycles) ? [...project.pm_cycles] : [];
                    rawCycles.sort((a, b) => (Number(a.cycle_number || 0) - Number(b.cycle_number || 0)));
                    this.modalPmCycles = rawCycles.map(c => {
                        const engIds = [];
                        const engNames = [];
                        if (Array.isArray(c.assigned_engineers) && c.assigned_engineers.length > 0) {
                            c.assigned_engineers.forEach(ae => {
                                if (ae && ae.id) engIds.push(String(ae.id));
                                if (ae && ae.name) engNames.push(ae.name);
                            });
                        } else if (c.assigned_engineer_id) {
                            engIds.push(String(c.assigned_engineer_id));
                            if (c.assigned_engineer && c.assigned_engineer.name) {
                                engNames.push(c.assigned_engineer.name);
                            }
                        }
                        const isCompleted = (c.activity_status === 'Completed');
                        if (!isCompleted) {
                            this.pmAssignments[c.id] = [...new Set(engIds)];
                        }
                        return {
                            id: c.id,
                            cycle_number: Number(c.cycle_number || 0),
                            period_label: c.period_label || ('PM ' + (c.cycle_number || '')),
                            scheduled_date: this.formatSimpleDate(c.scheduled_date),
                            activity_status: c.activity_status || 'Scheduled',
                            is_completed: isCompleted,
                            assigned_names: [...new Set(engNames)]
                        };
                    });

                    const rawTickets = Array.isArray(project.managed_service_tickets) ? project.managed_service_tickets : [];
                    const activeTickets = rawTickets.filter(t => !['Resolved', 'Closed'].includes(t.status));
                    activeTickets.sort((a, b) => String(b.incident_date || '').localeCompare(String(a.incident_date || '')));
                    this.modalCmTickets = activeTickets.map(t => {
                        this.cmAssignments[t.id] = t.assigned_to ? String(t.assigned_to) : '';
                        return {
                            id: t.id,
                            ticket_number: t.ticket_number,
                            title: t.title,
                            priority: t.priority || 'Medium',
                            status: t.status || 'Open',
                            incident_date: this.formatSimpleDate(t.incident_date)
                        };
                    });
                } else {
                    const assigned = hd.assigned_engineers || [];
                    if (Array.isArray(assigned) && assigned.length > 0) {
                        assigned.forEach(a => {
                            if (a.id) {
                                this.selectedEngineers.push(String(a.id));
                            }
                        });
                    }
                }
                if (hd.team_delegation_notes) {
                    this.assignNotes = hd.team_delegation_notes;
                }
                this.showAssignModal = true;
            },

            async submitDelegation() {
                if (!this.selectedAssignProject) return;
                const isMs = this.isManagedServiceProject(this.selectedAssignProject);

                if (!isMs && this.selectedEngineers.length === 0) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Personil Belum Dipilih',
                            text: 'Pilih minimal satu orang teknisi pelaksana untuk ditugaskan.',
                            confirmButtonColor: '#8F0A0D'
                        });
                    } else {
                        alert('Pilih minimal satu orang teknisi pelaksana untuk ditugaskan.');
                    }
                    return;
                }

                this.isSubmittingDelegation = true;
                try {
                    const endpoint = isMs
                        ? `/pmo/projects/${this.selectedAssignProject.id}/assign-ms-delegation`
                        : `/pmo/projects/${this.selectedAssignProject.id}/assign-team`;

                    const payload = isMs
                        ? {
                            pm_assignments: this.pmAssignments,
                            cm_assignments: this.cmAssignments,
                            notes: this.assignNotes
                        }
                        : {
                            engineer_ids: this.selectedEngineers,
                            notes: this.assignNotes,
                            scope_by_division: true
                        };

                    const response = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify(payload)
                    });

                    const data = await response.json();
                    if (response.ok && data.success) {
                        this.showAssignModal = false;
                        this.activePmDropdown = null;

                        if (typeof Swal !== 'undefined') {
                            await Swal.fire({
                                icon: 'success',
                                title: isMs ? 'Delegasi PM & CM Disimpan!' : 'Tim Berhasil Ditetapkan!',
                                text: data.message || 'Personil teknis proyek berhasil ditetapkan.',
                                confirmButtonColor: '#8F0A0D',
                                confirmButtonText: 'OK, Mantap'
                            });
                        } else {
                            this.showToast(data.message || 'Personil teknis proyek berhasil ditetapkan!');
                        }
                        window.location.reload();
                    } else {
                        const errMsg = data.message || 'Gagal menyimpan penugasan personil.';
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'error', title: 'Gagal', text: errMsg, confirmButtonColor: '#8F0A0D' });
                        } else {
                            alert(errMsg);
                        }
                    }
                } catch (err) {
                    console.error('Error submitting delegation:', err);
                    alert('Terjadi kesalahan saat menyimpan delegasi tim.');
                } finally {
                    this.isSubmittingDelegation = false;
                }
            },

            showToast(message) {
                const toast = document.createElement('div');
                toast.style.cssText = 'position:fixed; bottom:20px; right:20px; background:#1E293B; color:white; padding:12px 20px; border-radius:12px; box-shadow:0 16px 40px rgba(15,23,42,0.25); font-size:13px; font-weight:600; animation:fadeUpStagger 0.25s ease; z-index:999999; display:flex; align-items:center; gap:8px; border:1px solid rgba(255,255,255,0.1);';
                toast.innerHTML = `<svg style="width:16px;height:16px;color:#16A34A;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg><span>${message}</span>`;
                document.body.appendChild(toast);
                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transition = 'opacity 0.3s ease';
                    setTimeout(() => toast.remove(), 300);
                }, 3200);
            }
        }));
    });
</script>
@endpush
@endsection