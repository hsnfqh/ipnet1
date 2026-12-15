@extends('layouts.app')

@section('title', 'Dashboard - PT IP Network Solusindo')

@push('styles')
<style>
    /* ========================================================
       IPNET Official Brand Design System (ipnetsolusindo.com)
       ======================================================== */
    .ipnet-hero-banner {
        background: linear-gradient(125deg, #B81525 0%, #9E0E1D 40%, #830B17 75%, #63050F 100%);
        position: relative;
        overflow: hidden;
    }

    .ipnet-card {
        background-color: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 4px 12px rgba(0, 0, 0, 0.02);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .ipnet-metric-card {
        background-color: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        padding: 16px 18px;
        position: relative;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        transition: all 0.2s ease;
    }

    .ipnet-metric-card:hover {
        transform: translateY(-2px);
        border-color: #CBD5E1;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
    }

    .ipnet-badge-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #8F0A0D;
        display: inline-block;
        margin-right: 8px;
    }
    .btn-ipnet-primary {
        background-color: #E01E2E;
        color: #FFFFFF;
        transition: all 0.2s ease;
    }

    /* Fluid Entrance Animations */
    @keyframes heroReveal {
        0% {
            opacity: 0;
            transform: translateY(22px) scale(0.985);
        }
        100% {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    @keyframes fadeUpStagger {
        0% {
            opacity: 0;
            transform: translateY(18px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .anim-hero-reveal {
        animation: heroReveal 0.65s cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    .anim-fade-up {
        animation: fadeUpStagger 0.55s cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    .anim-delay-1 { animation-delay: 0.08s !important; }
    .anim-delay-2 { animation-delay: 0.14s !important; }
    .anim-delay-3 { animation-delay: 0.20s !important; }
    .anim-delay-4 { animation-delay: 0.26s !important; }
    .anim-delay-5 { animation-delay: 0.34s !important; }
</style>
@endpush

@section('content')
<div class="flex h-screen overflow-hidden bg-[#F8FAFC] font-sans">
    @include('components.sidebar')
    
    <div class="flex-1 min-w-0 overflow-y-auto">
        @include('components.topbar', ['title' => 'Dashboard'])
        
        <div class="p-4 sm:p-6 lg:p-7 space-y-6 max-w-[1600px] mx-auto animate-fade-in">
            
            {{-- ======================================================== --}}
            {{-- 1. EXECUTIVE HERO BANNER (COMPACT FIELD ENGINEER)         --}}
            {{-- ======================================================== --}}
            <div class="ipnet-hero-banner rounded-2xl px-5 py-4 sm:px-6 sm:py-4.5 text-white shadow-md shadow-red-950/15 relative anim-hero-reveal">
                {{-- Layered Geometric Faceted Red Planes --}}
                <div class="absolute inset-0 pointer-events-none overflow-hidden select-none">
                    <svg class="w-full h-full object-cover" viewBox="0 0 1440 200" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="redGrad1Eng" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#C61828" />
                                <stop offset="100%" stop-color="#9E0E1D" />
                            </linearGradient>
                            <linearGradient id="redGrad2Eng" x1="100%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#B01423" />
                                <stop offset="100%" stop-color="#7A0813" />
                            </linearGradient>
                            <linearGradient id="redGrad3Eng" x1="0%" y1="100%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#940E1B" />
                                <stop offset="100%" stop-color="#5A040C" />
                            </linearGradient>
                            <linearGradient id="redGradHighlightEng" x1="0%" y1="0%" x2="100%" y2="50%">
                                <stop offset="0%" stop-color="#FFA8B2" stop-opacity="0.20" />
                                <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0" />
                            </linearGradient>
                            <filter id="facetDropShadowEng" x="-10%" y="-10%" width="130%" height="130%">
                                <feDropShadow dx="-8" dy="10" stdDeviation="14" flood-color="#3A0207" flood-opacity="0.4" />
                            </filter>
                        </defs>

                        <!-- Base Background -->
                        <rect width="1440" height="200" fill="url(#redGrad1Eng)" />

                        <!-- Top-Left Large Diagonal Angled Plane -->
                        <polygon points="0,0 650,0 280,200 0,200" fill="url(#redGrad1Eng)" />

                        <!-- Intersecting Broad Diagonal Facet Strip -->
                        <polygon points="220,0 850,0 1300,200 600,200" fill="url(#redGrad2Eng)" filter="url(#facetDropShadowEng)" />

                        <!-- Crossing Foreground Diagonal Bright Red Plane -->
                        <polygon points="0,0 520,0 1080,200 480,200" fill="url(#redGrad1Eng)" opacity="0.9" filter="url(#facetDropShadowEng)" />

                        <!-- Right Edge Deeper Contrast Facet -->
                        <polygon points="780,0 1440,0 1440,200 1100,200" fill="url(#redGrad3Eng)" filter="url(#facetDropShadowEng)" />

                        <!-- Soft Angular Ambient Highlight Overlays -->
                        <polygon points="0,0 680,0 1120,200 380,200" fill="url(#redGradHighlightEng)" />
                    </svg>
                </div>

                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="max-w-xl">
                        <div class="inline-flex items-center mb-1.5 px-2.5 py-0.5 text-[10.5px] font-bold text-white bg-white/15 backdrop-blur-md rounded-full border border-white/20 tracking-wider uppercase">
                            <span class="w-1.5 h-1.5 mr-1.5 bg-white rounded-full inline-block"></span>
                            PT IP NETWORK SOLUSINDO &bull; DASHBOARD
                        </div>

                        <h1 class="text-[18px] sm:text-[21px] font-extrabold text-white tracking-tight leading-tight">
                            Selamat Datang, {{ auth()->user()->name }}
                        </h1>
                        <p class="mt-0.5 text-[12.5px] text-white/80 leading-relaxed line-clamp-1">
                            Kelola penugasan harian, jadwal operasional lapangan, dan pelaporan timesheet terpadu.
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <a href="{{ route('timesheets.index') }}" class="px-3.5 py-2 rounded-xl bg-white text-[#8F0A0D] font-bold text-[12.5px] hover:bg-[#FFF7F6] hover:scale-[1.02] transition-all shadow-sm flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Input Timesheet</span>
                        </a>
                        <a href="{{ route('attendance.index') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 hover:scale-[1.02] border border-white/25 text-white font-bold text-[12.5px] transition-all flex items-center gap-1.5 backdrop-blur-sm">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Presensi Lapangan</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- ======================================================== --}}
            {{-- 2. METRICS CARDS (TOTAL ACTIVITY, JADWAL HARI INI, WORK SCHEDULES) --}}
            {{-- ======================================================== --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                {{-- Metric 1: Total Activity (EOS) --}}
                <a href="{{ route('engineer.activity_eos.index') }}" class="ipnet-metric-card group block anim-fade-up anim-delay-1">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Total Activity</span>
                        <div class="w-7 h-7 rounded-lg bg-[#E01E2E]/10 text-[#E01E2E] flex items-center justify-center group-hover:bg-[#E01E2E] group-hover:text-white transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </div>
                    </div>
                    <div class="text-[22px] font-extrabold text-[#292929] tracking-tight">{{ $totalActivityCount ?? 0 }}</div>
                    <p class="text-[11px] text-[#75727C] mt-0.5">Activity EOS tercatat</p>
                </a>

                {{-- Metric 2: Jadwal Hari Ini --}}
                <a href="{{ route('schedules.index') }}" class="ipnet-metric-card group block anim-fade-up anim-delay-2">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Jadwal Hari Ini</span>
                        <div class="w-7 h-7 rounded-lg bg-blue-500/10 text-blue-600 flex items-center justify-center group-hover:bg-blue-600 group-hover:text-white transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="text-[22px] font-extrabold text-[#292929] tracking-tight">{{ $todaySchedulesCount }}</div>
                    <p class="text-[11px] text-[#75727C] mt-0.5">Agenda lapangan hari ini</p>
                </a>

                {{-- Metric 3: Work Schedules --}}
                <a href="{{ route('schedules.index') }}" class="ipnet-metric-card group block anim-fade-up anim-delay-3">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Work Schedules</span>
                        <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="text-[22px] font-extrabold text-emerald-600 tracking-tight">{{ count($calendarEvents ?? []) }}</div>
                    <p class="text-[11px] text-[#75727C] mt-0.5">Total jadwal &amp; penugasan</p>
                </a>

            </div>

            {{-- ======================================================== --}}
            {{-- 3. ACTIVITY EOS TERBARU & JADWAL HARI INI                --}}
            {{-- ======================================================== --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 anim-fade-up anim-delay-4">

                {{-- Total Activity / Activity EOS Terbaru --}}
                <div class="ipnet-card overflow-hidden flex flex-col">
                    <div class="p-4 sm:p-5 pb-3 flex items-center justify-between border-b border-[#E2E8F0] bg-[#F8FAFC]">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-4 bg-[#8F0A0D] rounded-full inline-block"></span>
                            <h3 class="text-[15px] font-bold text-[#1E293B]">Activity EOS Terbaru</h3>
                            @if(($totalActivityCount ?? 0) > 0)
                                <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-[#8F0A0D]/10 text-[#8F0A0D]">
                                    {{ $totalActivityCount }}
                                </span>
                            @endif
                        </div>
                        <a href="{{ route('engineer.activity_eos.index') }}" class="text-[#8F0A0D] text-[12px] font-bold hover:underline">Lihat semua</a>
                    </div>
                    <div class="p-3 divide-y divide-[#F1F5F9] overflow-y-auto" style="max-height: 360px;">
                        @forelse($recentEosActivities ?? [] as $act)
                        <a href="{{ route('engineer.activity_eos.index') }}" class="block p-3.5 rounded-xl hover:bg-[#F8FAFC] transition-all duration-200">
                            <div class="flex flex-wrap justify-between items-start gap-2 mb-1">
                                <span class="text-[13.5px] font-bold text-[#1E293B] break-words min-w-0 flex-1">{{ $act['activity'] ?: '-' }}</span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10.5px] font-bold bg-rose-50 text-[#8F0A0D] border border-rose-200 shrink-0">
                                    {{ $act['tanggal'] ? \Carbon\Carbon::parse($act['tanggal'])->format('d M Y') : '-' }}
                                </span>
                            </div>
                            <div class="text-[12px] text-[#64748B] truncate">
                                {{ $act['nama_project'] ?: ($act['customer'] ?: 'Aktivitas EOS') }}
                            </div>
                            <div class="flex items-center justify-between gap-2 mt-2 text-[11px] text-[#64748B]">
                                <span class="font-mono font-bold text-emerald-700">
                                    {{ ($act['start'] ?: '--:--') . ' - ' . ($act['finish'] ?: '--:--') }} WIB
                                </span>
                                <span class="truncate">{{ $act['site_lokasi'] ?: $act['customer'] }}</span>
                            </div>
                        </a>
                        @empty
                        <div class="text-center py-10 text-[#64748B]">
                            <p class="text-[13.5px]">Belum ada Activity EOS tercatat</p>
                            <a href="{{ route('engineer.activity_eos.index') }}" class="inline-block mt-2 text-xs font-bold text-[#8F0A0D] hover:underline">+ Input Aktivitas EOS</a>
                        </div>
                        @endforelse
                    </div>
                </div>

                {{-- Jadwal Hari Ini --}}
                <div class="ipnet-card overflow-hidden flex flex-col">
                    <div class="p-4 sm:p-5 pb-3 flex items-center justify-between border-b border-[#E2E8F0] bg-[#F8FAFC]">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-4 bg-blue-600 rounded-full inline-block"></span>
                            <h3 class="text-[15px] font-bold text-[#1E293B]">Jadwal Hari Ini</h3>
                            @if(count($todaySchedules) > 0)
                                <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-[#8F0A0D]/10 text-[#8F0A0D]">
                                    {{ count($todaySchedules) }}
                                </span>
                            @endif
                        </div>
                        <a href="{{ route('schedules.index') }}" class="text-[12px] font-bold text-[#64748B] hover:text-[#8F0A0D]">{{ now()->format('d M Y') }}</a>
                    </div>
                    <div class="p-4 space-y-3 overflow-y-auto" style="max-height: 360px;">
                        @forelse($todaySchedules as $schedule)
                        <a href="{{ route('schedules.index') }}" class="block p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] hover:border-[#8F0A0D]/30 transition-all duration-200">
                            <div class="flex items-start justify-between gap-2 mb-2">
                                <h4 class="text-[13.5px] font-bold text-[#292929] leading-snug break-words flex-1">
                                    {{ $schedule->title }}
                                </h4>
                                @if($schedule->start_time)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#E01E2E]/10 text-[#E01E2E] shrink-0 border border-[#E01E2E]/20">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    {{ \Carbon\Carbon::parse($schedule->start_time)->format('H:i') }}@if($schedule->end_time && $schedule->end_time !== $schedule->start_time) - {{ \Carbon\Carbon::parse($schedule->end_time)->format('H:i') }}@endif
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-600 shrink-0 border border-slate-200">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Sepanjang Hari
                                </span>
                                @endif
                            </div>

                            <p class="text-[12px] font-medium text-[#75727C] mb-2 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#E01E2E] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                </svg>
                                <span class="truncate">{{ $schedule->project?->name ?? 'Tanpa Project' }}</span>
                            </p>

                            <div class="pt-2 border-t border-[#F3E5E4] flex items-center text-[12px] text-[#75727C]">
                                <span class="flex items-center gap-1.5 truncate">
                                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span class="truncate">{{ $schedule->location ?: '-' }}</span>
                                </span>
                            </div>
                        </a>
                        @empty
                        <div class="text-center py-10 text-[#75727C]">
                            <p class="text-[13.5px]">Tidak ada agenda jadwal hari ini</p>
                        </div>
                        @endforelse
                    </div>
                </div>

            </div>

            {{-- ======================================================== --}}
            {{-- 4. WORK SCHEDULES (MONTHLY VIEW) — KONSISTEN DENGAN MS   --}}
            {{-- ======================================================== --}}
            <div class="ipnet-card overflow-hidden flex flex-col shadow-sm border border-[#E2E8F0] anim-fade-up anim-delay-5" x-data="engineerMonthlyWorkSchedule()">
                {{-- Calendar Header Bar --}}
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 p-5 pb-4 border-b border-[#E2E8F0] bg-white">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-4 bg-[#8F0A0D] rounded-full inline-block"></span>
                            <h3 class="text-[16px] font-bold text-[#1E293B]">Work Schedules (Monthly View)</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-[#8F0A0D]/10 text-[#8F0A0D] border border-[#8F0A0D]/20">
                                Agenda Bulanan
                            </span>
                        </div>
                        <p class="text-[12px] text-[#64748B] mt-0.5 pl-4">
                            Monitoring jadwal kerja lapangan, siklus Preventive Maintenance (PM), dan penanganan insiden (CM) Anda.
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5 self-start lg:self-center">
                        <div class="flex items-center bg-[#F8FAFC] p-1 rounded-xl border border-slate-200 shadow-2xs">
                            <button type="button" @click="prevMonth()" class="p-1.5 rounded-lg hover:bg-white text-slate-600 hover:text-slate-900 transition cursor-pointer" title="Bulan Sebelumnya">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <span class="px-3 text-[13px] font-bold text-slate-800 min-w-[135px] text-center" x-text="monthYearLabel"></span>
                            <button type="button" @click="nextMonth()" class="p-1.5 rounded-lg hover:bg-white text-slate-600 hover:text-slate-900 transition cursor-pointer" title="Bulan Berikutnya">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </div>

                        <button type="button" @click="goToToday()" class="px-3 py-2 text-xs font-bold text-slate-700 hover:text-[#8F0A0D] bg-[#F8FAFC] hover:bg-red-50 border border-slate-200 hover:border-[#8F0A0D]/30 rounded-xl transition shadow-2xs cursor-pointer">
                            Hari Ini
                        </button>

                        <a href="{{ route('schedules.index') }}" class="px-4 py-2 text-xs font-bold text-white bg-[#8F0A0D] hover:bg-[#73080A] rounded-xl transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                            <span>Buka Work Schedule</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>

                {{-- Toolbar Filter & Legend --}}
                <div class="px-5 py-2.5 bg-[#F8FAFC] border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="flex items-center flex-wrap gap-2">
                        <span class="text-slate-500 font-semibold text-[11px] uppercase tracking-wider mr-1">Filter &amp; Kategori:</span>

                        <button type="button" @click="filterType = 'all'"
                                :class="filterType === 'all' ? 'bg-[#8F0A0D] text-white shadow-2xs font-bold' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200 font-medium'"
                                class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer flex items-center gap-1.5">
                            <span>Semua</span>
                            <span class="opacity-80 font-bold" x-text="'(' + countEvents('all') + ')'"></span>
                        </button>

                        <button type="button" @click="filterType = 'schedule'"
                                :class="filterType === 'schedule' ? 'bg-emerald-600 text-white shadow-2xs font-bold' : 'bg-white text-slate-700 hover:bg-emerald-50/60 border border-slate-200 font-medium'"
                                class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Field Schedules</span>
                            <span class="opacity-80 font-bold" x-text="'(' + countEvents('schedule') + ')'"></span>
                        </button>

                        <button type="button" @click="filterType = 'pm'"
                                :class="filterType === 'pm' ? 'bg-blue-600 text-white shadow-2xs font-bold' : 'bg-white text-slate-700 hover:bg-blue-50/60 border border-slate-200 font-medium'"
                                class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                            <span>Preventive Maintenance</span>
                            <span class="opacity-80 font-bold" x-text="'(' + countEvents('pm') + ')'"></span>
                        </button>

                        <button type="button" @click="filterType = 'cm'"
                                :class="filterType === 'cm' ? 'bg-rose-600 text-white shadow-2xs font-bold' : 'bg-white text-slate-700 hover:bg-rose-50/60 border border-slate-200 font-medium'"
                                class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            <span>Tiket CM</span>
                            <span class="opacity-80 font-bold" x-text="'(' + countEvents('cm') + ')'"></span>
                        </button>
                    </div>

                    <div class="text-[11.5px] text-slate-500 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Klik pada kotak tanggal untuk melihat rincian agenda harian.</span>
                    </div>
                </div>

                {{-- Monthly Calendar Grid --}}
                <div class="p-4 sm:p-5 bg-white">
                    <div class="grid grid-cols-7 gap-2 mb-2 text-center text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                        <div class="py-2 bg-slate-50 rounded-lg border border-slate-100">Senin</div>
                        <div class="py-2 bg-slate-50 rounded-lg border border-slate-100">Selasa</div>
                        <div class="py-2 bg-slate-50 rounded-lg border border-slate-100">Rabu</div>
                        <div class="py-2 bg-slate-50 rounded-lg border border-slate-100">Kamis</div>
                        <div class="py-2 bg-slate-50 rounded-lg border border-slate-100">Jumat</div>
                        <div class="py-2 bg-slate-50 rounded-lg border border-slate-100">Sabtu</div>
                        <div class="py-2 bg-slate-50 rounded-lg border border-slate-100">Minggu</div>
                    </div>

                    <div class="grid grid-cols-7 gap-2">
                        <template x-for="(cell, index) in calendarDays" :key="index">
                            <div class="min-h-[115px] p-2 rounded-xl border transition-all flex flex-col justify-start cursor-pointer"
                                 :class="{
                                     'bg-slate-50/40 border-slate-100/90 text-slate-400': !cell.isCurrentMonth,
                                     'bg-white border-slate-200/90 hover:border-[#8F0A0D]/50 hover:bg-slate-50/30 hover:shadow-2xs': cell.isCurrentMonth && !cell.isToday,
                                     'bg-red-50/20 border-[#8F0A0D]/60 ring-1 ring-[#8F0A0D]/20 shadow-xs': cell.isToday
                                 }"
                                 @click="openDayModal(cell)">
                                <div class="flex items-center justify-end mb-1.5 shrink-0">
                                    <span class="inline-flex items-center justify-center text-[11.5px] font-bold w-6 h-6 rounded-full transition"
                                          :class="{
                                              'bg-[#8F0A0D] text-white shadow-xs': cell.isToday,
                                              'text-slate-800 font-extrabold': cell.isCurrentMonth && !cell.isToday,
                                              'text-slate-300 font-normal': !cell.isCurrentMonth
                                          }"
                                          x-text="cell.date">
                                    </span>
                                </div>

                                <div class="space-y-1 w-full flex-1">
                                    <template x-for="(evt, evtIdx) in cell.events.slice(0, 3)" :key="evt.id">
                                        <div class="px-2 py-1 rounded-md text-[11px] font-semibold truncate flex items-center gap-1.5 transition hover:brightness-95 shadow-2xs border"
                                             :class="{
                                                 'bg-emerald-50 text-emerald-900 border-emerald-200': evt.type === 'schedule',
                                                 'bg-blue-50 text-blue-900 border-blue-200': evt.type === 'pm',
                                                 'bg-rose-50 text-rose-900 border-rose-200': evt.type === 'cm'
                                             }"
                                             :title="evt.title + ' (' + evt.time + ')'"
                                             @click.stop="openDayModal(cell)">
                                            <span class="w-1.5 h-1.5 rounded-full shrink-0"
                                                  :class="{
                                                      'bg-emerald-500': evt.type === 'schedule',
                                                      'bg-blue-500': evt.type === 'pm',
                                                      'bg-rose-500': evt.type === 'cm'
                                                  }"></span>
                                            <span class="truncate" x-text="evt.title"></span>
                                        </div>
                                    </template>

                                    <div x-show="cell.events.length > 3"
                                         class="text-[10px] font-bold text-slate-500 hover:text-[#8F0A0D] px-1 py-0.5 rounded text-left">
                                        +<span x-text="cell.events.length - 3"></span> agenda lainnya
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Modal Detail Agenda Hari Terpilih --}}
                <div x-show="isDayModalOpen"
                     x-cloak
                     class="fixed inset-0 z-50 bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden" @click.away="isDayModalOpen = false">
                        <div class="p-5 pb-3 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                            <div>
                                <p class="text-[#8F0A0D] text-[11px] font-bold uppercase tracking-wider inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#8F0A0D]"></span>
                                    <span>Work Schedules Detail</span>
                                </p>
                                <h4 class="text-[16px] font-bold text-slate-900 mt-0.5" x-text="selectedDayLabel"></h4>
                            </div>
                            <button type="button" @click="isDayModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-200 transition cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="p-5 max-h-[60vh] overflow-y-auto space-y-3">
                            <template x-if="selectedDayEvents.length === 0">
                                <div class="text-center py-8 text-slate-400">
                                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <p class="text-xs font-semibold">Tidak ada jadwal agenda atau penugasan pada tanggal ini.</p>
                                </div>
                            </template>

                            <template x-for="item in selectedDayEvents" :key="item.id">
                                <div class="p-3.5 rounded-xl border transition-all"
                                     :class="{
                                         'bg-emerald-50/50 border-emerald-200': item.type === 'schedule',
                                         'bg-blue-50/50 border-blue-200': item.type === 'pm',
                                         'bg-rose-50/50 border-rose-200': item.type === 'cm'
                                     }">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider mb-1"
                                                  :class="{
                                                      'bg-emerald-100 text-emerald-800': item.type === 'schedule',
                                                      'bg-blue-100 text-blue-800': item.type === 'pm',
                                                      'bg-rose-100 text-rose-800': item.type === 'cm'
                                                  }"
                                                  x-text="item.badge">
                                            </span>
                                            <h5 class="text-[13.5px] font-bold text-slate-900 leading-snug" x-text="item.title"></h5>
                                        </div>
                                        <span class="text-[11px] font-mono font-bold text-slate-600 shrink-0 bg-white px-2 py-0.5 rounded border border-slate-200" x-text="item.time"></span>
                                    </div>

                                    <div class="mt-2.5 pt-2 border-t border-slate-200/60 grid grid-cols-2 gap-2 text-[11.5px] text-slate-600">
                                        <div>
                                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Klien / Proyek</span>
                                            <span class="font-semibold text-slate-800 truncate block" x-text="item.client + ' • ' + item.project"></span>
                                        </div>
                                        <div>
                                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Teknisi / PIC</span>
                                            <span class="font-bold text-[#8F0A0D] truncate block" x-text="item.engineer"></span>
                                        </div>
                                        <div class="col-span-2 flex items-center justify-between pt-1">
                                            <span class="text-slate-500 truncate" x-text="'Lokasi: ' + item.location"></span>
                                            <a :href="item.link" class="text-[#8F0A0D] font-bold hover:underline flex items-center gap-1 text-[11px]">
                                                <span>Buka Detail</span>
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                            <button type="button" @click="isDayModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 text-white font-bold text-xs hover:bg-slate-900 transition cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    function engineerMonthlyWorkSchedule() {
        return {
            currentDate: new Date(),
            filterType: 'all',
            isDayModalOpen: false,
            selectedDayLabel: '',
            selectedDayEvents: [],
            events: @json($calendarEvents ?? []),
            monthNames: [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ],

            get currentYear() {
                return this.currentDate.getFullYear();
            },

            get currentMonth() {
                return this.currentDate.getMonth();
            },

            get monthYearLabel() {
                return this.monthNames[this.currentMonth] + ' ' + this.currentYear;
            },

            prevMonth() {
                this.currentDate = new Date(this.currentYear, this.currentMonth - 1, 1);
            },

            nextMonth() {
                this.currentDate = new Date(this.currentYear, this.currentMonth + 1, 1);
            },

            goToToday() {
                this.currentDate = new Date();
            },

            get deduplicatedEvents() {
                const seen = new Set();
                return (this.events || []).filter(e => {
                    const normTitle = (e.title || '').trim().toLowerCase().replace(/^(pm\s+)+/i, 'pm ');
                    const key = normTitle + '|' + e.date;
                    if (seen.has(key)) return false;
                    seen.add(key);
                    return true;
                });
            },

            countEvents(type) {
                if (type === 'all') return this.deduplicatedEvents.length;
                return this.deduplicatedEvents.filter(e => e.type === type).length;
            },

            get filteredEvents() {
                if (this.filterType === 'all') return this.deduplicatedEvents;
                return this.deduplicatedEvents.filter(e => e.type === this.filterType);
            },

            get calendarDays() {
                const year = this.currentYear;
                const month = this.currentMonth;
                const firstDayOfMonth = new Date(year, month, 1);
                const lastDayOfMonth = new Date(year, month + 1, 0);
                const daysInMonth = lastDayOfMonth.getDate();

                let startDay = (firstDayOfMonth.getDay() + 6) % 7;

                const days = [];
                const today = new Date();
                const todayStr = today.getFullYear() + '-' +
                    String(today.getMonth() + 1).padStart(2, '0') + '-' +
                    String(today.getDate()).padStart(2, '0');

                const prevMonthLastDate = new Date(year, month, 0).getDate();
                for (let i = startDay - 1; i >= 0; i--) {
                    const prevDate = prevMonthLastDate - i;
                    const prevMonthObj = new Date(year, month - 1, prevDate);
                    const dateStr = prevMonthObj.getFullYear() + '-' +
                        String(prevMonthObj.getMonth() + 1).padStart(2, '0') + '-' +
                        String(prevDate).padStart(2, '0');
                    const dayEvents = this.filteredEvents.filter(e => e.date === dateStr);

                    days.push({
                        date: prevDate,
                        fullDate: dateStr,
                        isCurrentMonth: false,
                        isToday: dateStr === todayStr,
                        events: dayEvents
                    });
                }

                for (let d = 1; d <= daysInMonth; d++) {
                    const dateStr = year + '-' +
                        String(month + 1).padStart(2, '0') + '-' +
                        String(d).padStart(2, '0');
                    const dayEvents = this.filteredEvents.filter(e => e.date === dateStr);

                    days.push({
                        date: d,
                        fullDate: dateStr,
                        isCurrentMonth: true,
                        isToday: dateStr === todayStr,
                        events: dayEvents
                    });
                }

                const totalCells = days.length <= 35 ? 35 : 42;
                const remaining = totalCells - days.length;
                for (let n = 1; n <= remaining; n++) {
                    const nextMonthObj = new Date(year, month + 1, n);
                    const dateStr = nextMonthObj.getFullYear() + '-' +
                        String(nextMonthObj.getMonth() + 1).padStart(2, '0') + '-' +
                        String(n).padStart(2, '0');
                    const dayEvents = this.filteredEvents.filter(e => e.date === dateStr);

                    days.push({
                        date: n,
                        fullDate: dateStr,
                        isCurrentMonth: false,
                        isToday: dateStr === todayStr,
                        events: dayEvents
                    });
                }

                return days;
            },

            openDayModal(cell) {
                const parts = cell.fullDate.split('-');
                const dayNum = parseInt(parts[2], 10);
                const monthNum = parseInt(parts[1], 10) - 1;
                const yearNum = parseInt(parts[0], 10);
                this.selectedDayLabel = dayNum + ' ' + this.monthNames[monthNum] + ' ' + yearNum;
                this.selectedDayEvents = cell.events;
                this.isDayModalOpen = true;
            }
        };
    }
</script>
@endsection