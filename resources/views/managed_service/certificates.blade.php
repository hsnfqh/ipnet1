@extends('layouts.app')

@section('title', 'Certificates - Managed Service')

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
<div class="flex h-screen overflow-hidden bg-[#F8FAFC] font-sans" x-data="certificatesPage()" x-cloak>
    @include('components.sidebar')

    <div class="flex-1 min-w-0 overflow-y-auto">
        {{-- Top Header Bar --}}
        <header class="bg-white border-b border-slate-200 px-6 lg:px-8 py-4 sticky top-0 z-20 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <h1 class="text-xl font-bold text-[#1E293B] tracking-tight truncate">Certificates</h1>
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
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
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
                    <div class="font-bold">Gagal menyimpan data sertifikat:</div>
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
                        <span>Managed Service &bull; Competency &amp; Certifications</span>
                    </div>
                    <h2 class="text-xl font-bold text-[#1E293B] mt-1 tracking-tight">Certificates</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola daftar sertifikasi teknis engineer, vendor penerbit, tanggal terbit, dan masa berlaku sertifikat.</p>
                </div>

                <button type="button" @click="openCreateModal()"
                        class="btn-ipnet-gradient inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold shadow-sm cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Sertifikat</span>
                </button>
            </div>

            {{-- Filter Bar --}}
            <div class="ipnet-card p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <div class="lg:col-span-2 space-y-1">
                        <label class="block text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Cari Sertifikat</label>
                        <div class="relative">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" x-model="filters.search" placeholder="Cari Nama Engineer, Sertifikasi, atau Vendor..."
                                   class="w-full text-xs pl-9 pr-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Nama Engineer</label>
                        <select x-model="filters.engineer" class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-700">
                            <option value="">Semua Engineer</option>
                            @foreach($engineers ?? [] as $eng)
                                <option value="{{ $eng->name }}">{{ $eng->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">Status Masa Berlaku</label>
                        <select x-model="filters.status" class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-700">
                            <option value="">Semua Status</option>
                            <option value="active">Aktif</option>
                            <option value="expiring">Segera Berakhir (&le; 30 Hari)</option>
                            <option value="expired">Kedaluwarsa</option>
                            <option value="lifetime">Seumur Hidup</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="resetFilters()"
                                class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 transition cursor-pointer">
                            Reset Filter
                        </button>
                    </div>
                </div>
            </div>

            {{-- Table Card --}}
            <div class="ipnet-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-2 bg-white">
                    <div class="flex items-center gap-2.5">
                        <h3 class="text-sm font-bold text-[#1E293B]">Daftar Sertifikasi Engineer</h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold"
                              x-text="filteredCertificates.length + ' Data'"></span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-[10.5px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3 px-4 w-14 text-center">No</th>
                                <th class="py-3 px-4 whitespace-nowrap">Nama Engineer</th>
                                <th class="py-3 px-4 min-w-[240px]">Sertifikasi</th>
                                <th class="py-3 px-4 whitespace-nowrap">Tanggal Terbit</th>
                                <th class="py-3 px-4 whitespace-nowrap">Tanggal Kedaluwarsa</th>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <template x-for="(item, idx) in filteredCertificates" :key="item.id">
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3 px-4 text-center font-bold text-slate-500" x-text="idx + 1"></td>
                                    <td class="py-3 px-4 whitespace-nowrap font-bold text-[#1E293B]" x-text="item.engineer_name"></td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-[#1E293B]" x-text="item.certificate_name"></div>
                                        <template x-if="item.vendor">
                                            <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-slate-100 text-slate-600 border border-slate-200"
                                                  x-text="'Vendor: ' + item.vendor"></span>
                                        </template>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap font-semibold text-slate-700" x-text="item.issued_display"></td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-slate-700" x-text="item.expired_display"></span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                                  :class="statusBadgeClass(item.status_key)"
                                                  x-text="item.status_label"></span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center justify-center gap-1.5">
                                            {{-- View Sertifikat --}}
                                            <button type="button" @click="openViewModal(item)" title="View Sertifikat"
                                                    class="w-7 h-7 rounded-lg border border-red-200 bg-red-50 text-[#8F0A0D] hover:bg-[#8F0A0D] hover:text-white flex items-center justify-center transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </button>

                                            {{-- Edit --}}
                                            <button type="button" @click="openEditModal(item)" title="Edit Sertifikat"
                                                    class="w-7 h-7 rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white flex items-center justify-center transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                                </svg>
                                            </button>

                                            {{-- Hapus --}}
                                            <button type="button" @click="openDeleteModal(item)" title="Hapus Sertifikat"
                                                    class="w-7 h-7 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-600 hover:text-white flex items-center justify-center transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>

                            <tr x-show="filteredCertificates.length === 0">
                                <td colspan="6" class="py-12 text-center text-xs text-slate-400">
                                    Belum ada data sertifikat yang sesuai filter. Klik <strong>+ Tambah Sertifikat</strong> untuk menambahkan sertifikasi engineer.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    {{-- =================================================================== --}}
    {{-- MODAL TAMBAH / EDIT SERTIFIKAT                                      --}}
    {{-- =================================================================== --}}
    <template x-teleport="body">
        <div x-show="showFormModal" x-cloak
             class="fixed inset-0 z-50 bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
             @keydown.escape.window="showFormModal = false">
            <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-[#CBD5E1] max-h-[90vh] flex flex-col overflow-hidden"
                 @click.outside="showFormModal = false">
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-red-50 border border-red-200 flex items-center justify-center text-[#8F0A0D]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-[#1E293B]" x-text="isEditing ? 'Edit Sertifikat' : 'Tambah Sertifikat'"></h3>
                            <p class="text-[11px] text-slate-500">Catat sertifikasi engineer, vendor penerbit, tanggal terbit, masa berlaku, dan unggah dokumen sertifikat.</p>
                        </div>
                    </div>
                    <button type="button" @click="showFormModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Form --}}
                <form :action="isEditing ? ('{{ url('/managed-service/certificates') }}/' + form.id) : '{{ route('ms.certificates.store') }}'"
                      method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 overflow-hidden m-0">
                    @csrf
                    <template x-if="isEditing">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4">
                        {{-- Nama Engineer --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Nama Engineer <span class="text-red-500">*</span></label>
                            <select name="user_id" x-model="form.user_id" required
                                    class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white font-semibold text-slate-800">
                                <option value="">-- Pilih Nama Engineer --</option>
                                @foreach($engineers ?? [] as $eng)
                                    <option value="{{ $eng->id }}">{{ $eng->name }}{{ $eng->position ? ' (' . $eng->position . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <datalist id="certVendorList">
                            @foreach($vendorSuggestions ?? [] as $v)
                                <option value="{{ $v }}"></option>
                            @endforeach
                        </datalist>

                        {{-- MODE TAMBAH BANYAK SERTIFIKAT SEKALIGUS --}}
                        <template x-if="!isEditing">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2 pt-1">
                                    <div class="text-xs font-bold text-slate-700">
                                        Daftar Sertifikat (<span x-text="form.items.length"></span>)
                                    </div>
                                    <button type="button" @click="addCertRow()"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#8F0A0D]/30 bg-red-50 hover:bg-[#8F0A0D] text-[#8F0A0D] hover:text-white text-[11.5px] font-bold transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                        <span>Tambah Sertifikat</span>
                                    </button>
                                </div>

                                <template x-for="(row, idx) in form.items" :key="row._key">
                                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/80">
                                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1E293B]">
                                                <span class="w-5 h-5 rounded-md bg-[#8F0A0D] text-white text-[10.5px] font-bold flex items-center justify-center" x-text="idx + 1"></span>
                                                <span>Sertifikat #<span x-text="idx + 1"></span></span>
                                            </span>
                                            <button type="button" x-show="form.items.length > 1" @click="removeCertRow(idx)"
                                                    class="text-[11px] font-bold text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">
                                                Hapus
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div class="space-y-1 sm:col-span-2">
                                                <label class="block text-xs font-bold text-slate-700">Nama Sertifikasi <span class="text-red-500">*</span></label>
                                                <input type="text" :name="`items[${idx}][certificate_name]`" x-model="row.certificate_name" required
                                                       placeholder="Contoh: Cisco Certified Network Associate (CCNA) / Fortinet NSE 4"
                                                       class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl bg-white focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none font-semibold text-slate-800">
                                            </div>

                                            <div class="space-y-1 sm:col-span-2">
                                                <label class="block text-xs font-bold text-slate-700">Vendor / Penerbit</label>
                                                <input type="text" :name="`items[${idx}][vendor]`" x-model="row.vendor" list="certVendorList"
                                                       placeholder="Contoh: Cisco, Fortinet, Juniper, MikroTik, Palo Alto"
                                                       class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl bg-white focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none">
                                            </div>

                                            <div class="space-y-1">
                                                <label class="block text-xs font-bold text-slate-700">Tanggal Terbit <span class="text-red-500">*</span></label>
                                                <input type="date" :name="`items[${idx}][issued_date]`" x-model="row.issued_date" required
                                                       class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl bg-white focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none">
                                            </div>

                                            <div class="space-y-1">
                                                <label class="block text-xs font-bold text-slate-700">Tanggal Kedaluwarsa <span class="text-slate-400 font-normal">(Opsional)</span></label>
                                                <input type="date" :name="`items[${idx}][expired_date]`" x-model="row.expired_date"
                                                       class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl bg-white focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none">
                                            </div>

                                            <div class="space-y-1 sm:col-span-2">
                                                <label class="block text-xs font-bold text-slate-700">
                                                    Upload Sertifikat <span class="text-slate-400 font-normal">(PDF, PNG, JPG, JPEG &bull; Maks. 20MB)</span>
                                                </label>
                                                <div class="p-2.5 rounded-xl border border-dashed border-slate-300 bg-white">
                                                    <input type="file" :name="`items[${idx}][file_certificate]`" accept=".pdf,.png,.jpg,.jpeg"
                                                           class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100 cursor-pointer">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- MODE EDIT SINGLE SERTIFIKAT --}}
                        <template x-if="isEditing">
                            <div class="space-y-4">
                                <div class="space-y-1">
                                    <label class="block text-xs font-bold text-slate-700">Nama Sertifikasi <span class="text-red-500">*</span></label>
                                    <input type="text" name="certificate_name" x-model="form.certificate_name" required
                                           placeholder="Contoh: Cisco Certified Network Associate (CCNA) / Fortinet NSE 4"
                                           class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none font-semibold text-slate-800">
                                </div>

                                <div class="space-y-1">
                                    <label class="block text-xs font-bold text-slate-700">Vendor / Penerbit</label>
                                    <input type="text" name="vendor" x-model="form.vendor" list="certVendorList"
                                           placeholder="Contoh: Cisco, Fortinet, Juniper, MikroTik, Palo Alto"
                                           class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="space-y-1">
                                        <label class="block text-xs font-bold text-slate-700">Tanggal Terbit <span class="text-red-500">*</span></label>
                                        <input type="date" name="issued_date" x-model="form.issued_date" required
                                               class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white">
                                    </div>

                                    <div class="space-y-1">
                                        <label class="block text-xs font-bold text-slate-700">Tanggal Kedaluwarsa <span class="text-slate-400 font-normal">(Opsional)</span></label>
                                        <input type="date" name="expired_date" x-model="form.expired_date"
                                               class="w-full text-xs px-3 py-2 border border-slate-300 rounded-xl focus:border-[#8F0A0D] focus:ring-1 focus:ring-[#8F0A0D] outline-none bg-white">
                                        <p class="text-[10.5px] text-slate-400">Kosongkan jika sertifikat berlaku seumur hidup.</p>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <label class="block text-xs font-bold text-slate-700">
                                        Upload Sertifikat <span class="text-slate-400 font-normal">(PDF, PNG, JPG, JPEG &bull; Maks. 20MB)</span>
                                    </label>
                                    <div class="p-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
                                        <input type="file" name="file_certificate" accept=".pdf,.png,.jpg,.jpeg"
                                               @change="form.selectedFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                               class="text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100 cursor-pointer">
                                        <template x-if="form.existing_file_name && !form.selectedFileName">
                                            <span class="text-[11px] text-emerald-700 font-semibold truncate" x-text="'File saat ini: ' + form.existing_file_name"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Footer --}}
                    <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2.5 shrink-0">
                        <button type="button" @click="showFormModal = false"
                                class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="btn-ipnet-gradient px-5 py-2 rounded-xl text-xs font-bold shadow-sm cursor-pointer">
                            <span x-text="isEditing ? 'Simpan Perubahan' : 'Simpan Sertifikat'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- =================================================================== --}}
    {{-- MODAL VIEW SERTIFIKAT                                               --}}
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
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#8F0A0D]" x-text="viewItem?.engineer_name || 'Engineer'"></div>
                        <h3 class="text-base font-bold text-[#1E293B] truncate" x-text="viewItem?.certificate_name || '-'"></h3>
                    </div>
                    <button type="button" @click="showViewModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200 transition cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Body --}}
                <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <div>
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Vendor</div>
                            <div class="font-bold text-slate-800 mt-0.5" x-text="viewItem?.vendor || '-'"></div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Tanggal Terbit</div>
                            <div class="font-bold text-slate-800 mt-0.5" x-text="viewItem?.issued_display || '-'"></div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Kedaluwarsa</div>
                            <div class="font-bold text-slate-800 mt-0.5" x-text="viewItem?.expired_display || '-'"></div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Status</div>
                            <div class="mt-0.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-bold border"
                                      :class="statusBadgeClass(viewItem?.status_key)"
                                      x-text="viewItem?.status_label || '-'"></span>
                            </div>
                        </div>
                    </div>

                    <template x-if="viewItem && viewItem.file_url">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-700 truncate" x-text="'Dokumen: ' + (viewItem.file_name || 'Sertifikat')"></span>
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
                        </div>
                    </template>

                    <template x-if="!viewItem || !viewItem.file_url">
                        <div class="p-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 text-center text-xs text-slate-500">
                            Belum ada file sertifikat yang diunggah untuk data ini.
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
                        <h4 class="text-sm font-bold text-[#1E293B]">Hapus Sertifikat?</h4>
                        <p class="text-xs text-slate-500 mt-1">Data sertifikat <strong class="text-slate-700" x-text="deleteItem?.certificate_name"></strong> milik <strong class="text-slate-700" x-text="deleteItem?.engineer_name"></strong> akan dihapus permanen.</p>
                    </div>
                </div>
                <form :action="'{{ url('/managed-service/certificates') }}/' + (deleteItem?.id || 0)" method="POST" class="flex justify-end gap-2.5 m-0">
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
    function certificatesPage() {
        return {
            certificates: @json($certificates ?? []),
            filters: {
                search: '',
                engineer: '',
                status: '',
            },
            showFormModal: false,
            showViewModal: false,
            showDeleteModal: false,
            isEditing: false,
            viewItem: null,
            deleteItem: null,
            form: {
                id: null,
                user_id: '',
                certificate_name: '',
                vendor: '',
                issued_date: '{{ date("Y-m-d") }}',
                expired_date: '',
                existing_file_name: '',
                selectedFileName: '',
                items: [
                    { _key: Date.now(), certificate_name: '', vendor: '', issued_date: '{{ date("Y-m-d") }}', expired_date: '' }
                ],
            },

            addCertRow() {
                this.form.items.push({
                    _key: Date.now() + Math.random(),
                    certificate_name: '',
                    vendor: '',
                    issued_date: '{{ date("Y-m-d") }}',
                    expired_date: '',
                });
            },

            removeCertRow(idx) {
                if (this.form.items.length > 1) {
                    this.form.items.splice(idx, 1);
                }
            },

            get filteredCertificates() {
                const s = (this.filters.search || '').toLowerCase().trim();
                return this.certificates.filter(item => {
                    if (this.filters.engineer && item.engineer_name !== this.filters.engineer) return false;
                    if (this.filters.status && item.status_key !== this.filters.status) return false;
                    if (s) {
                        const hay = `${item.engineer_name} ${item.certificate_name} ${item.vendor}`.toLowerCase();
                        if (!hay.includes(s)) return false;
                    }
                    return true;
                });
            },

            resetFilters() {
                this.filters = { search: '', engineer: '', status: '' };
            },

            statusBadgeClass(key) {
                if (key === 'active') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
                if (key === 'expiring') return 'bg-amber-50 text-amber-800 border-amber-200';
                if (key === 'expired') return 'bg-rose-50 text-rose-700 border-rose-200';
                if (key === 'lifetime') return 'bg-blue-50 text-blue-700 border-blue-200';
                return 'bg-slate-100 text-slate-600 border-slate-200';
            },

            openCreateModal() {
                this.isEditing = false;
                this.form = {
                    id: null,
                    user_id: '',
                    certificate_name: '',
                    vendor: '',
                    issued_date: '{{ date("Y-m-d") }}',
                    expired_date: '',
                    existing_file_name: '',
                    selectedFileName: '',
                    items: [
                        { _key: Date.now(), certificate_name: '', vendor: '', issued_date: '{{ date("Y-m-d") }}', expired_date: '' }
                    ],
                };
                this.showFormModal = true;
            },

            openEditModal(item) {
                this.isEditing = true;
                this.form = {
                    id: item.id,
                    user_id: item.user_id ? String(item.user_id) : '',
                    certificate_name: item.certificate_name,
                    vendor: item.vendor || '',
                    issued_date: item.issued_date,
                    expired_date: item.expired_date || '',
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
