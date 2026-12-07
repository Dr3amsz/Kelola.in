@extends('layouts.app')

@section('title', 'Laporan RORIS')

@section('content')
    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Laporan RORIS</h1>
                <p class="text-sm text-slate-500 mt-1">Rekap pengecekan stok opname (RORIS), nilai modal, dan pendapatan toko.</p>
            </div>
            <a href="{{ route('pemilik.roris.laporan.excel', request()->only(['search', 'dari', 'sampai', 'status_nilai'])) }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Export Excel</span>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Modal</p>
                <p class="text-2xl font-bold text-slate-800 mt-1">Rp {{ number_format($totalModal, 0, ',', '.') }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wider text-emerald-600">Total Pendapatan</p>
                <p class="text-2xl font-bold text-emerald-700 mt-1">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border {{ $nilaiRoris >= 0 ? 'border-emerald-200' : 'border-rose-200' }} shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wider {{ $nilaiRoris >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">Nilai RORIS</p>
                <p class="text-2xl font-bold {{ $nilaiRoris >= 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-1">
                    Rp {{ number_format($nilaiRoris, 0, ',', '.') }}
                </p>
            </div>
        </div>

        @if (!empty($errors) || session('errors'))
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                @foreach ($errors as $e)
                    <p>{{ $e }}</p>
                @endforeach
                @if (session('errors'))
                    @foreach (session('errors')->all() as $e)
                        <p>{{ $e }}</p>
                    @endforeach
                @endif
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <form method="GET" action="{{ route('pemilik.roris.laporan') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                    <input type="text" name="search" value="{{ $search }}"
                           placeholder="Cari no. RORIS, pembuat, atau catatan..."
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500">

                    <input type="date" name="dari" value="{{ $dari }}"
                           aria-label="Tanggal Awal"
                           title="Tanggal Awal"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">

                    <input type="date" name="sampai" value="{{ $sampai }}"
                           aria-label="Tanggal Akhir"
                           title="Tanggal Akhir"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">

                    <select name="status_nilai"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Semua Nilai RORIS</option>
                        <option value="surplus" {{ $statusNilai === 'surplus' ? 'selected' : '' }}>Surplus (&ge; 0)</option>
                        <option value="minus" {{ $statusNilai === 'minus' ? 'selected' : '' }}>Minus (&lt; 0)</option>
                    </select>

                    <div class="flex gap-2">
                        <button type="submit"
                                class="flex-1 px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-xl transition">
                            Filter
                        </button>
                        @if ($search || $dari || $sampai || $statusNilai)
                            <a href="{{ route('pemilik.roris.laporan') }}"
                               class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-xl transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-4 text-center">No</th>
                            <th class="py-3.5 px-4">No. RORIS</th>
                            <th class="py-3.5 px-4">Tanggal RORIS</th>
                            <th class="py-3.5 px-4">Dibuat Oleh</th>
                            <th class="py-3.5 px-4 text-center">Jumlah Item</th>
                            <th class="py-3.5 px-4 text-right">Total Modal</th>
                            <th class="py-3.5 px-4 text-right">Total Pendapatan</th>
                            <th class="py-3.5 px-4 text-right">Nilai RORIS</th>
                            <th class="py-3.5 px-4">Catatan</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                        @forelse ($rorisList as $r)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-4 text-center text-slate-500">
                                    {{ $rorisList->firstItem() + $loop->index }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-xs font-semibold text-slate-600 whitespace-nowrap">
                                    #RORIS-{{ str_pad((string) $r->id, 4, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-slate-800 whitespace-nowrap">
                                    {{ $r->tanggal->format('d-m-Y') }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    {{ $r->user?->name ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 text-center font-medium text-slate-700 whitespace-nowrap">
                                    {{ number_format($r->details_count ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-right text-slate-600 whitespace-nowrap">
                                    Rp {{ number_format($r->total_modal, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-medium text-slate-800 whitespace-nowrap">
                                    Rp {{ number_format($r->total_pendapatan, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-semibold whitespace-nowrap {{ $r->nilai_roris >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    Rp {{ number_format($r->nilai_roris, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 max-w-xs truncate" title="{{ $r->catatan ?: '-' }}">
                                    {{ $r->catatan ?: '-' }}
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('pemilik.roris.show', $r) }}"
                                       class="inline-flex items-center px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-medium rounded-lg transition">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-8 px-4 text-center text-slate-400">
                                    Data RORIS tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($rorisList->isNotEmpty())
                        <tfoot class="bg-slate-50 border-t border-slate-200 text-sm font-bold">
                            <tr>
                                <td colspan="5" class="py-3.5 px-4 text-right text-slate-600">Total Keseluruhan (Sesuai Filter)</td>
                                <td class="py-3.5 px-4 text-right text-slate-800 whitespace-nowrap">
                                    Rp {{ number_format($totalModal, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-right text-slate-800 whitespace-nowrap">
                                    Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap {{ $nilaiRoris >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    Rp {{ number_format($nilaiRoris, 0, ',', '.') }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            @if ($rorisList->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $rorisList->links() }}
                </div>
            @endif
        </div>
    </div>

    <style>
        form input[type="text"],
        form input[type="date"],
        form select {
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            color: #0f172a;
            border-radius: 0.75rem;
            padding: 0.5rem 0.875rem;
        }
    </style>
@endsection