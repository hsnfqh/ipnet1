@extends('layouts.app')

@section('title', 'Tiket Insiden & SLA - Managed Service')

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
    .anim-delay-4 { animation-delay: 0.24s !important; }
</style>
@endpush

@section('content')
<div class="flex h-screen overflow-hidden bg-[#F8FAFC] font-sans" x-data="ticketManager()" x-cloak>
    @include('components.sidebar')
    
    <div class="flex-1 min-w-0 overflow-y-auto">
        @include('components.topbar', ['title' => 'Tiket Insiden & Layanan SLA'])
        
        <div class="p-4 sm:p-6 lg:p-7 space-y-6 max-w-[1600px] mx-auto animate-fade-in">
            
            {{-- Flash Messages --}}
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between text-[13px] font-semibold shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-600 flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif
            @if(session('error') || (isset($errors) && $errors->any()))
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between text-[13px] font-semibold shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-rose-100 flex items-center justify-center text-rose-600 flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        </div>
                        <span>{{ session('error') ?: $errors->first() }}</span>
                    </div>
                </div>
            @endif

            <!-- ========================================================== -->
            <!-- SECTION HEADER & FILTER CONTROLS                           -->
            <!-- ========================================================== -->
            <div class="ipnet-card p-5 sm:p-6 anim-fade-up anim-delay-1">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 mb-4 border-b border-[#E2E8F0]">
                    <div>
                        <p class="text-[#8F0A0D] text-[12px] font-bold inline-flex items-center uppercase tracking-wider">
                            <span class="w-2 h-2 rounded-full bg-[#8F0A0D] inline-block mr-2"></span> MANAJEMEN TIKET GANGGUAN
                        </p>
                        <h2 class="text-[20px] font-bold text-[#1E293B] tracking-tight mt-0.5">Daftar Tiket & Respon SLA</h2>
                        <p class="text-[13px] text-[#64748B] mt-0.5">Monitoring status tiket insiden, permohonan layanan teknis, dan SLA penanganan per klien</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <a href="{{ route('public.helpdesk.index') }}"  target="_blank"
                           class="px-4 py-2.5 rounded-xl font-bold text-[12.5px] bg-white border border-[#CBD5E1] text-[#1E293B] hover:bg-[#F8FAFC] hover:border-[#94A3B8] transition flex items-center gap-2 shadow-xs cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4 text-[#64748B]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                            <span>Buka Portal Klien Eksternal</span>
                        </a>

                        <div class="px-3.5 py-1.5 rounded-full bg-[#F8FAFC] border border-[#E2E8F0] text-[12px] font-bold text-[#1E293B] flex items-center gap-1.5 shadow-xs">
                            <span class="text-[#64748B]">Total Tiket:</span>
                            <span class="text-[#8F0A0D] font-extrabold">{{ $tickets->total() }}</span>
                        </div>

                        <button @click="openCreateModal()" class="btn-ipnet-gradient px-4 py-2.5 rounded-xl font-bold text-[13px] flex items-center gap-2 cursor-pointer shadow-md">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span>Buat Tiket Baru</span>
                        </button>
                    </div>
                </div>

                <!-- Filter Controls -->
                <form method="GET" action="{{ route('ms.tickets.index') }}" class="flex flex-col sm:flex-row flex-wrap items-center gap-3">
                    <div class="relative w-full sm:w-72">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#94A3B8]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No. Tiket, Judul, Klien, Pelapor..." 
                               class="w-full pl-10 pr-3 py-2 rounded-xl border border-[#CBD5E1] text-[12.5px] font-medium text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition-all shadow-xs">
                    </div>

                    <select name="type" onchange="this.form.submit()" class="w-full sm:w-52 px-3 py-2 rounded-xl border border-[#CBD5E1] text-[12.5px] font-semibold text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition-all shadow-xs cursor-pointer">
                        <option value="all">Semua Tipe Layanan</option>
                        <option value="Preventive Maintenance" {{ in_array(request('type'), ['Preventive Maintenance', 'Preventive']) ? 'selected' : '' }}>Preventive Maintenance (PM)</option>
                        <option value="Corrective Maintenance" {{ in_array(request('type'), ['Corrective Maintenance', 'Corrective', 'Incident']) ? 'selected' : '' }}>Corrective Maintenance (CM)</option>
                    </select>

                    <select name="source" onchange="this.form.submit()" class="w-full sm:w-48 px-3 py-2 rounded-xl border border-[#CBD5E1] text-[12.5px] font-semibold text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition-all shadow-xs cursor-pointer">
                        <option value="all">Semua Sumber Tiket</option>
                        <option value="External Portal" {{ request('source') == 'External Portal' ? 'selected' : '' }}>Portal Klien Eksternal</option>
                        <option value="Internal" {{ request('source') == 'Internal' ? 'selected' : '' }}>Internal Managed Service</option>
                    </select>
                    
                    <select name="status" onchange="this.form.submit()" class="w-full sm:w-40 px-3 py-2 rounded-xl border border-[#CBD5E1] text-[12.5px] font-semibold text-[#1E293B] bg-white outline-none hover:border-[#94A3B8] focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition-all shadow-xs cursor-pointer">
                        <option value="all">Semua Status</option>
                        <option value="Open" {{ request('status') == 'Open' ? 'selected' : '' }}>Open</option>
                        <option value="In Progress" {{ request('status') == 'In Progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="Resolved" {{ request('status') == 'Resolved' ? 'selected' : '' }}>Resolved</option>
                        <option value="Closed" {{ request('status') == 'Closed' ? 'selected' : '' }}>Closed</option>
                    </select>

                    @if(request('search') || request('type') || request('source') || request('status'))
                        <a href="{{ route('ms.tickets.index') }}" class="px-3 py-2 text-[12px] font-bold text-slate-500 hover:text-slate-800">Reset Filter</a>
                    @endif
                </form>
            </div>

            {{-- Tickets Table --}}
            <div class="ipnet-card overflow-hidden anim-fade-up anim-delay-2">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse lg:table-fixed">
                        <thead>
                            <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[10.5px] font-extrabold tracking-wider text-[#64748B] uppercase">
                                <th class="py-3.5 px-3 lg:w-[20%]">NO. TIKET &amp; KLIEN</th>
                                <th class="py-3.5 px-3 lg:w-[28%]">JUDUL &amp; RINGKASAN MASALAH</th>
                                <th class="py-3.5 px-2.5 lg:w-[11%] text-center">TIPE &amp; SUMBER</th>
                                <th class="py-3.5 px-3 lg:w-[13%]">TEKNISI PIC</th>
                                <th class="py-3.5 px-2 lg:w-[9%] text-center">SLA DEADLINE</th>
                                <th class="py-3.5 px-2 lg:w-[9%] text-center">STATUS</th>
                                <th class="py-3.5 px-3 lg:w-[10%] text-right">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9] text-[13px]">
                            @forelse($tickets as $t)
                                <tr class="hover:bg-[#F8FAFC] transition-colors align-top">
                                    <td class="py-3.5 px-3 align-top">
                                        <div class="font-mono font-extrabold text-[#1E293B] text-[12.5px] flex flex-wrap items-center gap-1.5">
                                            <span>{{ $t->ticket_number }}</span>
                                            @if($t->source === 'External Portal')
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-slate-100 text-slate-700 border border-slate-200" title="Tiket dari Portal Klien Eksternal">
                                                    <svg class="w-3 h-3 text-[#64748B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                                    <span>Web Klien</span>
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11.5px] text-[#64748B] font-semibold leading-snug break-words mt-1">
                                            {{ $t->client_name }}
                                        </div>
                                        @if($t->category)
                                            <div class="mt-1.5 flex flex-wrap gap-1">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 leading-tight break-words">
                                                    {{ $t->category }}
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 align-top">
                                        @php
                                            $sevLabel = 'LOW';
                                            $sevCls = 'bg-blue-50 text-blue-700 border-blue-200';
                                            $sevDot = 'bg-blue-500';
                                            if (stripos($t->priority, 'Critical') !== false || stripos($t->priority, 'P1') !== false) {
                                                $sevLabel = 'CRITICAL';
                                                $sevCls = 'bg-red-50 text-[#8F0A0D] border-red-200';
                                                $sevDot = 'bg-[#8F0A0D]';
                                            } elseif (stripos($t->priority, 'High') !== false || stripos($t->priority, 'Major') !== false || stripos($t->priority, 'P2') !== false) {
                                                $sevLabel = 'HIGH';
                                                $sevCls = 'bg-orange-50 text-orange-700 border-orange-200';
                                                $sevDot = 'bg-orange-500';
                                            } elseif (stripos($t->priority, 'Medium') !== false || stripos($t->priority, 'Minor') !== false || stripos($t->priority, 'P3') !== false) {
                                                $sevLabel = 'MEDIUM';
                                                $sevCls = 'bg-amber-50 text-amber-700 border-amber-200';
                                                $sevDot = 'bg-amber-500';
                                            }
                                        @endphp
                                        <div class="font-bold text-[#1E293B] text-[13px] leading-snug flex flex-wrap items-center gap-1.5">
                                            <span class="break-words">{{ $t->title }}</span>
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9.5px] font-extrabold border shrink-0 {{ $sevCls }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $sevDot }}"></span>
                                                {{ $sevLabel }}
                                            </span>
                                        </div>
                                        <div class="text-[11.5px] text-[#64748B] line-clamp-2 mt-1 leading-snug">{{ $t->description ?: 'Tidak ada deskripsi tambahan.' }}</div>
                                        <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-1.5">
                                            @if($t->reported_by)
                                                <span class="font-medium text-slate-700">Pelapor: {{ $t->reported_by }}</span>
                                            @endif
                                            @if($t->contact_phone)
                                                <span class="font-mono text-slate-600">{{ $t->contact_phone }}</span>
                                            @endif
                                            @if($t->contact_email)
                                                <span class="text-slate-600 break-all">{{ $t->contact_email }}</span>
                                            @endif
                                            @php
                                                $ticketAttachments = $t->all_attachments ?? [];
                                            @endphp
                                            @if(count($ticketAttachments) === 1)
                                                <a href="{{ $ticketAttachments[0]['url'] }}" target="_blank" class="text-blue-600 hover:underline font-bold inline-flex items-center gap-0.5">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                                    <span>Lampiran Bukti</span>
                                                </a>
                                            @elseif(count($ticketAttachments) > 1)
                                                <button type="button"
                                                        @click="openDetailModal({{ json_encode($t) }})"
                                                        class="text-blue-600 hover:underline font-bold inline-flex items-center gap-0.5 cursor-pointer">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                                    <span>Lampiran ({{ count($ticketAttachments) }} File)</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-2.5 align-top text-center">
                                        @if(in_array($t->type, ['Preventive Maintenance', 'Preventive']))
                                            <span class="inline-block px-2 py-1 rounded-lg text-[10.5px] font-bold bg-blue-50 text-blue-700 border border-blue-200 leading-tight">
                                                Preventive (PM)
                                            </span>
                                        @elseif(in_array($t->type, ['Corrective Maintenance', 'Corrective', 'Incident']))
                                            <span class="inline-block px-2 py-1 rounded-lg text-[10.5px] font-bold bg-red-50 text-red-700 border border-red-200 leading-tight">
                                                Corrective (CM)
                                            </span>
                                        @else
                                            <span class="inline-block px-2 py-1 rounded-lg text-[10.5px] font-bold bg-slate-100 text-slate-700 border border-slate-200 leading-tight">
                                                {{ $t->type }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 align-top">
                                        @if($t->assignedEngineer)
                                            @php
                                                $nameParts = explode(' ', trim($t->assignedEngineer->name));
                                                $initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
                                            @endphp
                                            <div class="flex items-start gap-2">
                                                <div class="w-6 h-6 rounded-full bg-[#8F0A0D] text-white flex items-center justify-center text-[10px] font-extrabold shrink-0 shadow-2xs mt-0.5">
                                                    {{ $initials }}
                                                </div>
                                                <span class="font-bold text-[#1E293B] text-[12px] leading-snug break-words">{{ $t->assignedEngineer->name }}</span>
                                            </div>
                                        @else
                                            <div class="flex items-center gap-2 text-[#94A3B8]">
                                                <div class="w-6 h-6 rounded-full bg-[#F1F5F9] border border-[#CBD5E1] text-[#94A3B8] flex items-center justify-center text-[10px] font-bold shrink-0">
                                                    -
                                                </div>
                                                <span class="text-[11.5px] font-medium italic leading-snug">Belum Ditugaskan</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-2 align-top text-center text-[11.5px]">
                                        <div class="font-mono font-bold text-[#B91C1C] leading-snug">
                                            {{ $t->sla_deadline ? $t->sla_deadline->format('d M Y') : '—' }}
                                        </div>
                                        @if($t->start_time || $t->end_time || $t->duration_hours !== null)
                                            <div class="text-[10.5px] font-semibold text-slate-600 mt-1">
                                                {{ $t->start_time ?: '—' }} s/d {{ $t->end_time ?: '...' }}
                                            </div>
                                            @if($t->duration_hours !== null)
                                                <div class="text-[10px] font-bold text-blue-700">Durasi: {{ $t->duration_hours }} Jam</div>
                                            @endif
                                        @endif
                                    </td>
                                    </td>
                                    <td class="py-3.5 px-2 align-top text-center">
                                        @if($t->status === 'Resolved')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Resolved
                                            </span>
                                        @elseif($t->status === 'Closed')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-700 border border-slate-300 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                                                Closed
                                            </span>
                                        @elseif($t->status === 'In Progress')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-blue-50 text-blue-700 border border-blue-200 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                                                In Progress
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Open
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 align-top text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            {{-- View Detail --}}
                                            <button type="button"
                                                    @click="openDetailModal({{ json_encode($t) }})"
                                                    title="Lihat Detail Lengkap Tiket"
                                                    aria-label="Lihat Detail Tiket"
                                                    class="p-1.5 rounded-lg text-blue-600 bg-blue-50/80 border border-blue-200 hover:bg-blue-100 hover:border-blue-300 hover:text-blue-800 transition cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </button>

                                            {{-- Update Tiket --}}
                                            <button type="button"
                                                    @click="openUpdateModal({{ json_encode($t) }})"
                                                    title="Update Status / Resolusi"
                                                    aria-label="Update Tiket"
                                                    class="p-1.5 rounded-lg text-[#64748B] bg-white border border-[#CBD5E1] hover:text-[#1E293B] hover:border-[#8F0A0D] hover:bg-[#F8FAFC] transition cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>

                                            {{-- Hapus Tiket --}}
                                            <button type="button"
                                                    @click="confirmDelete({{ json_encode($t) }})"
                                                    title="Hapus Tiket"
                                                    aria-label="Hapus Tiket"
                                                    class="p-1.5 rounded-lg text-[#8F0A0D] bg-white border border-[#CBD5E1] hover:text-red-700 hover:border-red-300 hover:bg-red-50 transition cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-[#64748B] text-[13px]">
                                        Tidak ada data tiket insiden yang sesuai kriteria.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($tickets instanceof \Illuminate\Pagination\LengthAwarePaginator)
                    <div class="p-4 border-t border-[#E2E8F0] bg-white">
                        {{ $tickets->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- MODAL CREATE TICKET (STANDAR HELPDESK & SEVERITY IP-NET SESUAI GAMBAR 2) --}}
    @include('managed_service.partials.modal_ticket_create')

    {{-- MODAL UPDATE STATUS & RESOLUSI TIKET --}}
    <template x-teleport="body">
        <div x-show="isUpdateModalOpen" 
             x-cloak 
             class="fixed inset-0 z-[99999] bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-[#E2E8F0] max-h-[90vh] flex flex-col overflow-hidden my-auto" @click.away="isUpdateModalOpen = false">
                <!-- Fixed Header (Konsisten dengan Catat Log Aktivitas Kerja Baru) -->
                <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-[#F8FAFC] shrink-0">
                    <h3 class="text-[16px] font-bold text-[#1E293B] truncate pr-3" x-text="(activeTicket.ticket_number || '') + (activeTicket.title ? ' - ' + activeTicket.title : '')"></h3>
                    <button type="button" @click="isUpdateModalOpen = false" class="text-[#64748B] hover:text-[#1E293B] p-1.5 rounded-lg hover:bg-[#E2E8F0] transition cursor-pointer shrink-0" title="Tutup">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Form with Scrollable Body & Fixed Footer -->
                <form :action="'/managed-service/tickets/' + activeTicket.id" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')

                    <div class="p-5 sm:p-6 overflow-y-auto space-y-3.5 text-[12.5px] flex-1 min-h-0">
                        <!-- Info Panel Klien / Pelapor (Clean & Consistent IPNET Theme) -->
                        <div x-show="activeTicket.reported_by || activeTicket.contact_email || activeTicket.source === 'External Portal'" 
                             class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2.5 shadow-2xs">
                            <div class="flex items-center justify-between pb-2 border-b border-[#E2E8F0]">
                                <span class="font-bold text-[#1E293B] uppercase tracking-wider text-[11px] flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#8F0A0D]"></span>
                                    <span>Informasi Pelapor (Klien Eksternal)</span>
                                </span>
                                <span class="font-mono text-[11px] font-bold text-[#8F0A0D] bg-red-50 px-2 py-0.5 rounded border border-red-100" x-text="activeTicket.ticket_number"></span>
                            </div>
                            <div class="grid grid-cols-2 gap-3 text-[12px]">
                                <div><span class="text-[#64748B] block text-[10.5px] uppercase font-bold tracking-wider">Instansi</span> <strong class="text-[#1E293B] font-semibold mt-0.5 block truncate" x-text="activeTicket.client_name || '-'"></strong></div>
                                <div><span class="text-[#64748B] block text-[10.5px] uppercase font-bold tracking-wider">Pelapor</span> <strong class="text-[#1E293B] font-semibold mt-0.5 block truncate" x-text="activeTicket.reported_by || '-'"></strong></div>
                                <div><span class="text-[#64748B] block text-[10.5px] uppercase font-bold tracking-wider">Email</span> <span class="text-[#334155] font-medium mt-0.5 block truncate" x-text="activeTicket.contact_email || '-'"></span></div>
                                <div><span class="text-[#64748B] block text-[10.5px] uppercase font-bold tracking-wider">Telepon</span> <span class="text-[#334155] font-medium mt-0.5 block truncate" x-text="activeTicket.contact_phone || '-'"></span></div>
                            </div>
                            <div x-show="(activeTicket.all_attachments && activeTicket.all_attachments.length > 0) || activeTicket.attachment_path" class="pt-2.5 border-t border-[#E2E8F0] space-y-1.5">
                                <span class="text-[10.5px] font-bold uppercase tracking-wider text-[#64748B] block">Surat Tugas / Lampiran Bukti</span>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="(att, aIdx) in ((activeTicket.all_attachments && activeTicket.all_attachments.length > 0) ? activeTicket.all_attachments : (activeTicket.attachment_path ? [{ url: '/storage/' + activeTicket.attachment_path, name: 'Lihat File Lampiran', ext: 'FILE' }] : []))" :key="aIdx">
                                        <a :href="att.url" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-[#1E293B] text-[11.5px] font-bold border border-[#CBD5E1] shadow-2xs transition max-w-full">
                                            <svg class="w-3.5 h-3.5 text-[#8F0A0D] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                            <span class="truncate max-w-[200px]" x-text="att.name || 'Lampiran'"></span>
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-[#475569] uppercase tracking-wider text-[11px] mb-1.5">Judul / Subjek Tiket <span class="text-[#8F0A0D]">*</span></label>
                            <textarea name="title" x-model="activeTicket.title" rows="2" required maxlength="255"
                                      placeholder="Masukkan judul atau ringkasan kendala..."
                                      class="w-full px-3.5 py-2.5 bg-white border border-[#CBD5E1] rounded-xl text-[12.5px] font-semibold text-[#1E293B] leading-relaxed focus:outline-none focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition resize-none"></textarea>
                        </div>

                        <div>
                            <label class="block font-bold text-[#475569] uppercase tracking-wider text-[11px] mb-1.5">Status Tiket <span class="text-[#8F0A0D]">*</span></label>
                            <select name="status" x-model="activeTicket.status" class="w-full px-3.5 py-2.5 bg-white border border-[#CBD5E1] rounded-xl text-[12.5px] font-medium text-[#1E293B] focus:outline-none focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition cursor-pointer">
                                <option value="Open">Open</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Pending Vendor">Pending Vendor / Sparepart</option>
                                <option value="Resolved">Resolved (Terselesaikan)</option>
                                <option value="Closed">Closed (Ditutup)</option>
                            </select>
                        </div>

                        <!-- Waktu & Durasi Penanganan (Sinkron dengan CM Proyek) -->
                        <div class="grid grid-cols-3 gap-2.5 p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <div>
                                <label class="block font-bold text-[#475569] uppercase tracking-wider text-[10px] mb-1">Jam Mulai</label>
                                <input type="time" name="start_time" x-model="activeTicket.start_time" @input="calculateUpdateTicketDuration()"
                                       class="w-full px-2.5 py-1.5 bg-white border border-[#CBD5E1] rounded-lg text-xs font-bold text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                            </div>
                            <div>
                                <label class="block font-bold text-[#475569] uppercase tracking-wider text-[10px] mb-1">Jam Selesai</label>
                                <input type="time" name="end_time" x-model="activeTicket.end_time" @input="calculateUpdateTicketDuration()"
                                       class="w-full px-2.5 py-1.5 bg-white border border-[#CBD5E1] rounded-lg text-xs font-bold text-[#1E293B] outline-none focus:border-[#8F0A0D]">
                            </div>
                            <div>
                                <label class="block font-bold text-[#475569] uppercase tracking-wider text-[10px] mb-1">Durasi (Jam)</label>
                                <input type="number" step="0.1" min="0" name="duration_hours" x-model="activeTicket.duration_hours" placeholder="Otomatis"
                                       class="w-full px-2.5 py-1.5 bg-white border border-[#CBD5E1] rounded-lg text-xs font-bold text-blue-700 outline-none focus:border-[#8F0A0D]">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-[#475569] uppercase tracking-wider text-[11px] mb-1.5">Engineer Pelaksana Lapangan</label>
                            @if($canAssignFieldEngineer ?? false)
                                <select name="assigned_to" x-model="activeTicket.assigned_to" class="w-full px-3.5 py-2.5 bg-white border border-[#CBD5E1] rounded-xl text-[12.5px] font-medium text-[#1E293B] focus:outline-none focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition cursor-pointer">
                                    <option value="">-- Pilih Teknisi --</option>
                                    @foreach($engineers as $eng)
                                        <option value="{{ $eng->id }}">{{ $eng->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <div class="w-full px-3.5 py-2.5 bg-slate-50 border border-dashed border-slate-300 rounded-xl text-[12.5px] font-semibold">
                                    <span :class="activeTicket.assigned_engineer?.name ? 'text-emerald-700 font-bold' : 'text-amber-700'"
                                          x-text="activeTicket.assigned_engineer?.name || 'Menunggu Penugasan Lead Engineer'"></span>
                                </div>
                            @endif
                        </div>

                        <div>
                            <label class="block font-bold text-[#475569] uppercase tracking-wider text-[11px] mb-1.5">Akar Masalah (Root Cause Analysis)</label>
                            <input type="text" name="root_cause" x-model="activeTicket.root_cause" placeholder="Contoh: Kabel fiber optic tertekuk, Memory leak modul X"
                                   class="w-full px-3.5 py-2.5 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-[12.5px] font-medium text-[#1E293B] focus:bg-white focus:outline-none focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition">
                        </div>

                        <div>
                            <label class="block font-bold text-[#475569] uppercase tracking-wider text-[11px] mb-1.5">Catatan Tindakan & Resolusi</label>
                            <textarea name="resolution_notes" x-model="activeTicket.resolution_notes" rows="3" placeholder="Tuliskan tindakan teknis yang telah diambil..."
                                      class="w-full px-3.5 py-2.5 bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl text-[12.5px] font-medium text-[#1E293B] focus:bg-white focus:outline-none focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D]/20 transition resize-none"></textarea>
                        </div>

                        <!-- Kelola Lampiran Bukti (Hapus / Pertahankan / Tambah > 1 File) -->
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2.5">
                            <div class="flex items-center justify-between">
                                <label class="block font-bold text-[#475569] uppercase tracking-wider text-[11px]">
                                    Lampiran Bukti &amp; Dokumen <span class="text-[#94A3B8] font-normal lowercase">(bisa &gt; 1 file)</span>
                                </label>
                                <span class="text-[10.5px] font-semibold text-slate-500"
                                      x-text="getVisibleExistingAttachments().length + ' tersimpan'"></span>
                            </div>

                            <!-- Hidden inputs untuk lampiran lama yang ditandai hapus -->
                            <template x-for="remPath in removedAttachmentPaths" :key="'rem-' + remPath">
                                <input type="hidden" name="remove_attachments[]" :value="remPath">
                            </template>

                            <!-- Daftar Lampiran Saat Ini -->
                            <template x-if="getVisibleExistingAttachments().length > 0">
                                <div class="space-y-1.5">
                                    <template x-for="(att, aIdx) in getVisibleExistingAttachments()" :key="att.path || aIdx">
                                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-white border border-[#CBD5E1] text-[11.5px]">
                                            <a :href="att.url" target="_blank" class="flex items-center gap-1.5 min-w-0 flex-1 text-[#1E293B] hover:text-[#8F0A0D] font-semibold">
                                                <svg class="w-3.5 h-3.5 text-[#8F0A0D] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                                <span class="truncate" x-text="att.name || 'Lampiran'"></span>
                                            </a>
                                            <button type="button"
                                                    @click="markAttachmentRemoved(att.path)"
                                                    title="Hapus lampiran ini"
                                                    class="px-2 py-0.5 rounded-md text-[10.5px] font-bold text-rose-600 hover:bg-rose-50 border border-rose-200 transition cursor-pointer shrink-0">
                                                Hapus
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <!-- Upload Lampiran Baru (Multiple) -->
                            <div>
                                <label class="w-full p-3 rounded-xl border border-dashed border-[#CBD5E1] hover:border-[#8F0A0D] bg-white flex items-center gap-3 cursor-pointer transition">
                                    <div class="w-8 h-8 rounded-lg bg-red-50 text-[#8F0A0D] flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-[#1E293B] text-[12px]">Tambah Lampiran Baru (Bisa Pilih &gt; 1 File)</div>
                                        <div class="text-[10.5px] text-[#94A3B8]">JPG, PNG, WEBP, PDF, DOC, DOCX, atau ZIP (Maks 10MB/file)</div>
                                    </div>
                                    <input type="file"
                                           name="attachments[]"
                                           x-ref="updateAttachmentsInput"
                                           multiple
                                           accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.zip"
                                           @change="handleUpdateFilesChange($event)"
                                           class="hidden">
                                </label>

                                <template x-if="newUpdateFiles.length > 0">
                                    <div class="mt-2 space-y-1">
                                        <template x-for="(nf, nIdx) in newUpdateFiles" :key="'new-' + nIdx">
                                            <div class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900">
                                                <span class="truncate font-semibold" x-text="'+ ' + nf.name"></span>
                                                <button type="button"
                                                        @click="removeNewUpdateFile(nIdx)"
                                                        class="text-rose-600 hover:underline font-bold shrink-0 cursor-pointer">
                                                    Batal
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Fixed Footer -->
                    <div class="flex items-center justify-end gap-2.5 p-4 px-6 border-t border-[#E2E8F0] bg-[#F8FAFC] shrink-0">
                        <button type="button" @click="isUpdateModalOpen = false" class="px-4 py-2.5 text-[12.5px] font-bold text-[#475569] hover:bg-[#F1F5F9] border border-[#CBD5E1] rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="btn-ipnet-gradient px-5 py-2.5 text-[12.5px] font-bold rounded-xl shadow-md cursor-pointer">
                            Simpan Pembaruan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- MODAL KONFIRMASI HAPUS TIKET (POPUP) --}}
    <template x-teleport="body">
        <div x-show="isDeleteModalOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-[#0F172A]/60 z-[99999] flex items-center justify-center p-4 backdrop-blur-xs"
             @click.self="isDeleteModalOpen = false"
             @keydown.escape.window="isDeleteModalOpen = false">

            <div class="bg-white rounded-2xl w-[420px] max-w-full p-6 text-left shadow-[0_20px_60px_rgba(15,23,42,0.25)] border border-[#E2E8F0] animate-fade-in-up">
                <div class="w-12 h-12 rounded-full bg-[#FEF2F2] flex items-center justify-center mx-auto mb-4 text-[#8F0A0D]">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>

                <h3 class="text-center font-display text-[16px] font-bold text-[#1E293B] mb-1.5">Yakin Hapus Tiket?</h3>
                <p class="text-center text-[12.5px] text-[#64748B] mb-6 break-words">
                    Apakah Anda yakin ingin menghapus tiket <strong class="text-[#1E293B]" x-text="ticketToDelete ? ticketToDelete.ticket_number : ''"></strong> (<span x-text="ticketToDelete ? ticketToDelete.title : ''"></span>)? Tindakan ini tidak dapat dibatalkan.
                </p>

                <form :action="'/managed-service/tickets/' + (ticketToDelete ? ticketToDelete.id : '')" method="POST">
                    @csrf
                    @method('DELETE')
                    <div class="flex gap-2.5">
                        <button type="button"
                                @click="isDeleteModalOpen = false"
                                class="flex-1 py-2.5 px-4 rounded-xl bg-white text-[#334155] border border-[#CBD5E1] font-bold text-[12.5px] hover:bg-[#F8FAFC] transition cursor-pointer text-center">
                            Batal
                        </button>
                        <button type="submit"
                                class="flex-1 py-2.5 px-4 rounded-xl btn-ipnet-gradient font-bold text-[12.5px] transition cursor-pointer shadow-md text-white text-center">
                            Ya, Hapus
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- MODAL DETAIL TIKET (RAPI, KONSISTEN & MENDUKUNG MULTIPLE LAMPIRAN) --}}
    <template x-teleport="body">
        <div x-show="isDetailModalOpen" 
             x-cloak 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[99999] bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-[#E2E8F0] my-auto flex flex-col overflow-hidden max-h-[90vh]" 
                 @click.away="isDetailModalOpen = false"
                 @keydown.escape.window="isDetailModalOpen = false">
                
                <!-- Fixed Header Modal -->
                <div class="px-6 py-4 border-b border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-red-50 text-[#8F0A0D] flex items-center justify-center shrink-0 border border-red-200/80 shadow-2xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-[11px] font-black text-[#8F0A0D] bg-red-50 px-2 py-0.5 rounded-md border border-red-200" x-text="activeTicket.ticket_number || '#TIKET'"></span>
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full border"
                                      :class="{
                                          'bg-emerald-50 text-emerald-700 border-emerald-200': activeTicket.status === 'Resolved',
                                          'bg-slate-100 text-slate-700 border-slate-300': activeTicket.status === 'Closed',
                                          'bg-blue-50 text-blue-700 border-blue-200': activeTicket.status === 'In Progress',
                                          'bg-purple-50 text-purple-700 border-purple-200': activeTicket.status === 'Pending Vendor',
                                          'bg-amber-50 text-amber-700 border-amber-200': !activeTicket.status || activeTicket.status === 'Open'
                                      }"
                                      x-text="activeTicket.status || 'Open'"></span>
                                <span class="text-[10.5px] font-extrabold px-2 py-0.5 rounded-md border"
                                      :class="(() => {
                                          const p = (activeTicket.priority || '').toLowerCase();
                                          if (p.includes('critical') || p.includes('p1')) return 'bg-red-50 text-[#8F0A0D] border-red-200';
                                          if (p.includes('major') || p.includes('high') || p.includes('p2')) return 'bg-orange-50 text-orange-700 border-orange-200';
                                          if (p.includes('minor') || p.includes('medium') || p.includes('p3')) return 'bg-amber-50 text-amber-800 border-amber-200';
                                          return 'bg-blue-50 text-blue-700 border-blue-200';
                                      })()"
                                      x-text="(activeTicket.priority || 'P3 - Minor').toUpperCase()"></span>
                            </div>
                            <h3 class="text-[15.5px] font-extrabold text-[#1E293B] truncate mt-1" x-text="activeTicket.title"></h3>
                        </div>
                    </div>
                    <button type="button" @click="isDetailModalOpen = false" class="text-slate-400 hover:text-slate-700 p-2 rounded-xl hover:bg-slate-200/70 transition cursor-pointer shrink-0" title="Tutup Modal">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Scrollable Body Content -->
                <div class="p-5 sm:p-6 overflow-y-auto space-y-4 text-[12.5px] flex-1">
                    
                    <!-- 1. Ringkasan Key Metrics -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-center flex flex-col justify-center">
                            <span class="text-[10px] font-bold text-[#64748B] uppercase tracking-wider block">Tipe Layanan</span>
                            <span class="font-extrabold text-[#1E293B] text-[12.5px] mt-1 block truncate" x-text="activeTicket.type || 'Corrective (CM)'"></span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-center flex flex-col justify-center">
                            <span class="text-[10px] font-bold text-[#64748B] uppercase tracking-wider block">Kategori</span>
                            <span class="font-extrabold text-[#1E293B] text-[12.5px] mt-1 block truncate" x-text="activeTicket.category || 'Incident'"></span>
                        </div>
                        <div class="p-3.5 rounded-xl text-center border flex flex-col justify-center"
                             :class="activeTicket.sla_met || activeTicket.sla_met === null ? 'bg-emerald-50/70 border-emerald-200 text-emerald-800' : 'bg-red-50/70 border-red-200 text-red-800'">
                            <span class="text-[10px] font-bold uppercase tracking-wider block">Kepatuhan SLA</span>
                            <span class="font-extrabold text-[12.5px] mt-1 block" x-text="activeTicket.sla_met || activeTicket.sla_met === null ? '✓ SLA Terpenuhi' : '✕ SLA Breach'"></span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-center flex flex-col justify-center">
                            <span class="text-[10px] font-bold text-[#64748B] uppercase tracking-wider block">Durasi MTTR</span>
                            <span class="font-extrabold text-[#8F0A0D] text-[12.5px] mt-1 block" x-text="(activeTicket.duration_hours || '0') + ' Jam'"></span>
                        </div>
                    </div>

                    <!-- 2. Informasi Klien, Proyek & Teknisi -->
                    <div class="p-4 rounded-xl border border-[#E2E8F0] bg-white space-y-3">
                        <h4 class="text-[11px] font-bold uppercase text-[#64748B] tracking-wider flex items-center gap-1.5 border-b border-slate-100 pb-2">
                            <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span>Customer, Proyek &amp; Penugasan</span>
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <span class="text-[11px] text-[#64748B] block mb-0.5">Customer / Klien</span>
                                <span class="font-bold text-[#1E293B] text-[13px] block" x-text="activeTicket.client_name || '-'"></span>
                            </div>
                            <div>
                                <span class="text-[11px] text-[#64748B] block mb-0.5">Proyek Terkait</span>
                                <span class="font-bold text-[#8F0A0D] text-[13px] block" x-text="activeTicket.project?.name || activeTicket.asset?.project?.name || 'Proyek Standar'"></span>
                            </div>
                            <div>
                                <span class="text-[11px] text-[#64748B] block mb-0.5">Pelapor &amp; Kontak</span>
                                <span class="font-bold text-[#1E293B] block" x-text="activeTicket.reported_by || '-'"></span>
                                <span class="text-[11px] text-[#64748B] block mt-0.5 break-all" x-text="[activeTicket.contact_phone, activeTicket.contact_email].filter(Boolean).join(' • ')"></span>
                            </div>
                            <div>
                                <span class="text-[11px] text-[#64748B] block mb-0.5">Teknisi PIC Ditugaskan</span>
                                <span class="block"
                                      :class="activeTicket.assigned_engineer?.name ? 'font-bold text-emerald-700 text-[13px]' : 'font-semibold text-slate-400 italic text-[12.5px]'"
                                      x-text="activeTicket.assigned_engineer?.name || 'Belum Ditugaskan'"></span>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Perangkat Jaringan (Asset CI) Terkait -->
                    <template x-if="activeTicket.asset">
                        <div class="p-4 rounded-xl border border-blue-200/80 bg-blue-50/40 space-y-2.5">
                            <h4 class="text-[11px] font-bold uppercase text-blue-900 tracking-wider flex items-center gap-1.5 border-b border-blue-100 pb-2">
                                <svg class="w-3.5 h-3.5 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                <span>Perangkat / CI Terdampak</span>
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                <div>
                                    <span class="text-[10.5px] text-slate-500 block">Perangkat &amp; Brand</span>
                                    <span class="font-bold text-slate-800" x-text="(activeTicket.asset?.device_name || activeTicket.asset?.model || '-') + ' (' + (activeTicket.asset?.brand || '-') + ')'"></span>
                                </div>
                                <div>
                                    <span class="text-[10.5px] text-slate-500 block">Serial Number</span>
                                    <span class="font-mono font-bold text-slate-700" x-text="activeTicket.asset?.serial_number || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10.5px] text-slate-500 block">IP Address &amp; Lokasi</span>
                                    <span class="font-mono font-bold text-[#8F0A0D]" x-text="activeTicket.asset?.ip_address || '-'"></span>
                                    <span class="text-[11px] text-slate-500 block truncate" x-text="activeTicket.asset?.location_site || '-'"></span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- 4. Waktu Insiden & SLA Timeline -->
                    <div class="p-4 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] space-y-2.5">
                        <h4 class="text-[11px] font-bold uppercase text-[#64748B] tracking-wider flex items-center gap-1.5 border-b border-slate-200/70 pb-2">
                            <svg class="w-3.5 h-3.5 text-[#64748B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Waktu Penanganan &amp; Timeline SLA</span>
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <span class="text-[10.5px] text-[#64748B] block mb-0.5">Waktu Kejadian / Lapor</span>
                                <span class="font-bold text-[#1E293B]" x-text="activeTicket.incident_date ? new Date(activeTicket.incident_date).toLocaleString('id-ID', {day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute:'2-digit'}) : '-'"></span>
                            </div>
                            <div>
                                <span class="text-[10.5px] text-[#64748B] block mb-0.5">Batas Waktu SLA (Deadline)</span>
                                <span class="font-bold text-amber-700" x-text="activeTicket.sla_deadline ? new Date(activeTicket.sla_deadline).toLocaleString('id-ID', {day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute:'2-digit'}) : '-'"></span>
                            </div>
                            <div>
                                <span class="text-[10.5px] text-[#64748B] block mb-0.5">Waktu Resolusi (Resolved At)</span>
                                <span class="font-bold text-emerald-700" x-text="activeTicket.resolved_at ? new Date(activeTicket.resolved_at).toLocaleString('id-ID', {day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute:'2-digit'}) : (activeTicket.status === 'Resolved' || activeTicket.status === 'Closed' ? 'Terselesaikan' : 'Masih Berjalan')"></span>
                            </div>
                        </div>
                    </div>

                    <!-- 5. Deskripsi Insiden & Keluhan -->
                    <div class="p-4 rounded-xl border border-[#E2E8F0] bg-white space-y-2">
                        <span class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider block">Deskripsi Masalah / Keluhan</span>
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-slate-700 leading-relaxed whitespace-pre-line text-xs font-medium"
                             x-text="activeTicket.description || 'Tidak ada deskripsi rinci.'"></div>
                    </div>

                    <!-- 6. Lampiran Bukti & Dokumen Pendukung -->
                    <div class="p-4 rounded-xl border border-[#E2E8F0] bg-white space-y-2.5">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <span class="text-[11px] font-bold text-[#64748B] uppercase tracking-wider flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#8F0A0D]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                <span>Lampiran Bukti &amp; Dokumen Pendukung</span>
                            </span>
                            <span class="text-[10.5px] font-bold text-slate-500"
                                  x-text="(activeTicket.all_attachments || []).length > 0 ? ((activeTicket.all_attachments || []).length + ' File') : ''"></span>
                        </div>
                        <template x-if="(activeTicket.all_attachments && activeTicket.all_attachments.length > 0) || activeTicket.attachment_path">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <template x-for="(att, idx) in ((activeTicket.all_attachments && activeTicket.all_attachments.length > 0) ? activeTicket.all_attachments : [{ url: '/storage/' + activeTicket.attachment_path, name: 'Lampiran Bukti Tiket', ext: 'FILE', size: null }])" :key="idx">
                                    <a :href="att.url"
                                       target="_blank"
                                       class="flex items-center justify-between gap-2.5 p-3 rounded-xl border border-slate-200 bg-[#F8FAFC] hover:border-[#8F0A0D] hover:bg-red-50/30 transition group">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-extrabold bg-red-50 text-[#8F0A0D] border border-red-200 uppercase shrink-0"
                                                  x-text="att.ext || 'FILE'"></span>
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-slate-800 group-hover:text-[#8F0A0D] truncate" x-text="att.name || 'Lampiran Bukti'"></div>
                                                <div class="text-[10px] text-slate-400" x-show="att.size" x-text="att.size ? (att.size < 1048576 ? Math.round(att.size / 1024) + ' KB' : (att.size / 1048576).toFixed(2) + ' MB') : ''"></div>
                                            </div>
                                        </div>
                                        <span class="text-[11px] font-bold text-[#8F0A0D] shrink-0">Buka &rarr;</span>
                                    </a>
                                </template>
                            </div>
                        </template>
                        <template x-if="(!activeTicket.all_attachments || activeTicket.all_attachments.length === 0) && !activeTicket.attachment_path">
                            <div class="text-xs text-slate-400 italic py-1">
                                Belum ada file lampiran pendukung pada tiket ini.
                            </div>
                        </template>
                    </div>

                    <!-- 7. Root Cause (Penyebab Masalah) -->
                    <template x-if="activeTicket.root_cause">
                        <div class="p-4 rounded-xl border border-amber-200/80 bg-amber-50/50 space-y-1.5">
                            <span class="text-[11px] font-bold text-amber-800 uppercase tracking-wider block">Akar Masalah (Root Cause)</span>
                            <div class="text-amber-900 leading-relaxed whitespace-pre-line text-xs font-medium"
                                 x-text="activeTicket.root_cause"></div>
                        </div>
                    </template>

                    <!-- 8. Resolution Notes (Tindakan Solusi) -->
                    <template x-if="activeTicket.resolution_notes">
                        <div class="p-4 rounded-xl border border-emerald-200/80 bg-emerald-50/50 space-y-1.5">
                            <span class="text-[11px] font-bold text-emerald-800 uppercase tracking-wider block">Catatan Resolusi / Tindakan Perbaikan</span>
                            <div class="text-emerald-900 leading-relaxed whitespace-pre-line text-xs font-medium"
                                 x-text="activeTicket.resolution_notes"></div>
                        </div>
                    </template>

                </div>

                <!-- Fixed Footer Modal -->
                <div class="px-6 py-3.5 border-t border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between gap-3 shrink-0">
                    <button type="button" 
                            @click="isDetailModalOpen = false; openUpdateModal(activeTicket)" 
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#8F0A0D] hover:bg-[#73080A] text-white font-bold text-xs shadow-xs transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Update Status / Resolusi Tiket Ini</span>
                    </button>
                    <button type="button" 
                            @click="isDetailModalOpen = false" 
                            class="px-5 py-2 rounded-xl bg-white text-slate-700 border border-slate-300 font-bold text-xs hover:bg-slate-50 transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
    function ticketManager() {
        return {
            isCreateModalOpen: {{ (isset($errors) && $errors->any()) ? 'true' : 'false' }},
            isUpdateModalOpen: false,
            isDeleteModalOpen: false,
            isDetailModalOpen: false,
            activeTicket: {},
            ticketToDelete: null,
            removedAttachmentPaths: [],
            newUpdateFiles: [],
            openCreateModal() {
                this.isCreateModalOpen = true;
            },
            openDetailModal(ticket) {
                this.activeTicket = { ...ticket };
                this.isDetailModalOpen = true;
            },
            openUpdateModal(ticket) {
                this.activeTicket = { ...ticket };
                if (!this.activeTicket.start_time && this.activeTicket.incident_date) {
                    this.activeTicket.start_time = String(this.activeTicket.incident_date).substring(11, 16) || '';
                }
                this.removedAttachmentPaths = [];
                this.newUpdateFiles = [];
                if (this.$refs.updateAttachmentsInput) {
                    this.$refs.updateAttachmentsInput.value = '';
                }
                this.isUpdateModalOpen = true;
            },
            calculateUpdateTicketDuration() {
                if (this.activeTicket.start_time && this.activeTicket.end_time) {
                    const [sh, sm] = this.activeTicket.start_time.split(':').map(Number);
                    const [eh, em] = this.activeTicket.end_time.split(':').map(Number);
                    let diffMins = (eh * 60 + em) - (sh * 60 + sm);
                    if (diffMins < 0) diffMins += 24 * 60;
                    this.activeTicket.duration_hours = (diffMins / 60).toFixed(1);
                }
            },
            getVisibleExistingAttachments() {
                const raw = (this.activeTicket.all_attachments && this.activeTicket.all_attachments.length > 0)
                    ? this.activeTicket.all_attachments
                    : (this.activeTicket.attachment_path ? [{
                        path: this.activeTicket.attachment_path,
                        url: '/storage/' + String(this.activeTicket.attachment_path).replace(/^\/+/, ''),
                        name: String(this.activeTicket.attachment_path).split('/').pop() || 'Lampiran Bukti'
                    }] : []);
                return raw.filter(att => {
                    const p = String(att.path || '').replace(/^\/+/, '');
                    return !this.removedAttachmentPaths.includes(p);
                });
            },
            markAttachmentRemoved(path) {
                const clean = String(path || '').replace(/^\/+/, '');
                if (clean && !this.removedAttachmentPaths.includes(clean)) {
                    this.removedAttachmentPaths.push(clean);
                }
            },
            handleUpdateFilesChange(event) {
                const files = Array.from(event.target.files || []);
                this.newUpdateFiles = files.map(f => ({ name: f.name, size: f.size, file: f }));
            },
            removeNewUpdateFile(idx) {
                this.newUpdateFiles.splice(idx, 1);
                const input = this.$refs.updateAttachmentsInput;
                if (input && typeof DataTransfer !== 'undefined') {
                    const dt = new DataTransfer();
                    this.newUpdateFiles.forEach(item => {
                        if (item.file) dt.items.add(item.file);
                    });
                    input.files = dt.files;
                }
            },
            confirmDelete(ticket) {
                this.ticketToDelete = ticket;
                this.isDeleteModalOpen = true;
            }
        }
    }
</script>
@endsection
