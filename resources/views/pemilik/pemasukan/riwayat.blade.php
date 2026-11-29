@extends('layouts.app')

@section('title', 'Riwayat Pemasukan')

@section('content')
{{-- Header --}}
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-xl font-bold text-[#0F2B5C]">Riwayat Pemasukan</h1>
        <p class="text-xs text-slate-500 mt-0.5">Telusuri seluruh riwayat pemasukan berdasarkan kata kunci, tanggal, dan status.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-2 text-right">
            <p class="text-[11px] font-semibold text-emerald-700">Total Nominal Terfilter</p>
            <p class="text-base font-bold text-emerald-600">Rp {{ number_format($totalNominal, 0, ',', '.') }}</p>
        </div>
        @if (auth()->user()->hasRole('pemilik_toko'))
            <a href="{{ route('pemasukan.log') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl transition">
                Log Aktivitas
            </a>
        @endif
        <a href="{{ route('pemasukan.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Catat Pemasukan
        </a>
    </div>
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

{{-- Pencarian & Filter --}}
<form method="GET" action="{{ route('pemasukan.riwayat') }}"
      class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-6 flex flex-wrap items-end gap-3">
    <div class="flex-1 min-w-[200px]">
        <label for="search" class="text-xs font-semibold text-slate-600 block mb-1">Kata Kunci</label>
        <input type="text" id="search" name="search" value="{{ request('search') }}"
               placeholder="Cari catatan atau nama pencatat..."
               class="w-full border border-slate-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
    </div>
    <div>
        <label class="text-xs font-semibold text-slate-600 block mb-1">Filter Tanggal</label>
        <div class="flex items-center gap-2">
            <input type="date" name="dari" value="{{ request('dari') }}"
                   class="border border-slate-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            <span class="text-slate-400 text-xs">s/d</span>
            <input type="date" name="sampai" value="{{ request('sampai') }}"
                   class="border border-slate-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
    </div>
    <div>
        <label for="status" class="text-xs font-semibold text-slate-600 block mb-1">Status</label>
        <select id="status" name="status"
                class="border border-slate-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            <option value="">Semua Status</option>
            @foreach ($statusList as $nilaiStatus => $labelStatus)
                <option value="{{ $nilaiStatus }}" {{ request('status') === $nilaiStatus ? 'selected' : '' }}>
                    {{ $labelStatus }}
                </option>
            @endforeach
        </select>
    </div>
    <button type="submit"
            class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
        </svg>
        Cari
    </button>
    @if (request()->filled('search') || request()->filled('dari') || request()->filled('sampai') || request()->filled('status'))
        <a href="{{ route('pemasukan.riwayat') }}"
           class="px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-lg transition">
            Reset
        </a>
    @endif
</form>

{{-- Tabel Riwayat --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    @if ($pemasukanList->isEmpty())
        <div class="py-16 text-center text-slate-400">
            <svg class="w-10 h-10 mx-auto mb-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm font-medium">Data riwayat pemasukan tidak ditemukan.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Catatan</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Nominal</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Pencatat</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach ($pemasukanList as $item)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap">
                                <div class="font-medium">{{ $item->tanggal->format('d-m-Y') }}</div>
                                <div class="font-mono text-[11px] text-slate-400">#PMS-{{ str_pad($item->id, 4, '0', STR_PAD_LEFT) }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">
                                <p class="truncate max-w-[260px]">{{ $item->catatan ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-emerald-600 whitespace-nowrap">
                                Rp {{ number_format($item->nominal, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->badgeStatusClass() }}">
                                    {{ $item->labelStatus() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                {{ $item->user?->name ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('pemasukan.show', $item) }}"
                                       class="inline-flex items-center justify-center w-8 h-8 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-lg transition"
                                       title="Lihat Detail">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>
                                    @if ($item->bisaDiubah())
                                        <a href="{{ route('pemasukan.edit', $item) }}"
                                           class="inline-flex items-center justify-center w-8 h-8 bg-amber-50 hover:bg-amber-100 text-amber-600 rounded-lg transition"
                                           title="Ubah Data">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($pemasukanList->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100">
                {{ $pemasukanList->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
