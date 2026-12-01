@extends('layouts.app')

@section('title', 'Projects Reporting - PMO & Managed Service')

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
    .ipnet-card:hover {
        border-color: #CBD5E1;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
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
<div class="flex h-screen overflow-hidden bg-[#F8FAFC] font-sans">
    @include('components.sidebar')

    <div class="flex-1 min-w-0 overflow-y-auto">
        @include('components.topbar', ['title' => 'Projects'])

        <div class="p-4 sm:p-6 lg:p-7 space-y-5 max-w-[1680px] mx-auto anim-fade-up">

            {{-- Flash Messages --}}
            @if(session('info'))
                <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 flex items-center justify-between text-[13px] font-semibold shadow-xs">
                    <span>{{ session('info') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-blue-500 hover:text-blue-700 font-bold px-2">✕</button>
                </div>
            @endif

            {{-- Header & Filter Controls --}}
            <div class="ipnet-card p-5 sm:p-6 anim-fade-up anim-delay-1">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 mb-4 border-b border-[#E2E8F0]">
                    <div>
                        <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                            <span class="ipnet-badge-dot"></span> PORTOFOLIO &amp; REPORTING HEAD DIVISION
                        </p>
                        <h2 class="text-[20px] font-bold text-[#1E293B] tracking-tight mt-0.5">
                            Reporting Proyek Implementasi PMO &amp; Managed Service
                        </h2>
                        <p class="text-[13px] text-[#64748B] mt-0.5">
                            Monitoring real-time expenses, durasi proyek, SDM terlibat, progres implementasi PMO &amp; kepatuhan SLA Managed Service beserta hasil export PDF.
                        </p>
                    </div>
                </div>

                <form method="GET" action="{{ route('head.projects.index') }}" class="flex flex-col md:flex-row flex-wrap items-center justify-between gap-3">
                    <input type="hidden" name="tab" value="{{ $activeTab ?? 'all' }}">
                    <div class="flex flex-col sm:flex-row flex-wrap items-center gap-2.5 w-full md:w-auto flex-1">
                        <div class="relative w-full sm:w-72">
                            <svg class="w-4 h-4 absolute left-3.5 top-3 text-[#94A3B8]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="Cari nama proyek, klien, lokasi, PM..."
                                   class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-[#CBD5E1] text-xs font-semibold text-[#1E293B] bg-white focus:outline-none focus:ring-2 focus:ring-[#8F0A0D]/20 focus:border-[#8F0A0D] transition-all shadow-2xs">
                        </div>

                        <select name="health" onchange="this.form.submit()" class="w-full sm:w-44 px-3.5 py-2 rounded-xl border border-[#CBD5E1] text-xs font-semibold text-[#1E293B] bg-white focus:outline-none focus:border-[#8F0A0D] cursor-pointer shadow-2xs">
                            <option value="all">Semua Status PMO</option>
                            <option value="On-Track" {{ request('health') === 'On-Track' ? 'selected' : '' }}>On-Track</option>
                            <option value="At-Risk" {{ request('health') === 'At-Risk' ? 'selected' : '' }}>At-Risk</option>
                            <option value="Delayed" {{ request('health') === 'Delayed' ? 'selected' : '' }}>Delayed</option>
                            <option value="Completed" {{ request('health') === 'Completed' ? 'selected' : '' }}>Completed</option>
                        </select>

                        <select name="tier" onchange="this.form.submit()" class="w-full sm:w-44 px-3.5 py-2 rounded-xl border border-[#CBD5E1] text-xs font-semibold text-[#1E293B] bg-white focus:outline-none focus:border-[#8F0A0D] cursor-pointer shadow-2xs">
                            <option value="all">Semua Tier SLA (MS)</option>
                            <option value="Platinum" {{ request('tier') === 'Platinum' ? 'selected' : '' }}>Tier Platinum</option>
                            <option value="Gold" {{ request('tier') === 'Gold' ? 'selected' : '' }}>Tier Gold</option>
                            <option value="Silver" {{ request('tier') === 'Silver' ? 'selected' : '' }}>Tier Silver</option>
                        </select>

                        @if(request('search') || (request('health') && request('health') !== 'all') || (request('tier') && request('tier') !== 'all'))
                            <a href="{{ route('head.projects.index') }}"
                               class="px-3 py-2 text-xs font-bold text-[#8F0A0D] hover:underline self-center shrink-0">
                                Reset Filter
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @include('head_division.partials.reporting_sections', ['defaultTab' => $activeTab ?? 'all'])

        </div>
    </div>
</div>
@endsection
