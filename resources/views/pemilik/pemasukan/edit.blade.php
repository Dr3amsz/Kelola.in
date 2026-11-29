@extends('layouts.app')

@section('title', 'Ubah Data Pemasukan')

@section('content')
<div class="max-w-3xl mx-auto">

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('pemasukan.show', $pemasukan) }}"
           class="p-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-[#0F2B5C]">
                Ubah Pemasukan <span class="font-mono">#PMS-{{ str_pad($pemasukan->id, 4, '0', STR_PAD_LEFT) }}</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Perbarui tanggal, nominal, atau catatan pemasukan.</p>
        </div>
    </div>

    {{-- Error Validasi --}}
    @if ($errors->any())
        <div class="mb-4 px-4 py-3 bg-rose-50 border border-rose-200 text-rose-800 text-sm rounded-xl">
            <p class="font-semibold mb-1">Mohon perbaiki kesalahan berikut:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $nominalDefault = rtrim(rtrim((string) $pemasukan->nominal, '0'), '.');
    @endphp

    <form method="POST" action="{{ route('pemasukan.update', $pemasukan) }}"
          onsubmit="return confirm('Simpan perubahan data pemasukan ini?')">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mb-5 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="tanggal" class="text-xs font-semibold text-slate-600 block mb-1.5">
                        Tanggal <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" id="tanggal" name="tanggal"
                           value="{{ old('tanggal', $pemasukan->tanggal->format('Y-m-d')) }}" required
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2 text-sm
                                  focus:outline-none focus:ring-2 focus:ring-blue-400
                                  @error('tanggal') border-rose-400 @enderror">
                    @error('tanggal')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="nominal" class="text-xs font-semibold text-slate-600 block mb-1.5">
                        Nominal (Rp) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="nominal" name="nominal"
                           value="{{ old('nominal', $nominalDefault) }}"
                           min="1" step="any" placeholder="Contoh: 150000" required
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2 text-sm
                                  focus:outline-none focus:ring-2 focus:ring-blue-400
                                  @error('nominal') border-rose-400 @enderror">
                    @error('nominal')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="catatan" class="text-xs font-semibold text-slate-600 block mb-1.5">
                    Catatan (Opsional)
                </label>
                <textarea id="catatan" name="catatan" rows="3"
                          placeholder="Misal: Penjualan shift pagi"
                          class="w-full border border-slate-200 rounded-xl px-3.5 py-2 text-sm
                                 focus:outline-none focus:ring-2 focus:ring-blue-400
                                 @error('catatan') border-rose-400 @enderror">{{ old('catatan', $pemasukan->catatan) }}</textarea>
                @error('catatan')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('pemasukan.show', $pemasukan) }}"
               class="px-5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl transition">
                Batal
            </a>
            <button type="submit"
                    class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
