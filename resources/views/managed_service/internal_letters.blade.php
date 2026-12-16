@extends('layouts.app')

@section('title', 'Internal Letters - Managed Service')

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
<div class="flex h-screen overflow-hidden bg-[#F8FAFC] font-sans" x-data="internalLettersPage()" x-cloak>
    @include('components.sidebar')

    <div class="flex-1 min-w-0 overflow-y-auto">
        {{-- Top Header Bar --}}
        <header class="bg-white border-b border-slate-200 px-6 lg:px-8 py-4 sticky top-0 z-20 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <h1 class="text-xl font-bold text-[#1E293B] tracking-tight truncate">Internal Letters</h1>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-[#8F0A0D] text-white flex items-center justify-center font-bold text-xs shadow-xs">
                        {{ strtoupper(substr(auth()->user()->name ?? 'MS', 0, 2)) }}
                    </div>
                    <div class="hidden sm:block text-left">
                        <div class="text-xs font-bold text-[#1E293B] leading-tight">{{ auth()->user()->name ?? 'Managed Service' }}</div>
                        <div class="text-[10.5px] text-slate-500 font-medium">{{ auth()->user()->role_label ?? 'Managed Service' }}</div>
                    </div>
                </div>
            </div>
        </header>

        <main class="p-5 lg:p-8 max-w-[1440px] mx-auto space-y-5">
            {{-- Flash Notifications --}}
            @if(session('success'))
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif
            @if(session('error'))
                <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold flex items-center gap-2">
                    <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
                    <div class="font-bold">Gagal menyimpan data surat:</div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Page Hero Card --}}
            <div class="ipnet-card p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#8F0A0D]">
                        <span class="w-2 h-2 rounded-full bg-[#8F0A0D]"></span>
                        <span>Managed Service &bull; Internal Correspondence</span>
                    </div>
                    <h2 class="text-xl font-bold text-[#1E293B] mt-1 tracking-tight">Internal Letters</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Pencatatan, penomoran, dan arsip surat internal Managed Service (Surat Tugas, BAPP, BAST, BASO, dan lainnya).</p>
                </div>

                <button type="button" @click="openCreateModal()"
                        class="btn-ipnet-gradient inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold shadow-sm cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Surat</span>
                </button>
            </div>

            {{-- Filter Bar --}}
            <div class="ipnet-card p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div class="lg:col-span-2 space-y-1">
                        <label class="block text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Cari Surat</label>
                        <div class="relative">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" x-model="filters.search" placeholder="Cari No Surat, Keperluan, atau User..."
                                   class="w-full text-xs pl-9 pr-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Tipe Surat</label>
                        <select x-model="filters.tipe" class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-700">
                            <option value="">Semua Tipe</option>
                            <template x-for="tp in availableTypes" :key="tp">
                                <option :value="tp" x-text="tp"></option>
                            </template>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Bulan</label>
                        <select x-model="filters.bulan" class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-700">
                            <option value="">Semua Bulan</option>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}">Bulan {{ $m }}</option>
                            @endfor
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Nama Request</label>
                        <select x-model="filters.requester" class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-700">
                            <option value="">Semua Request</option>
                            @foreach($msMembers ?? [] as $m)
                                <option value="{{ $m->name }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="flex-1 space-y-1">
                            <label class="block text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Tahun</label>
                            <select x-model="filters.tahun" class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-700">
                                <option value="">Semua</option>
                                <template x-for="yr in availableYears" :key="yr">
                                    <option :value="String(yr)" x-text="yr"></option>
                                </template>
                            </select>
                        </div>
                        <button type="button" @click="resetFilters()"
                                class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 transition cursor-pointer shrink-0">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            {{-- Table Card --}}
            <div class="ipnet-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-2 bg-white">
                    <div class="flex items-center gap-2.5">
                        <h3 class="text-sm font-bold text-[#1E293B]">Daftar Surat Internal</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold"
                              x-text="filteredLetters.length + ' Data'"></span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3 px-4 w-14 text-center">No</th>
                                <th class="py-3 px-3 w-16 text-center">Bulan</th>
                                <th class="py-3 px-4 whitespace-nowrap">Tanggal Surat</th>
                                <th class="py-3 px-4 whitespace-nowrap">Tipe Surat</th>
                                <th class="py-3 px-4 whitespace-nowrap">No Surat</th>
                                <th class="py-3 px-4 min-w-[240px]">Keperluan Surat</th>
                                <th class="py-3 px-4 whitespace-nowrap">User</th>
                                <th class="py-3 px-4 whitespace-nowrap">Nama Request</th>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <template x-for="(item, idx) in filteredLetters" :key="item.id">
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3 px-4 text-center font-bold text-slate-500" x-text="idx + 1"></td>
                                    <td class="py-3 px-3 text-center font-semibold text-slate-700" x-text="item.bulan"></td>
                                    <td class="py-3 px-4 whitespace-nowrap font-semibold text-slate-700" x-text="item.tanggal_display"></td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                              :class="tipeBadgeClass(item.tipe_surat)"
                                              x-text="item.tipe_surat"></span>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap font-bold text-[#1E293B]" x-text="item.no_surat"></td>
                                    <td class="py-3 px-4 text-slate-700 whitespace-pre-line leading-relaxed" x-text="item.keperluan_surat"></td>
                                    <td class="py-3 px-4 whitespace-nowrap font-semibold text-slate-800" x-text="item.user_client"></td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200"
                                              x-text="item.nama_request"></span>
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center justify-center gap-1.5">
                                            {{-- View Surat --}}
                                            <button type="button" @click="openViewModal(item)" title="View Surat"
                                                    class="w-7 h-7 rounded-lg border border-red-200 bg-red-50 text-[#8F0A0D] hover:bg-[#8F0A0D] hover:text-white flex items-center justify-center transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </button>

                                            {{-- Edit --}}
                                            <button type="button" @click="openEditModal(item)" title="Edit Surat"
                                                    class="w-7 h-7 rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white flex items-center justify-center transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                                </svg>
                                            </button>

                                            {{-- Hapus --}}
                                            <button type="button" @click="openDeleteModal(item)" title="Hapus Surat"
                                                    class="w-7 h-7 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-600 hover:text-white flex items-center justify-center transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <tr x-show="filteredLetters.length === 0">
                                <td colspan="9" class="py-12 text-center text-xs text-slate-400">
                                    Belum ada data Internal Letters yang sesuai filter. Klik <strong>+ Tambah Surat</strong> untuk mencatat surat baru.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    {{-- =================================================================== --}}
    {{-- MODAL TAMBAH / EDIT SURAT INTERNAL                                  --}}
    {{-- =================================================================== --}}
    <template x-teleport="body">
        <div x-show="showFormModal" x-cloak
             class="fixed inset-0 z-50 bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
             @keydown.escape.window="showFormModal = false">
            <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-[#CBD5E1] max-h-[90vh] flex flex-col overflow-hidden"
                 @click.outside="showFormModal = false">
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-red-50 border border-red-200 flex items-center justify-center text-[#8F0A0D]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-[#1E293B]" x-text="isEditing ? 'Edit Internal Letter' : 'Tambah Internal Letter'"></h3>
                            <p class="text-[11px] text-slate-500">Catat nomor surat, keperluan, user/klien, dan unggah file surat.</p>
                        </div>
                    </div>
                    <button type="button" @click="showFormModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Form --}}
                <form :action="isEditing ? ('{{ url('/managed-service/internal-letters') }}/' + form.id) : '{{ route('ms.internal_letters.store') }}'"
                      method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 overflow-hidden m-0">
                    @csrf
                    <template x-if="isEditing">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            {{-- Tanggal Surat --}}
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Tanggal Surat <span class="text-red-500">*</span></label>
                                <input type="date" name="tanggal_surat" x-model="form.tanggal_surat" @change="syncBulanFromDate()" required
                                       class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white">
                            </div>

                            {{-- Bulan --}}
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Bulan <span class="text-red-500">*</span></label>
                                <select name="bulan" x-model="form.bulan" @change="if(!isEditing) generateNoSurat()" required
                                        class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-800">
                                    @for($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}">{{ $m }} ({{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }})</option>
                                    @endfor
                                </select>
                            </div>

                            {{-- Tipe Surat --}}
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Tipe Surat <span class="text-red-500">*</span></label>
                                <input type="hidden" name="tipe_surat" :value="resolvedTipeSurat">
                                <select x-model="form.tipe_mode" @change="if(!isEditing) generateNoSurat()" required
                                        class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-800">
                                    <template x-for="tp in availableTypes" :key="tp">
                                        <option :value="tp" x-text="tp"></option>
                                    </template>
                                    <option value="__custom__">+ Tambah Tipe Surat Manual</option>
                                </select>
                                <template x-if="form.tipe_mode === '__custom__'">
                                    <input type="text" x-model="form.custom_tipe" @input="if(!isEditing) generateNoSurat()" required
                                           placeholder="Ketik tipe surat manual, misal: BAKL / Memo"
                                           class="mt-1.5 w-full text-xs px-3 py-2 border border-[#8F0A0D]/50 rounded-xl bg-red-50/30 focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none font-semibold text-slate-800">
                                </template>
                            </div>

                            {{-- Nama Request --}}
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Nama Request <span class="text-red-500">*</span></label>
                                <select name="nama_request" x-model="form.nama_request" required
                                        class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-800">
                                    @forelse($msMembers ?? [] as $m)
                                        <option value="{{ $m->name }}">{{ $m->name }}</option>
                                    @empty
                                        <option value="{{ auth()->user()->name ?? 'Eris Maryon' }}">{{ auth()->user()->name ?? 'Eris Maryon' }}</option>
                                    @endforelse
                                </select>
                            </div>
                        </div>

                        {{-- No Surat --}}
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <label class="block text-xs font-bold text-slate-700">No Surat <span class="text-red-500">*</span></label>
                                <button type="button" @click="generateNoSurat()"
                                        class="text-[11px] font-bold text-[#8F0A0D] hover:underline cursor-pointer">
                                    Auto-Generate Format Nomor
                                </button>
                            </div>
                            <input type="text" name="no_surat" x-model="form.no_surat" required
                                   placeholder="Contoh: 08/SPK/MTN-IPN1/IX/2026"
                                   class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none font-semibold text-slate-800">
                        </div>

                        {{-- User / Klien --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">User (Customer / Klien) <span class="text-red-500">*</span></label>
                            <input type="text" name="user_client" x-model="form.user_client" list="msClientList" required
                                   placeholder="Contoh: Adira, LG Sinarmas"
                                   class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none">
                            <datalist id="msClientList">
                                @foreach($clientSuggestions ?? [] as $cl)
                                    <option value="{{ $cl }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        {{-- Keperluan Surat --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Keperluan Surat <span class="text-red-500">*</span></label>
                            <textarea name="keperluan_surat" x-model="form.keperluan_surat" rows="3" required
                                      placeholder="Contoh: Unmounting QFX5120-48T & PM Fisik"
                                      class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none"></textarea>
                        </div>

                        {{-- Upload File Surat --}}
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700">
                                Input / Upload Surat <span class="text-slate-400 font-normal">(PDF, DOC, DOCX, JPG, PNG &bull; Maks. 20MB)</span>
                            </label>
                            <div class="p-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
                                <input type="file" name="file_surat" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                       @change="form.selectedFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                       class="text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100 cursor-pointer">
                                <template x-if="isEditing && form.existing_file_name && !form.selectedFileName">
                                    <span class="text-[11px] text-emerald-700 font-semibold truncate" x-text="'File saat ini: ' + form.existing_file_name"></span>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2.5 shrink-0">
                        <button type="button" @click="showFormModal = false"
                                class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="btn-ipnet-gradient px-5 py-2 rounded-xl text-xs font-bold shadow-sm cursor-pointer">
                            <span x-text="isEditing ? 'Simpan Perubahan' : 'Simpan Surat'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- =================================================================== --}}
    {{-- MODAL VIEW SURAT                                                    --}}
    {{-- =================================================================== --}}
    <template x-teleport="body">
        <div x-show="showViewModal" x-cloak
             class="fixed inset-0 z-50 bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
             @keydown.escape.window="showViewModal = false">
            <div class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl border border-[#CBD5E1] max-h-[90vh] flex flex-col overflow-hidden"
                 @click.outside="showViewModal = false">
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between shrink-0">
                    <div class="min-w-0">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8F0A0D]" x-text="viewItem?.tipe_surat || 'Internal Letter'"></div>
                        <h3 class="text-base font-bold text-[#1E293B] truncate" x-text="viewItem?.no_surat || '-'"></h3>
                    </div>
                    <button type="button" @click="showViewModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200 transition cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Body --}}
                <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <div>
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Tanggal Surat</div>
                            <div class="font-bold text-slate-800 mt-0.5" x-text="viewItem?.tanggal_display || '-'"></div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Bulan</div>
                            <div class="font-bold text-slate-800 mt-0.5" x-text="viewItem?.bulan || '-'"></div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-slate-400 uppercase">User / Klien</div>
                            <div class="font-bold text-slate-800 mt-0.5" x-text="viewItem?.user_client || '-'"></div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Nama Request</div>
                            <div class="font-bold text-slate-800 mt-0.5" x-text="viewItem?.nama_request || '-'"></div>
                        </div>
                        <div class="col-span-2 sm:col-span-4 pt-2 border-t border-slate-200/80">
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Keperluan Surat</div>
                            <div class="font-medium text-slate-700 mt-0.5 whitespace-pre-line" x-text="viewItem?.keperluan_surat || '-'"></div>
                        </div>
                    </div>

                    {{-- Preview Dokumen --}}
                    <template x-if="viewItem && viewItem.file_url">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-700 truncate" x-text="'Dokumen: ' + (viewItem.file_name || 'Surat')"></span>
                                <a :href="viewItem.file_url" target="_blank" download
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#8F0A0D] hover:bg-[#73080A] text-white text-xs font-bold transition shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Unduh / Buka</span>
                                </a>
                            </div>

                            <template x-if="viewItem.is_pdf">
                                <iframe :src="viewItem.file_url" class="w-full h-[420px] rounded-xl border border-slate-200 bg-slate-100"></iframe>
                            </template>

                            <template x-if="viewItem.is_image">
                                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex justify-center">
                                    <img :src="viewItem.file_url" :alt="viewItem.file_name" class="max-h-[420px] rounded-lg object-contain">
                                </div>
                            </template>

                            <template x-if="!viewItem.is_pdf && !viewItem.is_image">
                                <div class="p-6 rounded-xl border border-slate-200 bg-slate-50 text-center space-y-2">
                                    <p class="text-xs text-slate-600 font-medium">Preview langsung tidak tersedia untuk format file ini. Klik tombol <strong>Unduh / Buka</strong> di atas untuk melihat dokumen.</p>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!viewItem || !viewItem.file_url">
                        <div class="p-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 text-center text-xs text-slate-500">
                            Belum ada file surat yang diunggah untuk data ini.
                        </div>
                    </template>
                </div>

                {{-- Footer --}}
                <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end shrink-0">
                    <button type="button" @click="showViewModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700 transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </template>

    {{-- =================================================================== --}}
    {{-- MODAL KONFIRMASI HAPUS                                              --}}
    {{-- =================================================================== --}}
    <template x-teleport="body">
        <div x-show="showDeleteModal" x-cloak
             class="fixed inset-0 z-50 bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-4"
             @keydown.escape.window="showDeleteModal = false">
            <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-[#CBD5E1] overflow-hidden p-6 space-y-4"
                 @click.outside="showDeleteModal = false">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-[#1E293B]">Hapus Surat Internal?</h4>
                        <p class="text-xs text-slate-500 mt-1">Data surat <strong class="text-slate-700" x-text="deleteItem?.no_surat"></strong> akan dihapus permanen.</p>
                    </div>
                </div>
                <form :action="'{{ url('/managed-service/internal-letters') }}/' + (deleteItem?.id || 0)" method="POST" class="flex justify-end gap-2.5 m-0">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="showDeleteModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </template>
</div>

@push('scripts')
<script>
    function internalLettersPage() {
        const allLetters = @json($letters ?? []);
        const years = [...new Set(allLetters.map(l => l.tahun).filter(Boolean))].sort((a, b) => b - a);
        if (years.length === 0) {
            years.push(new Date().getFullYear());
        }
        const defaultTypes = ['Surat Tugas', 'BAPP', 'BAST', 'BASO'];
        const extraTypes = [...new Set(allLetters.map(l => l.tipe_surat).filter(t => t && !defaultTypes.includes(t)))];
        const availableTypes = [...defaultTypes, ...extraTypes];

        return {
            letters: allLetters,
            availableYears: years,
            availableTypes: availableTypes,
            filters: {
                search: '',
                tipe: '',
                bulan: '',
                requester: '',
                tahun: '',
            },
            showFormModal: false,
            showViewModal: false,
            showDeleteModal: false,
            isEditing: false,
            viewItem: null,
            deleteItem: null,
            form: {
                id: null,
                bulan: '{{ (int) date("n") }}',
                tanggal_surat: '{{ date("Y-m-d") }}',
                tipe_mode: 'Surat Tugas',
                custom_tipe: '',
                no_surat: '',
                keperluan_surat: '',
                user_client: '',
                nama_request: @json(optional(($msMembers ?? collect())->first())->name ?? (auth()->user()->name ?? 'Eris Maryon')),
                existing_file_name: '',
                selectedFileName: '',
            },

            get resolvedTipeSurat() {
                return this.form.tipe_mode === '__custom__'
                    ? (this.form.custom_tipe || '').trim()
                    : this.form.tipe_mode;
            },

            get filteredLetters() {
                const s = (this.filters.search || '').toLowerCase().trim();
                return this.letters.filter(item => {
                    if (this.filters.tipe && item.tipe_surat !== this.filters.tipe) return false;
                    if (this.filters.bulan && String(item.bulan) !== String(this.filters.bulan)) return false;
                    if (this.filters.requester && item.nama_request !== this.filters.requester) return false;
                    if (this.filters.tahun && String(item.tahun) !== String(this.filters.tahun)) return false;
                    if (s) {
                        const hay = `${item.no_surat} ${item.keperluan_surat} ${item.user_client} ${item.tipe_surat} ${item.nama_request}`.toLowerCase();
                        if (!hay.includes(s)) return false;
                    }
                    return true;
                });
            },

            resetFilters() {
                this.filters = { search: '', tipe: '', bulan: '', requester: '', tahun: '' };
            },

            tipeBadgeClass(tipe) {
                if (tipe === 'Surat Tugas') return 'bg-blue-50 text-blue-700 border-blue-200';
                if (tipe === 'BAPP') return 'bg-amber-50 text-amber-800 border-amber-200';
                if (tipe === 'BAST') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
                if (tipe === 'BASO') return 'bg-purple-50 text-purple-700 border-purple-200';
                return 'bg-slate-100 text-slate-700 border-slate-200';
            },

            syncBulanFromDate() {
                if (!this.form.tanggal_surat) return;
                const parts = this.form.tanggal_surat.split('-');
                if (parts.length >= 2) {
                    this.form.bulan = String(parseInt(parts[1], 10));
                }
                if (!this.isEditing) {
                    this.generateNoSurat();
                }
            },

            generateNoSurat() {
                const romans = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
                const codeMap = { 'Surat Tugas': 'SPK', 'BAPP': 'BAPP', 'BAST': 'BAST', 'BASO': 'BASO' };
                const activeType = this.resolvedTipeSurat || 'Surat Tugas';
                const customCode = activeType.replace(/[^a-zA-Z0-9]/g, '').toUpperCase().slice(0, 8) || 'DOC';
                const code = codeMap[activeType] || customCode;
                const monthNum = parseInt(this.form.bulan || '{{ (int) date("n") }}', 10);
                const roman = romans[monthNum] || 'I';
                const year = this.form.tanggal_surat ? this.form.tanggal_surat.slice(0, 4) : '{{ date("Y") }}';

                const sameTypeCount = this.letters.filter(l =>
                    (l.tipe_surat || '').toLowerCase() === activeType.toLowerCase() &&
                    String(l.tahun) === String(year)
                ).length + 1;

                const seq = String(sameTypeCount).padStart(2, '0');
                this.form.no_surat = `${seq}/${code}/MTN-IPN1/${roman}/${year}`;
            },

            openCreateModal() {
                this.isEditing = false;
                this.form = {
                    id: null,
                    bulan: '{{ (int) date("n") }}',
                    tanggal_surat: '{{ date("Y-m-d") }}',
                    tipe_mode: 'Surat Tugas',
                    custom_tipe: '',
                    no_surat: '',
                    keperluan_surat: '',
                    user_client: '',
                    nama_request: @json(optional(($msMembers ?? collect())->firstWhere('id', auth()->id()) ?? ($msMembers ?? collect())->first())->name ?? (auth()->user()->name ?? 'Eris Maryon')),
                    existing_file_name: '',
                    selectedFileName: '',
                };
                this.generateNoSurat();
                this.showFormModal = true;
            },

            openEditModal(item) {
                this.isEditing = true;
                const inList = this.availableTypes.includes(item.tipe_surat);
                this.form = {
                    id: item.id,
                    bulan: String(item.bulan),
                    tanggal_surat: item.tanggal_surat,
                    tipe_mode: inList ? item.tipe_surat : '__custom__',
                    custom_tipe: inList ? '' : (item.tipe_surat || ''),
                    no_surat: item.no_surat,
                    keperluan_surat: item.keperluan_surat,
                    user_client: item.user_client,
                    nama_request: item.nama_request,
                    existing_file_name: item.file_name || '',
                    selectedFileName: '',
                };
                this.showFormModal = true;
            },

            openViewModal(item) {
                this.viewItem = item;
                this.showViewModal = true;
            },

            openDeleteModal(item) {
                this.deleteItem = item;
                this.showDeleteModal = true;
            },
        };
    }
</script>
@endpush
@endsection
