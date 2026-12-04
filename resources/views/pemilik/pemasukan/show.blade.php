@extends('layouts.app')

@section('title', 'Detail Pemasukan')

@section('content')
<div class="max-w-3xl mx-auto">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('pemasukan.riwayat') }}"
               class="p-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0">
                <div class="flex items-center gap-3 flex-wrap">
                    <h1 class="text-xl font-bold text-[#0F2B5C] font-mono">
                        #PMS-{{ str_pad($pemasukan->id, 4, '0', STR_PAD_LEFT) }}
                    </h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $pemasukan->badgeStatusClass() }}">
                        {{ $pemasukan->labelStatus() }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Detail catatan pemasukan harian
                </p>
            </div>
        </div>

        @if ($pemasukan->bisaDiubah())
            <a href="{{ route('pemasukan.edit', $pemasukan) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-amber-50 hover:bg-amber-100 text-amber-700 text-sm font-semibold rounded-xl transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Ubah Data
            </a>
        @endif
    </div>

    {{-- Flash success --}}
    @if (session('success'))
        <div class="mb-4 px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm rounded-xl flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Validasi --}}
    @if ($errors->any())
        <div class="mb-4 px-4 py-3 bg-rose-50 border border-rose-200 text-rose-800 text-sm rounded-xl">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Kartu Informasi Detail --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mb-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Tanggal</p>
                <p class="text-base font-semibold text-slate-800">{{ $pemasukan->tanggal->format('d-m-Y') }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Nominal</p>
                <p class="text-2xl font-bold text-emerald-600">
                    Rp {{ number_format($pemasukan->nominal, 0, ',', '.') }}
                </p>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Status</p>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $pemasukan->badgeStatusClass() }}">
                    {{ $pemasukan->labelStatus() }}
                </span>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Pencatat</p>
                <p class="text-sm font-medium text-slate-700">{{ $pemasukan->user?->name ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Waktu Dibuat</p>
                <p class="text-sm text-slate-700">{{ $pemasukan->created_at?->format('d-m-Y H:i') ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Catatan</p>
                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $pemasukan->catatan ?: '-' }}</p>
            </div>
            @if ($pemasukan->bukti_gambar)
                <div class="sm:col-span-2">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Bukti Gambar</p>
                    <a href="{{ asset('storage/' . $pemasukan->bukti_gambar) }}" target="_blank" rel="noopener noreferrer" class="inline-block">
                        <img src="{{ asset('storage/' . $pemasukan->bukti_gambar) }}"
                             alt="Bukti pemasukan"
                             class="max-h-64 rounded-xl border border-slate-200 object-contain hover:opacity-90 transition">
                    </a>
                </div>
            @endif
        </div>
    </div>

    {{-- Aksi Ubah Status (Khusus Pemilik Toko) --}}
    @if (auth()->user()?->hasRole('pemilik_toko'))
        @php
            $statusBerikutnya = $pemasukan->statusBerikutnya();
        @endphp
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-700">Status Pemasukan</h2>
                    @if (empty($statusBerikutnya))
                        <p class="text-xs text-slate-500 mt-0.5">Status sudah final dan tidak dapat diubah lagi.</p>
                    @else
                        <p class="text-xs text-slate-500 mt-0.5">Perbarui status verifikasi catatan pemasukan ini.</p>
                    @endif
                </div>

                @if (empty($statusBerikutnya))
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $pemasukan->badgeStatusClass() }}">
                        {{ $pemasukan->labelStatus() }}
                    </span>
                @else
                    <div class="flex flex-wrap items-center gap-2">
                        @if (in_array(\App\Models\Pemasukan::STATUS_DIPROSES, $statusBerikutnya, true))
                            <form method="POST" action="{{ route('pemasukan.status', $pemasukan) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ \App\Models\Pemasukan::STATUS_DIPROSES }}">
                                <button type="submit"
                                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                                    Proses
                                </button>
                            </form>
                        @endif

                        @if (in_array(\App\Models\Pemasukan::STATUS_SELESAI, $statusBerikutnya, true))
                            <form method="POST" action="{{ route('pemasukan.status', $pemasukan) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ \App\Models\Pemasukan::STATUS_SELESAI }}">
                                <button type="submit"
                                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                                    Selesaikan
                                </button>
                            </form>
                        @endif

                        @if (in_array(\App\Models\Pemasukan::STATUS_DITOLAK, $statusBerikutnya, true))
                            <form method="POST" action="{{ route('pemasukan.status', $pemasukan) }}"
                                  onsubmit="return confirm('Yakin ingin menolak data pemasukan ini?')">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ \App\Models\Pemasukan::STATUS_DITOLAK }}">
                                <button type="submit"
                                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                                    Tolak
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
