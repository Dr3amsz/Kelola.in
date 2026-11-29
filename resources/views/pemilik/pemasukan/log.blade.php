@extends('layouts.app')

@section('title', 'Log Aktivitas Pemasukan')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-xl font-bold text-[#0F2B5C]">Log Aktivitas</h1>
        <p class="text-xs text-slate-500 mt-0.5">Catatan aktivitas pencatatan, perubahan data, dan perubahan status pemasukan.</p>
    </div>
    <a href="{{ route('pemasukan.riwayat') }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl transition">
        Kembali ke Riwayat
    </a>
</div>

<form method="GET" action="{{ route('pemasukan.log') }}"
      class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-6 flex flex-wrap items-end gap-3">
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
    <button type="submit"
            class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition">
        Filter
    </button>
    @if (request()->filled('dari') || request()->filled('sampai'))
        <a href="{{ route('pemasukan.log') }}"
           class="px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-lg transition">
            Reset
        </a>
    @endif
</form>

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    @if ($logs->isEmpty())
        <div class="py-16 text-center text-slate-400">
            <p class="text-sm font-medium">Belum ada log aktivitas yang tercatat.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Waktu</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Pengguna</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach ($logs as $log)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                {{ $log->created_at->format('d-m-Y H:i') }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 font-medium whitespace-nowrap">
                                {{ $log->user?->name ?? 'Sistem' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                    {{ $log->aksi }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $log->deskripsi }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
