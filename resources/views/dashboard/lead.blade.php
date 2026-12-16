@extends('layouts.app')

@section('title', 'Dashboard - PT IP Network Solusindo')

@push('styles')
<style>
    /* ========================================================
       IPNET Official Brand Design System (ipnetsolusindo.com)
       ======================================================== */
    :root {
        --ipnet-primary: #8F0A0D;
        --ipnet-primary-hover: #73080A;
        --ipnet-card-bg: #FFFFFF;
        --ipnet-card-border: #E2E8F0;
        --ipnet-text-main: #1E293B;
    }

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

    .ipnet-card-blush {
        background-color: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .ipnet-card-blush:hover, .ipnet-card:hover {
        border-color: #CBD5E1;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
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
        background-color: #8F0A0D;
        color: #FFFFFF;
        transition: all 0.2s ease;
    }

    .btn-ipnet-primary:hover {
        background-color: #73080A;
        box-shadow: 0 6px 16px rgba(143, 10, 13, 0.3);
        transform: translateY(-1px);
    }

    /* ========================================================
       Smooth Fluid Entrance Animations
       ======================================================== */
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
    .anim-delay-5 { animation-delay: 0.32s !important; }
    .anim-delay-6 { animation-delay: 0.38s !important; }
    .anim-delay-7 { animation-delay: 0.44s !important; }
    .anim-delay-8 { animation-delay: 0.52s !important; }
</style>
@endpush

@section('content')
<div class="flex h-screen overflow-hidden bg-[#F8FAFC] font-sans">
    @include('components.sidebar')
    
    <div class="flex-1 min-w-0 overflow-y-auto">
        @include('components.topbar', ['title' => 'Dashboard'])
        
        <div class="p-4 sm:p-6 lg:p-7 space-y-6 max-w-[1600px] mx-auto animate-fade-in" x-data="leadProjectDelegation()">
            
            {{-- ======================================================== --}}
            {{-- 1. EXECUTIVE HERO BANNER (COMPACT IPNET BRAND PATTERN)   --}}
            {{-- ======================================================== --}}
            <div class="ipnet-hero-banner rounded-2xl px-5 py-4 sm:px-6 sm:py-4.5 text-white shadow-md shadow-red-950/15 relative anim-hero-reveal">
                {{-- Layered Geometric Faceted Red Planes --}}
                <div class="absolute inset-0 pointer-events-none overflow-hidden select-none">
                    <svg class="w-full h-full object-cover" viewBox="0 0 1440 200" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="redGrad1" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#C61828" />
                                <stop offset="100%" stop-color="#9E0E1D" />
                            </linearGradient>
                            <linearGradient id="redGrad2" x1="100%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#B01423" />
                                <stop offset="100%" stop-color="#7A0813" />
                            </linearGradient>
                            <linearGradient id="redGrad3" x1="0%" y1="100%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#940E1B" />
                                <stop offset="100%" stop-color="#5A040C" />
                            </linearGradient>
                            <linearGradient id="redGradHighlight" x1="0%" y1="0%" x2="100%" y2="50%">
                                <stop offset="0%" stop-color="#FFA8B2" stop-opacity="0.20" />
                                <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0" />
                            </linearGradient>
                            <filter id="facetDropShadow" x="-10%" y="-10%" width="130%" height="130%">
                                <feDropShadow dx="-8" dy="10" stdDeviation="14" flood-color="#3A0207" flood-opacity="0.4" />
                            </filter>
                        </defs>

                        <!-- Base Background -->
                        <rect width="1440" height="200" fill="url(#redGrad1)" />

                        <!-- Top-Left Large Diagonal Angled Plane -->
                        <polygon points="0,0 650,0 280,200 0,200" fill="url(#redGrad1)" />

                        <!-- Intersecting Broad Diagonal Facet Strip -->
                        <polygon points="220,0 850,0 1300,200 600,200" fill="url(#redGrad2)" filter="url(#facetDropShadow)" />

                        <!-- Crossing Foreground Diagonal Bright Red Plane -->
                        <polygon points="0,0 520,0 1080,200 480,200" fill="url(#redGrad1)" opacity="0.9" filter="url(#facetDropShadow)" />

                        <!-- Right Edge Deeper Contrast Facet -->
                        <polygon points="780,0 1440,0 1440,200 1100,200" fill="url(#redGrad3)" filter="url(#facetDropShadow)" />

                        <!-- Soft Angular Ambient Highlight Overlays -->
                        <polygon points="0,0 680,0 1120,200 380,200" fill="url(#redGradHighlight)" />
                    </svg>
                </div>

                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="max-w-xl">
                        <div class="inline-flex items-center mb-1.5 px-2.5 py-0.5 text-[10.5px] font-bold text-white bg-white/15 backdrop-blur-md rounded-full border border-white/20 tracking-wider uppercase">
                            <span class="w-1.5 h-1.5 mr-1.5 bg-white rounded-full inline-block"></span>
                            PT IP NETWORK SOLUSINDO &bull; {{ ($isHeadDivision ?? false) ? 'HEAD DIVISION DASHBOARD' : (($isExecutive ?? false) ? 'EXECUTIVE DASHBOARD' : 'DASHBOARD') }}
                        </div>

                        <h1 class="text-[18px] sm:text-[21px] font-extrabold text-white tracking-tight leading-tight">
                            Selamat Datang, {{ auth()->user()->name }}
                        </h1>
                        <p class="mt-0.5 text-[12.5px] text-white/80 leading-relaxed line-clamp-1">
                            @if($isHeadDivision ?? false)
                                Pantau realisasi expenses, durasi proyek, SDM yang terlibat, serta progres reporting proyek PMO dan Managed Service.
                            @elseif($isExecutive ?? false)
                                Pantau ringkasan pipeline sales komersial, perolehan nilai kontrak proyek, dan persetujuan draft.
                            @else
                                Pantau kapasitas tim teknisi, progres instalasi proyek jaringan, dan jadwal operasional lapangan.
                            @endif
                        </p>

                        @php
                            $isDualRoleLead = auth()->user() && (
                                str_contains(strtolower(auth()->user()->email ?? ''), 'novan') ||
                                (auth()->user()->hasRole('BDM') && auth()->user()->hasAnyRole(['Lead Engineer', 'Team Leader Engineering', 'Security Engineer', 'Lead Security', 'Team Leader']))
                            );
                        @endphp
                        @if($isDualRoleLead)
                        <div class="mt-2.5 inline-flex items-center gap-2 p-1.5 px-3 rounded-xl bg-black/25 border border-white/20 backdrop-blur-sm">
                            <span class="text-[11px] font-bold text-white/90">Rangkap Jabatan:</span>
                            <span class="px-2.5 py-0.5 rounded-md bg-white text-[#8F0A0D] text-[11px] font-black shadow-xs">🛡️ Mode Lead Security</span>
                            <a href="{{ route('switch.dashboard.view', 'bdm') }}" class="px-2.5 py-0.5 rounded-md bg-white/20 hover:bg-white text-white hover:text-[#8F0A0D] text-[11px] font-bold transition-all">
                                💼 Beralih ke BDM &rarr;
                            </a>
                        </div>
                        @endif
                    </div>

                    {{-- Quick Action Buttons --}}
                    <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                        @if($isHeadDivision ?? false)
                            <a href="{{ route('head.projects.index', ['tab' => 'pmo']) }}" class="px-3.5 py-2 rounded-xl bg-white text-[#8F0A0D] font-bold text-[12.5px] hover:bg-[#FFF7F6] hover:scale-[1.02] transition-all shadow-sm flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>Reporting PMO</span>
                            </a>
                            <a href="{{ route('head.projects.index', ['tab' => 'ms']) }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 hover:scale-[1.02] border border-white/25 text-white font-bold text-[12.5px] transition-all flex items-center gap-1.5 backdrop-blur-sm">
                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                                <span>Reporting Managed Service</span>
                            </a>
                            <a href="{{ route('schedules.index') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 hover:scale-[1.02] border border-white/25 text-white font-bold text-[12.5px] transition-all flex items-center gap-1.5 backdrop-blur-sm">
                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span>Jadwal Kerja</span>
                            </a>
                        @elseif($isExecutive ?? false)
                            @if(isset($pendingDraftApprovals) && $pendingDraftApprovals->count() > 0)
                                <a href="{{ route('projects.index', ['status' => 'Draft']) }}" class="px-3.5 py-2 rounded-xl bg-white text-[#8F0A0D] font-bold text-[12.5px] hover:bg-[#FFF7F6] hover:scale-[1.02] transition-all shadow-sm flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-red-600 animate-pulse"></span>
                                    <span>Persetujuan Draft</span>
                                    <span class="px-1.5 py-0.2 bg-[#8F0A0D] text-white text-[10px] rounded-full font-black ml-1">{{ $pendingDraftApprovals->count() }}</span>
                                </a>
                            @endif
                            <a href="{{ route('acquire.index') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 hover:scale-[1.02] border border-white/25 text-white font-bold text-[12.5px] transition-all flex items-center gap-1.5 backdrop-blur-sm">
                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.651V9.35"/>
                                </svg>
                                <span>Peluang & Pipeline</span>
                            </a>
                            <a href="{{ route('schedules.index') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 hover:scale-[1.02] border border-white/25 text-white font-bold text-[12.5px] transition-all flex items-center gap-1.5 backdrop-blur-sm">
                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span>Jadwal Kerja</span>
                            </a>
                        @else
                            <a href="#proyek-lead-section" class="px-3.5 py-2 rounded-xl bg-white text-[#8F0A0D] font-bold text-[12.5px] hover:bg-[#FFF7F6] hover:scale-[1.02] transition-all shadow-sm flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                </svg>
                                <span>Delegasi Tim Proyek</span>
                            </a>
                            <a href="{{ route('tasks.index') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 hover:scale-[1.02] border border-white/25 text-white font-bold text-[12.5px] transition-all flex items-center gap-1.5 backdrop-blur-sm">
                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                </svg>
                                <span>Pantau Progres Tim</span>
                            </a>
                            <a href="{{ route('schedules.index') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 hover:scale-[1.02] border border-white/25 text-white font-bold text-[12.5px] transition-all flex items-center gap-1.5 backdrop-blur-sm">
                                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span>Jadwal Kerja</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ======================================================== --}}
            {{-- 1.5 PERMOHONAN PERSETUJUAN DRAFT DARI SALES (DUAL SIGN-OFF) --}}
            {{-- ======================================================== --}}
            @if(isset($pendingDraftApprovals) && $pendingDraftApprovals->count() > 0)
                <div class="rounded-2xl p-5 border border-slate-200 bg-white shadow-2xs space-y-3.5 anim-fade-up">
                    <div class="flex items-center justify-between flex-wrap gap-2 pb-2 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <span class="relative flex h-2.5 w-2.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#8F0A0D]"></span>
                            </span>
                            <h3 class="text-[14px] font-bold text-slate-900 flex items-center gap-2">
                                <span>Permohonan Persetujuan Draft Proyek dari Sales</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#8F0A0D] text-white shadow-xs">
                                    {{ $pendingDraftApprovals->count() }} Menunggu Persetujuan Anda
                                </span>
                            </h3>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 pt-1">
                        @foreach($pendingDraftApprovals as $pProj)
                            @php
                                $hd = is_array($pProj->handover_data) ? $pProj->handover_data : [];
                                $dApp = $hd['draft_approvals'] ?? [];
                                $isHeadWaiting = !empty($dApp['head']['assigned']) && empty($dApp['head']['approved']);
                                $isDirWaiting = !empty($dApp['director']['assigned']) && empty($dApp['director']['approved']);
                                $salesNotes = $dApp['head']['sales_notes'] ?? ($dApp['director']['sales_notes'] ?? null);
                            @endphp
                            <div class="p-4 bg-white rounded-xl border border-gray-200 shadow-2xs hover:border-red-400 transition flex flex-col justify-between space-y-3">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-[10.5px] font-bold px-2 py-0.5 rounded-md {{ $isHeadWaiting ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-red-50 text-[#8F0A0D] border border-red-200' }}">
                                            {{ $isHeadWaiting ? 'Review Teknis (Head Divisi)' : 'Persetujuan Direktur' }}
                                        </span>
                                        <span class="text-[10.5px] font-semibold text-gray-500 truncate max-w-[140px]">
                                            Sales: {{ $pProj->sales_name ?: ($pProj->creator ? $pProj->creator->name : 'Sales') }}
                                        </span>
                                    </div>
                                    <h4 class="text-[13.5px] font-extrabold text-gray-900 leading-snug line-clamp-1">{{ $pProj->name }}</h4>
                                    <div class="text-[11.5px] text-gray-500 flex items-center gap-1.5">
                                        <span>Klien:</span>
                                        <span class="font-bold text-gray-800 truncate">{{ $pProj->client ?: '-' }}</span>
                                    </div>
                                    @if($pProj->contract_value)
                                        <div class="text-[11.5px] text-[#8F0A0D] font-black">
                                            {{ \App\Helpers\CurrencyHelper::formatRupiah($pProj->contract_value) }}
                                        </div>
                                    @endif
                                    @if($salesNotes)
                                        <div class="text-[11px] text-gray-600 bg-gray-50 p-2 rounded-lg border border-gray-100 italic line-clamp-2">
                                            "{{ $salesNotes }}"
                                        </div>
                                    @endif
                                </div>
                                <a href="{{ route('projects.show', $pProj->id) }}" class="inline-flex items-center justify-center gap-1.5 w-full py-2 px-3.5 rounded-xl text-xs font-bold text-white btn-ipnet-primary transition shadow-2xs hover:scale-[1.01]">
                                    <span>Review & Setujui Sekarang</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($isHeadDivision ?? false)
                {{-- ======================================================== --}}
                {{-- KONTEN HEAD DIVISION (SUSANTO): 4 PILAR + REPORTING PMO & MS --}}
                {{-- ======================================================== --}}
                <div class="anim-fade-up anim-delay-1 space-y-5">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                                <span class="ipnet-badge-dot"></span> RINGKASAN DELIVERY &amp; OPERATION
                            </p>
                            <h2 class="text-[18px] font-bold text-[#292929] tracking-tight">Executive Delivery &amp; Operation Overview</h2>
                        </div>
                        <a href="{{ route('head.projects.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:border-[#8F0A0D] text-xs font-bold text-[#8F0A0D] shadow-2xs transition">
                            <span>Buka Halaman Reporting Lengkap</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>

                    {{-- 4 KPI CARDS (DI-HIDE SESUAI INSTRUKSI HEAD DIVISION) --}}
                    @if(false)
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        {{-- 1. Total Expenditure / Expenses --}}
                        <div class="ipnet-metric-card border-l-4 border-l-[#8F0A0D] flex flex-col justify-between space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Expenditure</span>
                                <div class="w-8 h-8 rounded-full bg-red-50 text-[#8F0A0D] flex items-center justify-center border border-red-100">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                            </div>
                            <div class="text-2xl font-black text-slate-900 tracking-tight">
                                Rp {{ number_format($totalExpenses ?? 0, 0, ',', '.') }}
                            </div>
                            <div class="text-[11.5px] text-slate-500 flex items-center justify-between gap-2 pt-1 border-t border-slate-100">
                                <span>Serapan Anggaran PMO</span>
                                <span class="font-extrabold text-slate-800">{{ $budgetAbsorptionPct ?? 0 }}% Terpakai</span>
                            </div>
                        </div>

                        {{-- 2. Durasi Project --}}
                        <div class="ipnet-metric-card border-l-4 border-l-slate-700 flex flex-col justify-between space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Durasi Project</span>
                                <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center border border-slate-200">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                            </div>
                            <div class="flex items-baseline gap-2 flex-wrap">
                                <span class="text-2xl font-black text-slate-900">{{ $avgProjectDays ?? 0 }}</span>
                                <span class="text-xs font-bold text-slate-500">Hari Rata-rata (PMO)</span>
                            </div>
                            <div class="text-[11px] text-slate-600 space-y-0.5 pt-1 border-t border-slate-100">
                                <div class="flex items-center justify-between">
                                    <span>On-Track: <strong class="text-emerald-700">{{ $pmoOnTrackCount ?? 0 }}</strong> &bull; Selesai: <strong class="text-blue-700">{{ $pmoCompletedCount ?? 0 }}</strong></span>
                                    <span class="{{ ($pmoDelayedCount ?? 0) > 0 ? 'text-[#8F0A0D] font-bold' : 'text-slate-500' }}">Delayed: {{ $pmoDelayedCount ?? 0 }}</span>
                                </div>
                                @if(!empty($nearestDeadlinePmo))
                                    <div class="text-[10.5px] text-slate-500 truncate" title="{{ $nearestDeadlinePmo['project']->name ?? '' }}">
                                        Terdekat: <strong>{{ $nearestDeadlinePmo['deadline_formatted'] ?? '-' }}</strong> ({{ Str::limit($nearestDeadlinePmo['project']->name ?? '-', 24) }})
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- 3. SDM yang Ikut --}}
                        <div class="ipnet-metric-card border-l-4 border-l-emerald-600 flex flex-col justify-between space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Resources</span>
                                <div class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-700 flex items-center justify-center border border-emerald-200">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </div>
                            </div>
                            <div class="flex items-baseline gap-2">
                                <span class="text-2xl font-black text-slate-900">{{ ($allSdmNames ?? collect())->count() }}</span>
                                <span class="text-xs font-bold text-slate-500">Personil Terlibat</span>
                            </div>
                            <div class="text-[11px] text-slate-600 space-y-0.5 pt-1 border-t border-slate-100">
                                <div class="flex items-center justify-between">
                                    <span>PMO Implementasi: <strong class="text-blue-700">{{ $pmoSdmCount ?? 0 }} SDM</strong></span>
                                    <span>MS: <strong class="text-emerald-700">{{ $msSdmCount ?? 0 }} SDM</strong></span>
                                </div>
                                <div class="text-[10.5px] text-slate-500 truncate" title="{{ ($allSdmNames ?? collect())->implode(', ') }}">
                                    {{ ($allSdmNames ?? collect())->isNotEmpty() ? ($allSdmNames->take(3)->implode(', ') . ($allSdmNames->count() > 3 ? '...' : '')) : 'Belum ada penugasan SDM' }}
                                </div>
                            </div>
                        </div>

                        {{-- 4. Progress & View Detail Reporting --}}
                        <div class="ipnet-metric-card border-l-4 border-l-blue-600 flex flex-col justify-between space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Progress Reporting</span>
                                <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-700 flex items-center justify-center border border-blue-200">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                            </div>
                            <div class="flex items-baseline justify-between gap-2">
                                <div>
                                    <span class="text-2xl font-black text-slate-900">{{ $pmoAvgProgress ?? 0 }}%</span>
                                    <span class="text-[11px] font-bold text-blue-700 ml-1">PMO</span>
                                </div>
                                <div>
                                    <span class="text-lg font-black text-emerald-700">{{ $msAvgPmProgress ?? 0 }}%</span>
                                    <span class="text-[10.5px] font-bold text-emerald-600 ml-0.5">PM MS</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100 text-[11px]">
                                <span class="text-slate-500">{{ $pmoCompletedTasks ?? 0 }}/{{ $pmoTotalTasks ?? 0 }} Tasks &bull; SLA {{ $msAvgSlaCompliance ?? 100 }}%</span>
                                <a href="{{ route('head.projects.index') }}" class="font-extrabold text-[#8F0A0D] hover:underline shrink-0">View Detail &rarr;</a>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- CHARTS & RINGKASAN EKSEKUTIF HEAD DIVISION --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        {{-- Chart 1: PMO Project Progress & Delivery Status --}}
                        <div class="ipnet-card p-5 flex flex-col justify-between space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-[10.5px] font-bold text-[#8F0A0D] uppercase tracking-wider">Implementasi PMO</p>
                                    <h3 class="text-[15px] font-bold text-[#1E293B] tracking-tight">PMO Project Progress &amp; Delivery Status</h3>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">On-Track: {{ $pmoOnTrackCount ?? 0 }}</span>
                                    @if(($pmoAtRiskCount ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200">At-Risk: {{ $pmoAtRiskCount }}</span>
                                    @endif
                                    @if(($pmoDelayedCount ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200">Delayed: {{ $pmoDelayedCount }}</span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">Completed: {{ $pmoCompletedCount ?? 0 }}</span>
                                </div>
                            </div>
                            <div class="relative h-[230px] w-full">
                                @if(!empty($pmoChartItems))
                                    <canvas id="headPmoProgressChart"></canvas>
                                @else
                                    <div class="h-full flex items-center justify-center text-xs text-slate-400">Belum ada data proyek PMO untuk ditampilkan.</div>
                                @endif
                            </div>
                        </div>

                        {{-- Chart 2: Managed Service Performance (PM & SLA Compliance) --}}
                        <div class="ipnet-card p-5 flex flex-col justify-between space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-[10.5px] font-bold text-emerald-700 uppercase tracking-wider">Managed Service</p>
                                    <h3 class="text-[15px] font-bold text-[#1E293B] tracking-tight">Managed Service Performance (PM &amp; SLA Compliance)</h3>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Avg PM: {{ $msAvgPmProgress ?? 0 }}%</span>
                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">SLA: {{ $msAvgSlaCompliance ?? 100 }}%</span>
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">Tiket Aktif: {{ $msActiveTicketsTotal ?? 0 }}</span>
                                </div>
                            </div>
                            <div class="relative h-[230px] w-full">
                                @if(!empty($msChartItems))
                                    <canvas id="headMsPerfChart"></canvas>
                                @else
                                    <div class="h-full flex items-center justify-center text-xs text-slate-400">Belum ada kontrak Managed Service untuk ditampilkan.</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        {{-- Chart 3: Resource Allocation & Workload --}}
                        <div class="ipnet-card p-5 flex flex-col justify-between space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-[10.5px] font-bold text-[#64748B] uppercase tracking-wider">Kapasitas Tim</p>
                                    <h3 class="text-[15px] font-bold text-[#1E293B] tracking-tight">Resource Allocation &amp; Workload</h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Keterlibatan proyek aktif seluruh Engineer (Network &amp; Security), Lead, PM &amp; Managed Service</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <div class="flex gap-1 bg-[#F1F5F9] p-1 rounded-xl border border-[#E2E8F0]">
                                        <button type="button" onclick="setHeadResourcePeriod('week')" id="headResPeriodWeek"
                                                class="text-[10.5px] font-bold px-2.5 py-1 rounded-lg transition cursor-pointer"
                                                style="background:transparent; color:#64748B;">
                                            Mingguan
                                        </button>
                                        <button type="button" onclick="setHeadResourcePeriod('month')" id="headResPeriodMonth"
                                                class="text-[10.5px] font-bold px-2.5 py-1 rounded-lg transition cursor-pointer shadow-xs"
                                                style="background:linear-gradient(135deg, #B91C1C 0%, #8F0A0D 60%, #750608 100%); color:#FFFFFF;">
                                            Bulanan
                                        </button>
                                        <button type="button" onclick="setHeadResourcePeriod('all')" id="headResPeriodAll"
                                                class="text-[10.5px] font-bold px-2.5 py-1 rounded-lg transition cursor-pointer"
                                                style="background:transparent; color:#64748B;">
                                            Semua
                                        </button>
                                    </div>
                                    <span id="headResourceCountBadge" class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold shrink-0">
                                        {{ $totalResourcesCount ?? count($resourceWorkload ?? []) }} Resources
                                    </span>
                                </div>
                            </div>
                            <div class="w-full max-h-[320px] overflow-y-auto pr-1">
                                @if(!empty($resourceWorkload))
                                    <div id="headResourceChartWrap" class="relative w-full" style="height: {{ max(230, count($resourceWorkload) * 28) }}px;">
                                        <canvas id="headResourceChart"></canvas>
                                    </div>
                                @else
                                    <div class="h-[230px] flex items-center justify-center text-xs text-slate-400">Belum ada data alokasi resources.</div>
                                @endif
                            </div>
                        </div>

                        {{-- Widget 4: Upcoming Project Deadlines --}}
                        <div class="ipnet-card p-5 flex flex-col justify-between space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-[10.5px] font-bold text-amber-700 uppercase tracking-wider">Jadwal &amp; Prioritas</p>
                                    <h3 class="text-[15px] font-bold text-[#1E293B] tracking-tight">Upcoming Project Deadlines</h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5">5 proyek dengan tenggat waktu terdekat</p>
                                </div>
                                <a href="{{ route('head.projects.index') }}" class="text-[11px] font-bold text-[#8F0A0D] hover:underline shrink-0">
                                    Semua Proyek &rarr;
                                </a>
                            </div>
                            <div class="space-y-2 flex-1 flex flex-col justify-center">
                                @forelse($upcomingDeadlines ?? [] as $dl)
                                    @php
                                        $dRem = (int) ($dl['days_remaining'] ?? 0);
                                        $dBadge = $dRem < 0
                                            ? 'bg-rose-50 text-rose-700 border-rose-200'
                                            : ($dRem <= 14 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                                        $dLabel = $dRem < 0 ? ('Terlambat ' . abs($dRem) . ' Hari') : ($dRem . ' Hari Sisa');
                                    @endphp
                                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold {{ ($dl['category'] ?? '') === 'PMO' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                                    {{ $dl['category'] ?? 'PMO' }}
                                                </span>
                                                <span class="text-xs font-bold text-[#1E293B] truncate" title="{{ $dl['name'] ?? '' }}">
                                                    {{ $dl['name'] ?? '-' }}
                                                </span>
                                            </div>
                                            <div class="text-[10.5px] text-slate-500 mt-0.5 truncate">
                                                {{ $dl['client'] ?? '-' }} &bull; Deadline: <strong class="text-slate-700">{{ $dl['deadline'] ?? '-' }}</strong>
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0 space-y-0.5">
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $dBadge }}">{{ $dLabel }}</span>
                                            <div class="text-[10px] font-bold text-slate-600">{{ number_format($dl['progress'] ?? 0, 1) }}%</div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="py-10 text-center text-xs text-slate-400">
                                        Belum ada proyek aktif dengan tanggal deadline terdaftar.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    @include('head_division.partials.reporting_sections', ['defaultTab' => 'all', 'maxRows' => 5, 'isDashboardPreview' => true])
                </div>

            @elseif($isExecutive ?? false)
                {{-- ======================================================== --}}
                {{-- KONTEN EKSEKUTIF (HARIYADI & SUSANTO): HANYA KONEK KE SALES --}}
                {{-- ======================================================== --}}

                {{-- 5 SUMMARY EXECUTIVE SALES METRIC CARDS --}}
                <div class="anim-fade-up anim-delay-1">
                    <div class="flex items-center justify-between mb-3.5">
                        <div>
                            <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                                <span class="ipnet-badge-dot"></span> RINGKASAN SALES & PIPELINE
                            </p>
                            <h2 class="text-[18px] font-bold text-[#292929] tracking-tight">Performa Nilai Proyek & Pipeline Komersial</h2>
                        </div>
                        <span class="text-xs font-semibold text-slate-500 bg-white px-3 py-1.5 rounded-xl border border-slate-200">
                            Periode Tahun {{ $selectedYear ?? date('Y') }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                        
                        {{-- 1. Total Nilai Project --}}
                        <div class="ipnet-metric-card border-l-4 border-l-[#8F0A0D] flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Total Nilai Project</span>
                                    <div class="w-7 h-7 rounded-lg bg-red-50 text-[#8F0A0D] flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                    </div>
                                </div>
                                <div class="text-[20px] xl:text-[22px] font-black text-[#1E293B] tracking-tight truncate" title="{{ \App\Helpers\CurrencyHelper::formatRupiah($totalProjectValue ?? 0) }}">
                                    {{ \App\Helpers\CurrencyHelper::formatCompact($totalProjectValue ?? 0) }}
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#64748B] mt-2.5 pt-2 border-t border-slate-100 font-medium">
                                <span>Seluruh Portofolio</span>
                                <span class="font-bold text-slate-800">{{ $totalProjectCount ?? 0 }} <span class="text-[10px] font-normal text-slate-400">items</span></span>
                            </div>
                        </div>

                        {{-- 2. Total Opportunity Pipeline --}}
                        <div class="ipnet-metric-card border-l-4 border-l-[#8F0A0D] flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Total Peluang</span>
                                    <div class="w-7 h-7 rounded-lg bg-red-50 text-[#8F0A0D] flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.516 0c.85.493 1.508 1.333 1.508 2.316V18"/>
                                        </svg>
                                    </div>
                                </div>
                                <div class="text-[20px] xl:text-[22px] font-black text-[#1E293B] tracking-tight truncate" title="{{ \App\Helpers\CurrencyHelper::formatRupiah($totalOppValue ?? 0) }}">
                                    {{ \App\Helpers\CurrencyHelper::formatCompact($totalOppValue ?? 0) }}
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#64748B] mt-2.5 pt-2 border-t border-slate-100 font-medium">
                                <span>Pipeline Aktif</span>
                                <span class="font-bold text-slate-800">{{ $totalOppCount ?? 0 }} <span class="text-[10px] font-normal text-slate-400">prospek</span></span>
                            </div>
                        </div>

                        {{-- 3. Total In Progress --}}
                        <div class="ipnet-metric-card border-l-4 border-l-[#8F0A0D] flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">In Progress</span>
                                    <div class="w-7 h-7 rounded-lg bg-red-50 text-[#8F0A0D] flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                                        </svg>
                                    </div>
                                </div>
                                <div class="text-[20px] xl:text-[22px] font-black text-[#1E293B] tracking-tight truncate" title="{{ \App\Helpers\CurrencyHelper::formatRupiah($totalInProgressValue ?? 0) }}">
                                    {{ \App\Helpers\CurrencyHelper::formatCompact($totalInProgressValue ?? 0) }}
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#64748B] mt-2.5 pt-2 border-t border-slate-100 font-medium">
                                <span>Sedang Berjalan</span>
                                <span class="font-bold text-slate-800">{{ $totalInProgressCount ?? 0 }} <span class="text-[10px] font-normal text-slate-400">deals</span></span>
                            </div>
                        </div>

                        {{-- 4. Total Closed Won --}}
                        <div class="ipnet-metric-card border-l-4 border-l-[#8F0A0D] flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Closed Won</span>
                                    <div class="w-7 h-7 rounded-lg bg-red-50 text-[#8F0A0D] flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                </div>
                                <div class="text-[20px] xl:text-[22px] font-black text-[#1E293B] tracking-tight truncate" title="{{ \App\Helpers\CurrencyHelper::formatRupiah($totalCompleteValue ?? 0) }}">
                                    {{ \App\Helpers\CurrencyHelper::formatCompact($totalCompleteValue ?? 0) }}
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#64748B] mt-2.5 pt-2 border-t border-slate-100 font-medium">
                                <span>Kontrak Terkunci</span>
                                <span class="font-bold text-slate-800">{{ $totalCompleteCount ?? 0 }} <span class="text-[10px] font-normal text-slate-400">deals</span></span>
                            </div>
                        </div>

                        {{-- 5. Win Rate / Rasio Closing --}}
                        <div class="ipnet-metric-card border-l-4 border-l-[#8F0A0D] flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Win Rate</span>
                                    <div class="w-7 h-7 rounded-lg bg-red-50 text-[#8F0A0D] flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5M9 11.25v1.5M12 9v3.75m3-6v6"/>
                                        </svg>
                                    </div>
                                </div>
                                <div class="text-[20px] xl:text-[22px] font-black text-[#1E293B] tracking-tight">
                                    {{ $winRate ?? 0 }}%
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-[#64748B] mt-2.5 pt-2 border-t border-slate-100 font-medium">
                                <span>Efektivitas Sales</span>
                                <span class="font-bold text-slate-800">Konversi Deals</span>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- PORTOFOLIO SALES: PROYEK & PELUANG KOMERSIAL TERKINI --}}
                <div class="anim-fade-up anim-delay-2">
                    
                    {{-- Proyek Komersial Terkini --}}
                    <div class="ipnet-card p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#E2E8F0]">
                                <div>
                                    <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                                        <span class="ipnet-badge-dot"></span> PORTOFOLIO SALES
                                    </p>
                                    <h3 class="text-[16px] font-bold text-[#292929]">Proyek &amp; Peluang Komersial Terkini</h3>
                                </div>
                                <a href="{{ route('projects.index') }}" class="text-xs font-bold text-[#8F0A0D] hover:underline">Lihat Semua &rarr;</a>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                            <th class="pb-2.5">Proyek &amp; Klien</th>
                                            <th class="pb-2.5">PIC Sales</th>
                                            <th class="pb-2.5">Nilai Kontrak</th>
                                            <th class="pb-2.5">Status</th>
                                            <th class="pb-2.5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse(($priorityDeals ?? []) as $deal)
                                            <tr class="hover:bg-slate-50/80 transition">
                                                <td class="py-3 pr-2">
                                                    <div class="font-extrabold text-slate-900 text-[12.5px] line-clamp-1">{{ $deal->name }}</div>
                                                    <div class="text-[11px] text-slate-500 font-medium">{{ $deal->client ?: '-' }}</div>
                                                </td>
                                                <td class="py-3 px-2 font-semibold text-slate-700 whitespace-nowrap">
                                                    {{ $deal->sales_name ?: ($deal->creator ? $deal->creator->name : 'Sales Team') }}
                                                </td>
                                                <td class="py-3 px-2 font-black text-[#8F0A0D] whitespace-nowrap">
                                                    {{ $deal->contract_value ? \App\Helpers\CurrencyHelper::formatRupiah($deal->contract_value) : '-' }}
                                                </td>
                                                <td class="py-3 px-2 whitespace-nowrap">
                                                    @php
                                                        $st = strtolower($deal->status ?: 'Draft');
                                                        $sst = $deal->sales_stage ?? '';
                                                        $isWon = ($sst === 'Closed Won') || in_array($st, ['completed', 'finished', 'closed', 'selesai']);
                                                        $isLost = ($sst === 'Closed Lost') || in_array($st, ['cancelled', 'lost', 'batal']);
                                                        $isProg = in_array($st, ['on progress', 'in progress']) || in_array($sst, ['Contract / PO / SPK', 'Negotiation']);
                                                    @endphp
                                                    <span class="px-2 py-0.5 rounded-md text-[10.5px] font-bold {{ $isWon ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($isLost ? 'bg-rose-50 text-rose-700 border border-rose-200' : ($isProg ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-700 border border-slate-200')) }}">
                                                        {{ $deal->sales_stage ?: $deal->status }}
                                                    </span>
                                                </td>
                                                <td class="py-3 pl-2 text-right whitespace-nowrap">
                                                    <a href="{{ route('projects.show', $deal->id) }}" class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-[#8F0A0D] bg-red-50 hover:bg-red-100 border border-red-200 transition inline-block">
                                                        Detail &rarr;
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="py-6 text-center text-slate-400">Belum ada proyek komersial terdaftar.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>

            @else
                {{-- ======================================================== --}}
                {{-- KONTEN TEAM LEADER TEKNIKAL (NUGRAHA, IGNATIUS, DORIS, DLL) --}}
                {{-- ======================================================== --}}

                {{-- 2. METRIC SUMMARY CARDS --}}
                <div class="anim-fade-up anim-delay-1">
                    <div class="flex items-center justify-between mb-3.5">
                        <div>
                            <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                                <span class="ipnet-badge-dot"></span> RINGKASAN OPERASIONAL
                            </p>
                            <h2 class="text-[18px] font-bold text-[#292929] tracking-tight">Status & Distribusi Penugasan</h2>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
                        {{-- Metric 1: Total Proyek --}}
                        <a href="{{ route('projects.index') }}" class="ipnet-metric-card group block anim-fade-up anim-delay-1">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Total Proyek</span>
                                <div class="w-7 h-7 rounded-lg bg-[#8F0A0D]/10 text-[#8F0A0D] flex items-center justify-center group-hover:bg-[#8F0A0D] group-hover:text-white transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="text-[22px] font-extrabold text-[#292929] tracking-tight">{{ $projectsCount ?? 0 }}</div>
                            <p class="text-[11px] text-[#75727C] mt-0.5">Portofolio aktif</p>
                        </a>

                        {{-- Metric 2: Total Tugas --}}
                        <a href="{{ route('tasks.index') }}" class="ipnet-metric-card group block anim-fade-up anim-delay-2">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Total Tugas</span>
                                <div class="w-7 h-7 rounded-lg bg-blue-500/10 text-blue-600 flex items-center justify-center group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="text-[22px] font-extrabold text-[#292929] tracking-tight">{{ $tasksCount ?? 0 }}</div>
                            <p class="text-[11px] text-[#75727C] mt-0.5">Seluruh kegiatan</p>
                        </a>

                        {{-- Metric 3: Ditugaskan --}}
                        <a href="{{ route('tasks.index') }}" class="ipnet-metric-card group block anim-fade-up anim-delay-3">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Ditugaskan</span>
                                <div class="w-7 h-7 rounded-lg bg-purple-500/10 text-purple-600 flex items-center justify-center group-hover:bg-purple-600 group-hover:text-white transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <circle cx="12" cy="12" r="9"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="text-[22px] font-extrabold text-[#292929] tracking-tight">{{ $tasksAssigned ?? 0 }}</div>
                            <p class="text-[11px] text-[#75727C] mt-0.5">Menunggu respon</p>
                        </a>

                        {{-- Metric 4: Dalam Proses --}}
                        <a href="{{ route('tasks.index') }}" class="ipnet-metric-card group block anim-fade-up anim-delay-4">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Dalam Proses</span>
                                <div class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-600 flex items-center justify-center group-hover:bg-amber-600 group-hover:text-white transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="text-[22px] font-extrabold text-[#292929] tracking-tight">{{ $tasksInProgress ?? 0 }}</div>
                            <p class="text-[11px] text-amber-600 font-semibold mt-0.5">Sedang berjalan</p>
                        </a>

                        {{-- Metric 5: Selesai --}}
                        <a href="{{ route('tasks.index') }}" class="ipnet-metric-card group block anim-fade-up anim-delay-5">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Selesai</span>
                                <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="text-[22px] font-extrabold text-emerald-600 tracking-tight">{{ $tasksCompleted ?? 0 }}</div>
                            <p class="text-[11px] text-[#75727C] mt-0.5">Tuntas diverifikasi</p>
                        </a>

                        {{-- Metric 6: Tenggat Waktu --}}
                        <a href="{{ route('tasks.index') }}" class="ipnet-metric-card group block anim-fade-up anim-delay-6">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-bold text-[#75727C] uppercase tracking-wider">Tenggat Waktu</span>
                                <div class="w-7 h-7 rounded-lg bg-rose-500/10 text-rose-600 flex items-center justify-center group-hover:bg-rose-600 group-hover:text-white transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="text-[20px] font-extrabold text-[#8F0A0D] tracking-tight truncate">
                                {{ ($upcomingDeadline ?? false) ? $upcomingDeadline->deadline->format('d M') : '-' }}
                            </div>
                            <p class="text-[11px] text-[#75727C] mt-0.5 truncate">
                                {{ ($overdueTasksCount ?? 0) > 0 ? $overdueTasksCount . ' tugas terlewat' : 'Jadwal terdekat' }}
                            </p>
                        </a>
                    </div>
                </div>

                {{-- 3. WORKLOAD LOAD CHART PERSONIL LAPANGAN --}}
                <div class="ipnet-card p-5 sm:p-6 anim-fade-up anim-delay-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5 pb-4 border-b border-[#E2E8F0]">
                        <div>
                            <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                                <span class="ipnet-badge-dot"></span> MANAJEMEN PERSONIL
                            </p>
                            <h3 class="text-[18px] font-bold text-[#292929] tracking-tight">
                                Beban & Kapasitas Penugasan Personil
                            </h3>
                            <p class="text-[12.5px] text-[#75727C] mt-0.5">
                                Pantau perbandingan tugas aktif dan tugas selesai untuk keseimbangan distribusi tim (tidak termasuk Day Off &amp; Meeting)
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            @if($canFilterTeams ?? false)
                            <div class="relative">
                                <select id="engTeamFilter" onchange="filterEngineerTeam(this.value)" 
                                        class="text-[12px] font-semibold px-3 py-2 rounded-xl border border-[#CBD5E1] bg-white text-[#1E293B] outline-none hover:border-[#8F0A0D] transition cursor-pointer shadow-xs">
                                    <option value="Maintenance" {{ ($defaultTeamFilter ?? '') === 'Maintenance' ? 'selected' : '' }}>Tim Maintenance & Helpdesk</option>
                                    <option value="All" {{ ($defaultTeamFilter ?? '') === 'All' ? 'selected' : '' }}>Semua Tim (Lintas Divisi)</option>
                                    <option value="Network" {{ ($defaultTeamFilter ?? '') === 'Network' ? 'selected' : '' }}>Divisi Network</option>
                                    <option value="Security" {{ ($defaultTeamFilter ?? '') === 'Security' ? 'selected' : '' }}>Divisi Security</option>
                                </select>
                            </div>
                            @endif

                            {{-- Period Switcher --}}
                            <div class="flex gap-1 bg-[#F1F5F9] p-1 rounded-xl border border-[#E2E8F0]">
                                <button onclick="setEngineerPeriod('week')" 
                                         class="text-[11.5px] font-bold px-3 py-1.5 rounded-lg transition cursor-pointer" 
                                         id="engPeriodWeek"
                                         style="background:transparent; color:#64748B;">
                                    Minggu Ini
                                </button>
                                <button onclick="setEngineerPeriod('month')" 
                                         class="text-[11.5px] font-bold px-3 py-1.5 rounded-lg transition cursor-pointer shadow-xs" 
                                         id="engPeriodMonth"
                                         style="background:linear-gradient(135deg, #B91C1C 0%, #8F0A0D 60%, #750608 100%); color:#FFFFFF;">
                                    Bulan Ini
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="w-full overflow-x-auto">
                        <div style="height: 270px; min-width: 340px;">
                            <canvas id="engineerLoadChart"></canvas>
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-center items-center gap-6 mt-4 pt-3 border-t border-[#F1F5F9] text-[12px] text-[#64748B]">
                        <span class="flex items-center gap-2">
                            <span class="w-3.5 h-3.5 rounded-sm" style="background: linear-gradient(135deg, #D31A2C 0%, #8C0B17 100%);"></span>
                            <span class="font-semibold text-[#1E293B]">Tugas & Kegiatan Aktif</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="w-3.5 h-3.5 rounded-sm" style="background: linear-gradient(135deg, #34D399 0%, #059669 100%);"></span>
                            <span class="font-semibold text-[#1E293B]">Tugas Selesai</span>
                        </span>
                    </div>
                </div>

                {{-- ======================================================== --}}
                {{-- 3.5 DAFTAR PROYEK MASUK DARI PMO & PENUGASAN TIM TEKNIS --}}
                {{-- ======================================================== --}}
                <div id="proyek-lead-section" class="ipnet-card p-5 sm:p-6 space-y-4 anim-fade-up anim-delay-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-[#E2E8F0]">
                        <div>
                            <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                                <span class="ipnet-badge-dot"></span> DISTRIBUSI TIM PROYEK
                            </p>
                            <h3 class="text-[18px] font-bold text-[#1E293B] tracking-tight">
                                Daftar Proyek Masuk &amp; Penugasan Personil
                            </h3>
                            <p class="text-[12.5px] text-[#64748B] mt-0.5">
                                Proyek resmi dari verifikasi PMO yang siap didelegasikan ke teknisi pelaksana lapangan. Personil yang Anda tetapkan akan otomatis masuk ke dashboard PMO untuk pembagian tugas teknis (WBS).
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-red-50 text-[#8F0A0D] border border-red-200/60 shadow-2xs">
                                {{ ($leadProjects ?? collect([]))->count() }} Proyek Siap / Aktif
                            </span>
                        </div>
                    </div>

                    @if(!isset($leadProjects) || $leadProjects->isEmpty())
                        <div class="p-8 text-center bg-slate-50/60 rounded-2xl border border-dashed border-slate-200">
                            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <h4 class="text-sm font-bold text-slate-800">Belum Ada Proyek Siap Delegasi</h4>
                            <p class="text-xs text-slate-500 max-w-md mx-auto mt-1">
                                Saat PMO mengesahkan berkas handover dari Sales, proyek otomatis masuk ke daftar ini agar Lead Engineer dapat membagi personil lapangan.
                            </p>
                        </div>
                    @else
                        <div class="overflow-x-auto -mx-5 sm:mx-0">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="bg-slate-50/80 border-b border-slate-200/80">
                                    <tr class="text-slate-500 uppercase tracking-wider text-[11px] font-semibold">
                                        <th class="py-3 px-4 rounded-l-xl">Proyek &amp; Klien</th>
                                        <th class="py-3 px-4">PM / PIC Operasional</th>
                                        <th class="py-3 px-4">Personil Tim Lapangan (Lead)</th>
                                        <th class="py-3 px-4">Progres &amp; Target</th>
                                        <th class="py-3 px-4 text-right rounded-r-xl">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                                    @foreach($leadProjects as $p)
                                        @php
                                             $hd = is_array($p->handover_data) ? $p->handover_data : [];
                                             $assignedEngs = $hd['assigned_engineers'] ?? [];
                                             $isAssigned = count($assignedEngs) > 0;
                                             $isMsLeadProj = ($p->handover_target === 'managed_service' || strtolower($p->stage ?? '') === 'operate');
                                             $isPmoDeliverProj = !$isMsLeadProj && (strtolower($p->stage ?? '') === 'deliver' || $p->handover_status === 'Approved');
                                             $leadProjUrl = $isMsLeadProj
                                                 ? route('projects.show', $p->id)
                                                 : ($isPmoDeliverProj ? route('pmo.projects.show', $p->id) : route('projects.show', $p->id));

                                             $pmCyclesPayload = [];
                                             $activeCmTicketsPayload = [];
                                             $msUniqueEngNames = collect();
                                             $unassignedPmCount = 0;
                                             $unassignedCmCount = 0;

                                             if ($isMsLeadProj) {
                                                 $sortedCycles = ($p->pmCycles ?? collect())->sortBy('cycle_number')->values();
                                                 foreach ($sortedCycles as $c) {
                                                     $cEngIds = [];
                                                     $cEngNames = [];
                                                     if (is_array($c->assigned_engineers) && count($c->assigned_engineers) > 0) {
                                                         foreach ($c->assigned_engineers as $ae) {
                                                             if (!empty($ae['id'])) {
                                                                 $cEngIds[] = (string) $ae['id'];
                                                             }
                                                             if (!empty($ae['name'])) {
                                                                 $cEngNames[] = $ae['name'];
                                                             }
                                                         }
                                                     } elseif (!empty($c->assigned_engineer_id)) {
                                                         $cEngIds[] = (string) $c->assigned_engineer_id;
                                                         if ($c->assignedEngineer) {
                                                             $cEngNames[] = $c->assignedEngineer->name;
                                                         }
                                                     }
                                                     $cIsCompleted = ($c->activity_status === 'Completed');
                                                     if (!$cIsCompleted && count($cEngIds) === 0) {
                                                         $unassignedPmCount++;
                                                     }
                                                     foreach ($cEngNames as $nm) {
                                                         $msUniqueEngNames->push($nm);
                                                     }
                                                     $pmCyclesPayload[] = [
                                                         'id'              => $c->id,
                                                         'cycle_number'    => (int) $c->cycle_number,
                                                         'period_label'    => $c->period_label ?: ('PM ' . $c->cycle_number),
                                                         'scheduled_date'  => $c->scheduled_date ? \Carbon\Carbon::parse($c->scheduled_date)->format('d M Y') : 'Belum dijadwalkan',
                                                         'activity_status' => $c->activity_status ?: 'Scheduled',
                                                         'is_completed'    => $cIsCompleted,
                                                         'assigned_ids'    => array_values(array_unique($cEngIds)),
                                                         'assigned_names'  => array_values(array_unique($cEngNames)),
                                                     ];
                                                 }

                                                 $activeTickets = ($p->managedServiceTickets ?? collect())
                                                     ->whereNotIn('status', ['Resolved', 'Closed'])
                                                     ->sortByDesc('incident_date')
                                                     ->values();
                                                 foreach ($activeTickets as $t) {
                                                     if (empty($t->assigned_to)) {
                                                         $unassignedCmCount++;
                                                     } elseif ($t->assignedEngineer) {
                                                         $msUniqueEngNames->push($t->assignedEngineer->name);
                                                     }
                                                     $activeCmTicketsPayload[] = [
                                                         'id'            => $t->id,
                                                         'ticket_number' => $t->ticket_number,
                                                         'title'         => $t->title,
                                                         'priority'      => $t->priority ?: 'Medium',
                                                         'status'        => $t->status ?: 'Open',
                                                         'incident_date' => $t->incident_date ? \Carbon\Carbon::parse($t->incident_date)->format('d M Y H:i') : '-',
                                                         'assigned_to'   => $t->assigned_to ? (string) $t->assigned_to : '',
                                                         'assigned_name' => $t->assignedEngineer ? $t->assignedEngineer->name : null,
                                                     ];
                                                 }

                                                 foreach ($assignedEngs as $ae) {
                                                     if (!empty($ae['name'])) {
                                                         $msUniqueEngNames->push($ae['name']);
                                                     }
                                                 }
                                                 $msUniqueEngNames = $msUniqueEngNames->filter()->unique()->values();
                                             }
                                             $hasMsAnyAssigned = $isMsLeadProj && ($msUniqueEngNames->count() > 0 || $isAssigned);
                                             $detailSeedPayload = [
                                                 'id'       => $p->id,
                                                 'name'     => $p->name,
                                                 'client'   => $p->client ?: '-',
                                                 'location' => $p->location ?: 'On-Site Klien',
                                                 'is_ms'    => $isMsLeadProj,
                                                 'category' => $isMsLeadProj ? 'MANAGED SERVICE' : 'PMO IMPLEMENTASI',
                                             ];
                                        @endphp
                                        <tr class="hover:bg-slate-50/70 transition-colors">
                                            {{-- Proyek & Klien --}}
                                            <td class="py-3 px-4">
                                                <div class="flex items-start gap-2.5">
                                                    <div class="w-8 h-8 rounded-lg {{ $isMsLeadProj ? 'bg-emerald-50 text-emerald-700 border-emerald-200/60' : 'bg-red-50/90 text-[#8F0A0D] border-red-200/60' }} font-bold text-xs flex items-center justify-center shrink-0 mt-0.5 border">
                                                        {{ strtoupper(substr($p->name, 0, 2)) }}
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="flex items-center gap-1.5 flex-wrap">
                                                            <button type="button"
                                                                    @click="openDetailModal({{ $p->id }}, {{ json_encode($detailSeedPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) }})"
                                                                    class="text-left font-semibold text-slate-800 text-[13px] hover:text-[#8F0A0D] hover:underline transition line-clamp-1 cursor-pointer">
                                                                {{ $p->name }}
                                                            </button>
                                                            @if(!empty($p->so_code))
                                                                <span class="text-[10px] font-mono px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-medium border border-slate-200">
                                                                    {{ $p->so_code }}
                                                                </span>
                                                            @endif
                                                            @if($isMsLeadProj)
                                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                                                    Managed Service
                                                                </span>
                                                            @else
                                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-red-50 text-[#8F0A0D] border border-red-200 whitespace-nowrap">
                                                                    Implementasi
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <p class="text-slate-500 text-[11.5px] mt-0.5 font-normal">
                                                            {{ $p->client }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>

                                            {{-- PM / PIC Operasional --}}
                                            <td class="py-3 px-4 whitespace-nowrap">
                                                @if($p->handover_target === 'managed_service' || strtolower($p->stage ?? '') === 'operate')
                                                    <div class="flex items-center gap-2">
                                                        <div class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold flex items-center justify-center border border-emerald-200">
                                                            MS
                                                        </div>
                                                        <div>
                                                            <p class="font-medium text-slate-700 text-xs">{{ $p->msAcceptedBy ? $p->msAcceptedBy->name : 'Tim Managed Service' }}</p>
                                                            <p class="text-[10px] text-emerald-600 font-semibold">Managed Service PIC</p>
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="flex items-center gap-2">
                                                        <div class="w-6 h-6 rounded-full bg-rose-50 text-[#8F0A0D] text-[10px] font-bold flex items-center justify-center border border-rose-200">
                                                            {{ strtoupper(substr($p->pm ? $p->pm->name : 'PM', 0, 1)) }}
                                                        </div>
                                                        <div>
                                                            <p class="font-medium text-slate-700 text-xs">{{ $p->pm ? $p->pm->name : 'Belum Ditunjuk' }}</p>
                                                            <p class="text-[10px] text-[#8F0A0D] font-semibold">Project Manager</p>
                                                        </div>
                                                    </div>
                                                @endif
                                            </td>

                                            {{-- Tim Lapangan (Delegasi Lead) --}}
                                            <td class="py-3 px-4">
                                                @if($isMsLeadProj)
                                                    @if($hasMsAnyAssigned)
                                                        <div class="space-y-1">
                                                            <div class="flex flex-wrap items-center gap-1">
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                                                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                                    {{ $msUniqueEngNames->count() }} Personil Aktif
                                                                </span>
                                                                @if($unassignedPmCount > 0 || $unassignedCmCount > 0)
                                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/80">
                                                                        @if($unassignedPmCount > 0 && $unassignedCmCount > 0)
                                                                            {{ $unassignedPmCount }} PM, {{ $unassignedCmCount }} CM belum
                                                                        @elseif($unassignedPmCount > 0)
                                                                            {{ $unassignedPmCount }} PM belum
                                                                        @else
                                                                            {{ $unassignedCmCount }} CM belum
                                                                        @endif
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <p class="text-[10.5px] text-slate-600 font-medium line-clamp-1" title="{{ $msUniqueEngNames->implode(', ') }}">
                                                                {{ $msUniqueEngNames->implode(', ') }}
                                                            </p>
                                                        </div>
                                                    @else
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200/70 text-amber-700 text-[11px] font-medium">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                            <span>Belum Ditugaskan</span>
                                                        </span>
                                                    @endif
                                                @else
                                                    @if($isAssigned)
                                                        <div class="space-y-1">
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                                                <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                                {{ count($assignedEngs) }} Personil Ditugaskan
                                                            </span>
                                                            <p class="text-[10.5px] text-slate-600 font-medium line-clamp-1" title="{{ collect($assignedEngs)->pluck('name')->implode(', ') }}">
                                                                {{ collect($assignedEngs)->pluck('name')->implode(', ') }}
                                                            </p>
                                                        </div>
                                                    @else
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200/70 text-amber-700 text-[11px] font-medium">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                            <span>Belum Ditugaskan</span>
                                                        </span>
                                                    @endif
                                                @endif
                                            </td>

                                            {{-- Progres & Target --}}
                                            <td class="py-3 px-4 whitespace-nowrap">
                                                <div class="w-28 space-y-1">
                                                    <div class="flex items-center justify-between text-[11px]">
                                                        <span class="font-semibold text-slate-700 text-xs">{{ (int) ($p->progress ?? 0) }}%</span>
                                                        <span class="text-[10.5px] text-slate-400 font-normal">{{ $p->deadline ? \Carbon\Carbon::parse($p->deadline)->format('d M Y') : '-' }}</span>
                                                    </div>
                                                    <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                                        <div class="h-full rounded-full bg-gradient-to-r from-[#8F0A0D] to-[#B91C1C]" style="width: {{ (int) ($p->progress ?? 0) }}%"></div>
                                                    </div>
                                                </div>
                                            </td>

                                            {{-- Aksi --}}
                                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    @php
                                                        $btnHasTeam = $isMsLeadProj ? $hasMsAnyAssigned : $isAssigned;
                                                        $btnLabel = 'Kelola Tim';
                                                    @endphp
                                                    <button type="button" 
                                                            @click="openAssignModal({{ json_encode([
                                                                'id' => $p->id,
                                                                'name' => $p->name,
                                                                'client' => $p->client,
                                                                'so_code' => $p->so_code,
                                                                'is_ms' => $isMsLeadProj,
                                                                'pic_ms' => $p->msAcceptedBy ? $p->msAcceptedBy->name : 'Tim Managed Service',
                                                                'pm' => $p->pm ? ['name' => $p->pm->name] : null,
                                                                'handover_data' => $hd,
                                                                'pm_cycles' => $pmCyclesPayload,
                                                                'cm_tickets' => $activeCmTicketsPayload
                                                            ]) }})" 
                                                            class="min-w-[106px] justify-center px-3 py-1.5 rounded-lg font-medium text-xs transition flex items-center gap-1.5 cursor-pointer border {{ $btnHasTeam ? 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200' : 'bg-[#8F0A0D] hover:bg-[#73080A] text-white border-transparent shadow-xs' }}"
                                                            title="{{ $isMsLeadProj ? 'Kelola Delegasi Engineer PM & CM' : ($isAssigned ? 'Kelola Tim Proyek' : 'Delegasikan Personil Teknis') }}">
                                                        <svg class="w-3.5 h-3.5 {{ $btnHasTeam ? 'text-emerald-600' : 'text-white' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                                        </svg>
                                                        <span>{{ $btnLabel }}</span>
                                                    </button>
                                                    <button type="button"
                                                            @click="openDetailModal({{ $p->id }}, {{ json_encode($detailSeedPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) }})"
                                                            class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-500 hover:text-[#8F0A0D] transition cursor-pointer flex items-center justify-center" 
                                                            title="Lihat Detail Proyek, BOQ &amp; Export PDF">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                @include('dashboard.partials.lead_project_detail_modal')

                {{-- MODAL DELEGASI TIM TEKNIS PROYEK (LEAD ENGINEER: IMPLEMENTASI & MANAGED SERVICE) --}}
                <div x-show="showAssignModal" 
                     x-transition.opacity
                     style="display: none;"
                     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-h-[86vh] flex flex-col overflow-hidden transition-all"
                         :class="selectedProject?.is_ms ? 'max-w-2xl' : 'max-w-lg'"
                         @click.away="showAssignModal = false; activePmDropdown = null">
                        
                        {{-- Header Modal (Tetap di Atas, Tidak Ikut Scroll) --}}
                        <div class="px-5 py-3.5 border-b border-slate-100 bg-[#F8FAFC] flex items-center justify-between gap-3 shrink-0">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 border"
                                     :class="selectedProject?.is_ms ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-[#8F0A0D] border-red-100'">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-extrabold text-slate-900 truncate" x-text="selectedProject?.is_ms ? 'Penugasan Tim Teknis — Managed Service' : 'Penugasan Tim Teknis Proyek'"></h3>
                                    <p class="text-[11.5px] text-slate-500 mt-0.5 truncate" x-text="selectedProject?.is_ms ? 'Tetapkan engineer pelaksana untuk siklus PM dan tiket CM aktif' : 'Tetapkan personil engineer pelaksana untuk proyek terkait'"></p>
                                </div>
                            </div>
                            <button type="button" @click="showAssignModal = false; activePmDropdown = null" class="text-slate-400 hover:text-slate-700 cursor-pointer p-1.5 rounded-lg hover:bg-slate-200 transition shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Form Pemilihan Personil -->
                        <form @submit.prevent="submitDelegation()" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                            {{-- Area Konten yang Dapat Di-Scroll --}}
                            <div class="px-5 py-4 overflow-y-auto space-y-4 flex-1 min-h-0">
                                <!-- Ringkasan Proyek Terpilih -->
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Proyek Terpilih</p>
                                        <span x-show="selectedProject?.is_ms" class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Managed Service</span>
                                        <span x-show="selectedProject && !selectedProject.is_ms" class="text-[10px] font-bold px-2 py-0.5 rounded bg-red-50 text-[#8F0A0D] border border-red-200">Implementasi</span>
                                    </div>
                                    <h4 class="text-xs font-bold text-slate-900" x-text="selectedProject ? selectedProject.name : '-'"></h4>
                                    <p class="text-[11px] text-slate-500" x-text="selectedProject ? (selectedProject.client + (selectedProject.is_ms ? (' • PIC MS: ' + (selectedProject.pic_ms || 'Tim Managed Service')) : (' • PM: ' + (selectedProject.pm?.name || 'Belum Ditunjuk')))) : ''"></p>
                                </div>
                            <!-- MODE IMPLEMENTASI -->
                            <div x-show="!selectedProject?.is_ms">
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
                            <div x-show="selectedProject?.is_ms" class="space-y-4">
                                <!-- A. Siklus Preventive Maintenance (PM) -->
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <h5 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            A. Siklus Preventive Maintenance (PM)
                                        </h5>
                                        <span class="text-[11px] text-slate-400" x-text="(selectedProject?.pm_cycles?.length || 0) + ' Siklus'"></span>
                                    </div>

                                    <div class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-60 overflow-y-auto">
                                        <template x-if="!selectedProject?.pm_cycles || selectedProject.pm_cycles.length === 0">
                                            <div class="p-4 text-center text-xs text-slate-400">Belum ada siklus Preventive Maintenance yang dibuat oleh Tim MS.</div>
                                        </template>
                                        <template x-for="cycle in (selectedProject?.pm_cycles || [])" :key="cycle.id">
                                            <div class="p-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 transition"
                                                 :class="cycle.is_completed ? 'bg-slate-50/80' : 'hover:bg-slate-50/60'">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200" x-text="'PM ' + cycle.cycle_number"></span>
                                                        <span class="text-xs font-semibold text-slate-800" x-text="(cycle.period_label && cycle.period_label !== ('PM ' + cycle.cycle_number)) ? cycle.period_label : ('Preventive Maintenance #' + cycle.cycle_number)"></span>
                                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded border"
                                                              :class="cycle.is_completed ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (cycle.activity_status === 'In Progress' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200')"
                                                              x-text="cycle.activity_status"></span>
                                                    </div>
                                                    <p class="text-[10.5px] text-slate-400 mt-0.5" x-text="'Jadwal: ' + cycle.scheduled_date"></p>
                                                </div>

                                                <!-- Completed: Read-only historical preservation -->
                                                <template x-if="cycle.is_completed">
                                                    <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-[11px] text-slate-600 shrink-0">
                                                        <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                                        </svg>
                                                        <span class="font-medium truncate max-w-[200px]" x-text="cycle.assigned_names && cycle.assigned_names.length > 0 ? cycle.assigned_names.join(', ') : 'Data Historis Selesai'"></span>
                                                    </div>
                                                </template>

                                                <!-- Editable multi-engineer selector for non-completed cycles -->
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
                                        <span class="text-[11px] text-slate-400" x-text="(selectedProject?.cm_tickets?.length || 0) + ' Tiket Aktif'"></span>
                                    </div>

                                    <div class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-48 overflow-y-auto">
                                        <template x-if="!selectedProject?.cm_tickets || selectedProject.cm_tickets.length === 0">
                                            <div class="p-3.5 text-center text-xs text-slate-400">Tidak ada tiket CM aktif (Open / In Progress / Pending Vendor) saat ini.</div>
                                        </template>
                                        <template x-for="ticket in (selectedProject?.cm_tickets || [])" :key="ticket.id">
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
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Penugasan (Opsional)</label>
                                <textarea x-model="notes" 
                                          rows="2" 
                                          placeholder="Instruksi awal, prioritas lapangan, atau catatan khusus tim..." 
                                          class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 outline-none focus:border-[#8F0A0D]"></textarea>
                            </div>
                            </div>

                            {{-- Footer Modal (Tetap di Bawah, Tidak Ikut Scroll) --}}
                            <div class="px-5 py-3.5 border-t border-slate-100 bg-[#F8FAFC] flex items-center justify-end gap-2.5 shrink-0">
                                <button type="button" 
                                        @click="showAssignModal = false; activePmDropdown = null" 
                                        class="px-4 py-2 text-xs font-bold rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" 
                                        :disabled="isSubmitting"
                                        class="px-4 py-2 text-xs font-bold rounded-xl bg-[#8F0A0D] hover:bg-[#73080A] text-white shadow-xs transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                                    <span x-text="isSubmitting ? 'Menyimpan...' : (selectedProject?.is_ms ? 'Simpan Penugasan PM & CM' : 'Simpan Penugasan Tim')"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- 4. PROYEK BERJALAN & STATUS BREAKDOWN --}}
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 anim-fade-up anim-delay-4">
                    <div class="lg:col-span-2 ipnet-card p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#E2E8F0]">
                                <div>
                                    <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                                        <span class="ipnet-badge-dot"></span> PROGRES REALISASI
                                    </p>
                                    <h3 class="text-[16px] font-bold text-[#292929]">Progres Portofolio Proyek Utama</h3>
                                </div>
                                <a href="{{ route('projects.index') }}" class="text-xs font-bold text-[#8F0A0D] hover:underline">Lihat Semua &rarr;</a>
                            </div>
                            <div style="height: 230px;">
                                <canvas id="projectProgressChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="ipnet-card p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#E2E8F0]">
                                <div>
                                    <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                                        <span class="ipnet-badge-dot"></span> DISTRIBUSI TIKET
                                    </p>
                                    <h3 class="text-[16px] font-bold text-[#292929]">Status Beban Kerja</h3>
                                </div>
                            </div>
                            <div style="height: 260px;" class="flex items-center justify-center">
                                <canvas id="taskStatusChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    @if(!($isExecutive ?? false) && !($isHeadDivision ?? false))
    // Global data references untuk filter load chart engineer (diperbarui real-time)
    let engineerMonthData = @json($engineerLoadMonthData ?? []);
    let engineerWeekData  = @json($engineerLoadWeekData ?? []);
    let currentPeriod = 'month';
    let currentTeam   = '{{ $defaultTeamFilter ?? "All" }}';
    let engineerChartInstance = null;

    async function refreshEngineerLoadRealtime() {
        try {
            const res = await fetch('{{ route("dashboard.lead.engineer_load") }}', {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok && data.success) {
                engineerWeekData = Array.isArray(data.week) ? data.week : [];
                engineerMonthData = Array.isArray(data.month) ? data.month : [];
                updateEngineerChart();
            }
        } catch (e) {}
    }

    function getFilteredEngineerData() {
        const rawData = (currentPeriod === 'month') ? engineerMonthData : engineerWeekData;
        if (currentTeam === 'All') return rawData;
        return rawData.filter(item => item.division === currentTeam);
    }

    function filterEngineerTeam(team) {
        currentTeam = team;
        updateEngineerChart();
        refreshEngineerLoadRealtime();
    }

    function updateEngineerChart() {
        if (!engineerChartInstance) return;
        const dataToUse = getFilteredEngineerData();
        
        engineerChartInstance.data.labels = dataToUse.map(d => d.name);
        engineerChartInstance.data.datasets[0].data = dataToUse.map(d => d.active);
        engineerChartInstance.data.datasets[1].data = dataToUse.map(d => d.completed);
        engineerChartInstance.update();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const ctxLoad = document.getElementById('engineerLoadChart');
        if (!ctxLoad) return;

        // Polling ringan setiap 20 detik agar grafik beban engineer selalu real-time
        setInterval(refreshEngineerLoadRealtime, 20000);
        
        const activeBarGrad = ctxLoad.getContext('2d').createLinearGradient(0, 0, 300, 0);
        activeBarGrad.addColorStop(0, '#D31A2C');
        activeBarGrad.addColorStop(1, '#8C0B17');

        const completedBarGrad = ctxLoad.getContext('2d').createLinearGradient(0, 0, 300, 0);
        completedBarGrad.addColorStop(0, '#34D399');
        completedBarGrad.addColorStop(1, '#059669');

        const initialData = getFilteredEngineerData();

        engineerChartInstance = new Chart(ctxLoad.getContext('2d'), {
            type: 'bar',
            data: {
                labels: initialData.map(d => d.name),
                datasets: [
                    {
                        label: 'Tugas Aktif',
                        data: initialData.map(d => d.active),
                        backgroundColor: activeBarGrad,
                        borderRadius: 6,
                    },
                    {
                        label: 'Tugas Selesai',
                        data: initialData.map(d => d.completed),
                        backgroundColor: completedBarGrad,
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { stacked: true, ticks: { stepSize: 1 } },
                    y: { stacked: true }
                }
            }
        });

        // Project Progress Chart
        const ctxProj = document.getElementById('projectProgressChart');
        if (ctxProj) {
            const projectData = @json($projectProgressData ?? []);
            new Chart(ctxProj.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: projectData.map(d => d.name),
                    datasets: [{
                        label: 'Progress (%)',
                        data: projectData.map(d => d.progress),
                        backgroundColor: '#8F0A0D',
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { min: 0, max: 100 } }
                }
            });
        }

        // Status Breakdown Doughnut Chart
        const ctxStatus = document.getElementById('taskStatusChart');
        if (ctxStatus) {
            const statusData = @json($statusData ?? []);
            new Chart(ctxStatus.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: statusData.map(d => d.name),
                    datasets: [{
                        data: statusData.map(d => d.value),
                        backgroundColor: ['#3B82F6', '#F59E0B', '#8B5CF6', '#10B981'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 10,
                                boxHeight: 10,
                                font: {
                                    size: 11,
                                    family: "'Inter', sans-serif"
                                },
                                color: '#4B5563',
                                padding: 14
                            }
                        }
                    }
                }
            });
        }
    });

    function setEngineerPeriod(period) {
        currentPeriod = period;
        const isWeek = period === 'week';
        const weekBtn = document.getElementById('engPeriodWeek');
        const monthBtn = document.getElementById('engPeriodMonth');
        const activeGradient = 'linear-gradient(135deg, #B91C1C 0%, #8F0A0D 60%, #750608 100%)';

        if (isWeek) {
            weekBtn.style.background = activeGradient;
            weekBtn.style.color = '#FFFFFF';
            monthBtn.style.background = 'transparent';
            monthBtn.style.color = '#64748B';
        } else {
            monthBtn.style.background = activeGradient;
            monthBtn.style.color = '#FFFFFF';
            weekBtn.style.background = 'transparent';
            weekBtn.style.color = '#64748B';
        }
        updateEngineerChart();
        refreshEngineerLoadRealtime();
    }
    @endif

    @if($isHeadDivision ?? false)
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Chart === 'undefined') return;

        const pmoItems = @json($pmoChartItems ?? []);
        const msItems = @json($msChartItems ?? []);
        const resourceDataByPeriod = {
            week: @json($resourceWorkloadWeek ?? []),
            month: @json($resourceWorkloadMonth ?? ($resourceWorkload ?? [])),
            all: @json($resourceWorkloadAll ?? ($resourceWorkload ?? []))
        };
        const resourceItems = resourceDataByPeriod.month || [];

        const pmoCanvas = document.getElementById('headPmoProgressChart');
        if (pmoCanvas && pmoItems.length > 0) {
            const statusColorMap = {
                'Completed': '#2563EB',
                'Delayed': '#DC2626',
                'At-Risk': '#D97706',
                'On-Track': '#16A34A'
            };
            new Chart(pmoCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: pmoItems.map(i => i.name),
                    datasets: [{
                        label: 'Progres (%)',
                        data: pmoItems.map(i => i.progress),
                        backgroundColor: pmoItems.map(i => statusColorMap[i.status] || '#16A34A'),
                        borderRadius: 6,
                        maxBarThickness: 24
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: (items) => pmoItems[items[0].dataIndex]?.fullName || '',
                                label: (ctx) => {
                                    const item = pmoItems[ctx.dataIndex];
                                    return ` Progres: ${item.progress}% (${item.status}) — ${item.client}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            min: 0,
                            max: 100,
                            grid: { color: '#F1F5F9' },
                            ticks: { callback: (v) => v + '%', font: { size: 10 } }
                        },
                        y: {
                            grid: { display: false },
                            ticks: { font: { size: 10.5, weight: '600' }, color: '#334155' }
                        }
                    }
                }
            });
        }

        const msCanvas = document.getElementById('headMsPerfChart');
        if (msCanvas && msItems.length > 0) {
            new Chart(msCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: msItems.map(i => i.name),
                    datasets: [
                        {
                            label: 'Realisasi PM (%)',
                            data: msItems.map(i => i.pmPercent),
                            backgroundColor: '#10B981',
                            borderRadius: 5,
                            maxBarThickness: 18
                        },
                        {
                            label: 'SLA Compliance (%)',
                            data: msItems.map(i => i.slaPercent),
                            backgroundColor: '#1D4ED8',
                            borderRadius: 5,
                            maxBarThickness: 18
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 10, font: { size: 10.5, weight: '600' } }
                        },
                        tooltip: {
                            callbacks: {
                                title: (items) => msItems[items[0].dataIndex]?.fullName || '',
                                afterBody: (items) => {
                                    const item = msItems[items[0].dataIndex];
                                    return item ? `Tiket Aktif: ${item.activeTickets} | Solved: ${item.closedTickets}` : '';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            min: 0,
                            max: 100,
                            grid: { color: '#F1F5F9' },
                            ticks: { callback: (v) => v + '%', font: { size: 10 } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 10 }, color: '#334155' }
                        }
                    }
                }
            });
        }

        const resCanvas = document.getElementById('headResourceChart');
        let headResourceChartInstance = null;
        if (resCanvas && resourceItems.length > 0) {
            headResourceChartInstance = new Chart(resCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: resourceItems.map(i => i.name),
                    datasets: [
                        {
                            label: 'Proyek PMO',
                            data: resourceItems.map(i => i.pmo),
                            backgroundColor: '#8F0A0D',
                            borderRadius: 4,
                            maxBarThickness: 18
                        },
                        {
                            label: 'Managed Service',
                            data: resourceItems.map(i => i.ms),
                            backgroundColor: '#059669',
                            borderRadius: 4,
                            maxBarThickness: 18
                        }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 10, font: { size: 10.5, weight: '600' } }
                        },
                        tooltip: {
                            callbacks: {
                                title: function(items) {
                                    if (!items || !items.length) return '';
                                    const idx = items[0].dataIndex;
                                    const currentList = window.__currentHeadResourceItems || resourceItems;
                                    const row = currentList[idx];
                                    return row && row.role ? `${row.name} (${row.role})` : items[0].label;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            stacked: true,
                            beginAtZero: true,
                            suggestedMax: 1,
                            grid: { color: '#F1F5F9' },
                            ticks: { stepSize: 1, precision: 0, font: { size: 10 } }
                        },
                        y: {
                            stacked: true,
                            grid: { display: false },
                            ticks: { autoSkip: false, font: { size: 10.5, weight: '600' }, color: '#334155' }
                        }
                    }
                }
            });
            window.__currentHeadResourceItems = resourceItems;
        }

        window.setHeadResourcePeriod = function(period) {
            const btnMap = {
                week: document.getElementById('headResPeriodWeek'),
                month: document.getElementById('headResPeriodMonth'),
                all: document.getElementById('headResPeriodAll')
            };
            Object.entries(btnMap).forEach(([key, btn]) => {
                if (!btn) return;
                if (key === period) {
                    btn.style.background = 'linear-gradient(135deg, #B91C1C 0%, #8F0A0D 60%, #750608 100%)';
                    btn.style.color = '#FFFFFF';
                    btn.classList.add('shadow-xs');
                } else {
                    btn.style.background = 'transparent';
                    btn.style.color = '#64748B';
                    btn.classList.remove('shadow-xs');
                }
            });

            const items = resourceDataByPeriod[period] || [];
            window.__currentHeadResourceItems = items;

            const badge = document.getElementById('headResourceCountBadge');
            if (badge) {
                badge.textContent = `${items.length} Resources`;
            }

            const wrap = document.getElementById('headResourceChartWrap');
            if (wrap) {
                wrap.style.height = `${Math.max(230, items.length * 28)}px`;
            }

            if (headResourceChartInstance) {
                headResourceChartInstance.data.labels = items.map(i => i.name);
                headResourceChartInstance.data.datasets[0].data = items.map(i => i.pmo);
                headResourceChartInstance.data.datasets[1].data = items.map(i => i.ms);
                headResourceChartInstance.resize();
                headResourceChartInstance.update();
            }
        };
    });
    @endif

    function leadProjectDelegation() {
        const engineerDirectory = @json(collect($assignableEngineers ?? [])->mapWithKeys(fn($e) => [(string) $e->id => $e->name]));

        return {
            showAssignModal: false,
            detailModalOpen: false,
            detailLoading: false,
            detailItem: null,
            selectedProject: null,
            selectedEngineers: [],
            engineerRoles: {},
            pmAssignments: {},
            cmAssignments: {},
            activePmDropdown: null,
            notes: '',
            isSubmitting: false,

            async openDetailModal(projectId, seed = null) {
                this.detailItem = seed || { id: projectId, name: 'Memuat...', client: '-', location: '-' };
                this.detailLoading = true;
                this.detailModalOpen = true;

                try {
                    const res = await fetch(`/pmo/projects/${projectId}/lead-detail-summary`, {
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

            formatPmAssignedNames(cycleId) {
                const ids = this.pmAssignments[cycleId] || [];
                if (!Array.isArray(ids) || ids.length === 0) {
                    return 'Pilih Engineer...';
                }
                return ids.map(id => engineerDirectory[String(id)] || ('Engineer #' + id)).join(', ');
            },

            openAssignModal(project) {
                this.selectedProject = project;
                this.selectedEngineers = [];
                this.engineerRoles = {};
                this.pmAssignments = {};
                this.cmAssignments = {};
                this.activePmDropdown = null;
                this.notes = '';

                const hd = project.handover_data || {};
                if (project.is_ms) {
                    (project.pm_cycles || []).forEach(c => {
                        if (!c.is_completed) {
                            this.pmAssignments[c.id] = Array.isArray(c.assigned_ids) ? c.assigned_ids.map(String) : [];
                        }
                    });
                    (project.cm_tickets || []).forEach(t => {
                        this.cmAssignments[t.id] = t.assigned_to ? String(t.assigned_to) : '';
                    });
                } else {
                    const assigned = hd.assigned_engineers || [];
                    if (Array.isArray(assigned) && assigned.length > 0) {
                        assigned.forEach(a => {
                            if (a.id) {
                                this.selectedEngineers.push(String(a.id));
                                if (a.role) {
                                    this.engineerRoles[String(a.id)] = a.role;
                                }
                            }
                        });
                    }
                }
                if (hd.team_delegation_notes) {
                    this.notes = hd.team_delegation_notes;
                }
                this.showAssignModal = true;
            },

            async submitDelegation() {
                const isMs = Boolean(this.selectedProject && this.selectedProject.is_ms);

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

                this.isSubmitting = true;
                try {
                    const endpoint = isMs
                        ? `/pmo/projects/${this.selectedProject.id}/assign-ms-delegation`
                        : `/pmo/projects/${this.selectedProject.id}/assign-team`;

                    const payload = isMs
                        ? {
                            pm_assignments: this.pmAssignments,
                            cm_assignments: this.cmAssignments,
                            notes: this.notes
                        }
                        : {
                            engineer_ids: this.selectedEngineers,
                            roles: this.engineerRoles,
                            notes: this.notes,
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
                        }
                        window.location.reload();
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Menetapkan Tim',
                                text: data.message || 'Terjadi kendala saat menetapkan tim.',
                                confirmButtonColor: '#8F0A0D'
                            });
                        } else {
                            alert(data.message || 'Gagal menetapkan tim.');
                        }
                    }
                } catch (e) {
                    console.error(e);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Kesalahan Jaringan',
                            text: 'Tidak dapat menghubungi server.',
                            confirmButtonColor: '#8F0A0D'
                        });
                    }
                } finally {
                    this.isSubmitting = false;
                }
            }
        };
    }
</script>
@endpush
@endsection