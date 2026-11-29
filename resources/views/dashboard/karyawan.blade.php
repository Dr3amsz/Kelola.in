@extends('layouts.admin')

@section('title', 'Dashboard Karyawan')

@section('content')
    <!-- Banner Sapaan Karyawan -->
    <div class="bg-[#EEF5FF] rounded-[22px] p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between gap-6 mb-7 relative overflow-hidden">
        <div class="z-10 text-center sm:text-left">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100/80 text-amber-900 text-xs font-semibold uppercase tracking-wider mb-2">
                <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                Karyawan
            </div>
            <h1 class="text-2xl sm:text-[26px] font-bold text-[#0F2B5C] mb-1.5 tracking-tight">
                Selamat Bertugas, {{ auth()->user()->name }}! 👋
            </h1>
            <p class="text-xs sm:text-sm text-[#64748B] font-medium max-w-xl">
                Akses operasional harian toko sembako: catat pemasukan harian, pantau status pencatatan Anda, dan periksa ketersediaan barang.
            </p>
        </div>

        <div class="z-10 shrink-0">
            <div class="w-20 h-20 sm:w-24 sm:h-24 bg-[#1A6CF0] rounded-2xl flex items-center justify-center text-white shadow-lg shadow-blue-500/25">
                <svg class="w-10 h-10 sm:w-12 sm:h-12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Ringkasan Pemasukan Hari Ini & Akses Cepat -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-7">
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-md transition flex items-center gap-4">
            <div class="w-13 h-13 p-3.5 rounded-full bg-[#EEF5FF] text-[#1A6CF0] flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-[#64748B] mb-0.5">Pemasukan Dicatat Hari Ini</p>
                <p class="text-2xl font-bold text-slate-900 tracking-tight">{{ $jumlahPemasukanHariIni }} Data</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-md transition flex items-center gap-4">
            <div class="w-13 h-13 p-3.5 rounded-full bg-[#E6F9EE] text-[#10B981] flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-semibold text-[#64748B] mb-0.5">Nominal Hari Ini (Saya)</p>
                <p class="text-xl font-bold text-emerald-600 tracking-tight">
                    Rp {{ number_format($pemasukanHariIni, 0, ',', '.') }}
                </p>
            </div>
        </div>

        <a href="{{ route('pemasukan.create') }}"
           class="bg-blue-600 hover:bg-blue-700 rounded-2xl p-5 text-white shadow-sm hover:shadow-md transition flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-blue-100 mb-0.5">Modul Pemasukan</p>
                <p class="text-lg font-bold tracking-tight">Catat Pemasukan</p>
            </div>
            <div class="w-11 h-11 rounded-full bg-white/15 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
            </div>
        </a>
    </div>

    <!-- Ringkasan Pemasukan Saya per Status -->
    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm mb-7">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-[#0F2B5C]">Ringkasan Pemasukan Saya per Status</h2>
                <p class="text-xs text-slate-400 mt-0.5">Jumlah catatan pemasukan yang Anda input berdasarkan status verifikasi</p>
            </div>
            <a href="{{ route('pemasukan.riwayat') }}" class="text-xs font-semibold text-[#1A6CF0] hover:underline flex items-center gap-1">
                <span>Lihat riwayat</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($ringkasanStatus as $stat)
                @php
                    $badgeClass = match ($stat['status']) {
                        \App\Models\Pemasukan::STATUS_DIPROSES => 'bg-blue-50 text-blue-700',
                        \App\Models\Pemasukan::STATUS_SELESAI => 'bg-emerald-50 text-emerald-700',
                        \App\Models\Pemasukan::STATUS_DITOLAK => 'bg-rose-50 text-rose-700',
                        default => 'bg-amber-50 text-amber-700',
                    };
                @endphp
                <div class="p-4 rounded-xl border border-slate-100 bg-slate-50/70">
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badgeClass }}">
                            {{ $stat['label'] }}
                        </span>
                        <span class="text-xs font-semibold text-slate-500">{{ $stat['jumlah'] }} data</span>
                    </div>
                    <p class="text-lg font-bold text-slate-900">
                        Rp {{ number_format($stat['total'], 0, ',', '.') }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Dua Panel Bawah: Akses Modul & Petunjuk Kerja -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-base font-bold text-[#0F2B5C]">Operasional Toko</h2>
                    <span class="text-xs text-slate-400 font-medium">Akses Modul</span>
                </div>

                <div class="space-y-3">
                    <a href="{{ route('pemasukan.create') }}"
                       class="p-3.5 rounded-xl bg-slate-50 hover:bg-blue-50/60 border border-slate-100 transition flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">Catat Pemasukan Harian</h3>
                                <p class="text-xs text-slate-500">Input tanggal dan nominal pemasukan untuk diajukan ke Pemilik Toko.</p>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>

                    <a href="{{ route('pemasukan.riwayat') }}"
                       class="p-3.5 rounded-xl bg-slate-50 hover:bg-blue-50/60 border border-slate-100 transition flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">Riwayat Pemasukan</h3>
                                <p class="text-xs text-slate-500">Lihat daftar pemasukan, detail, atau ubah data yang masih berstatus diajukan.</p>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>

                    @if (\Illuminate\Support\Facades\Route::has('barang.index'))
                        <a href="{{ route('barang.index') }}"
                           class="p-3.5 rounded-xl bg-slate-50 hover:bg-blue-50/60 border border-slate-100 transition flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">Cek Data Barang</h3>
                                    <p class="text-xs text-slate-500">Periksa persediaan sembako di etalase dan gudang.</p>
                                </div>
                            </div>
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-base font-bold text-[#0F2B5C]">Petunjuk Pencatatan</h2>
                    <span class="text-xs text-slate-400 font-medium">Standar Toko</span>
                </div>

                <div class="space-y-3.5 text-xs text-slate-600">
                    <div class="p-3 rounded-xl bg-blue-50/50 border border-blue-100/50 flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-blue-500 text-white flex items-center justify-center shrink-0 font-bold text-[11px]">1</div>
                        <p class="pt-0.5"><strong class="text-slate-800">Catat Tepat Waktu:</strong> Input tanggal dan nominal pemasukan sesuai hasil penerimaan harian.</p>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-100/50 flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center shrink-0 font-bold text-[11px]">2</div>
                        <p class="pt-0.5"><strong class="text-slate-800">Status Diajukan:</strong> Data baru berstatus <em>Diajukan</em> dan masih dapat diubah sebelum diproses Pemilik Toko.</p>
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-100/50 flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-amber-500 text-white flex items-center justify-center shrink-0 font-bold text-[11px]">3</div>
                        <p class="pt-0.5"><strong class="text-slate-800">Lapor Stok Menipis:</strong> Segera beri tahu Pemilik Toko bila stok barang pokok menipis.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('dashboard.partials.notifikasi-terbaru')
@endsection
