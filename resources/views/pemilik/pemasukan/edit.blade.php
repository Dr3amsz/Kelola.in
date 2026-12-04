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
          enctype="multipart/form-data"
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

            {{-- Bukti Gambar --}}
            <div>
                <label for="bukti_gambar" class="text-xs font-semibold text-slate-600 block mb-1.5">
                    Bukti Gambar <span class="font-normal text-slate-400">(Opsional &middot; JPG, PNG, WebP &middot; maks. 2 MB)</span>
                </label>

                {{-- Tampilkan gambar yang sudah ada --}}
                @if ($pemasukan->bukti_gambar)
                    <div class="mb-3 flex items-center gap-3">
                        <img src="{{ asset('storage/' . $pemasukan->bukti_gambar) }}"
                             alt="Bukti pemasukan"
                             class="h-20 w-20 object-cover rounded-xl border border-slate-200">
                        <span class="text-xs text-slate-500">Gambar saat ini. Unggah gambar baru untuk menggantinya.</span>
                    </div>
                @endif

                <input type="file" id="bukti_gambar" name="bukti_gambar"
                       accept="image/jpeg,image/png,image/webp"
                       onchange="previewBukti(this)"
                       class="w-full rounded-xl border border-slate-300 text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-l-xl file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 focus:border-blue-500 focus:ring-blue-500 @error('bukti_gambar') border-rose-400 @enderror">
                <div id="bukti-preview-wrap" class="mt-3 hidden">
                    <p class="text-xs text-slate-500 mb-1.5">Preview gambar baru:</p>
                    <img id="bukti-preview" src="" alt="Preview gambar baru"
                         class="h-32 w-32 object-cover rounded-xl border border-slate-200">
                </div>
                @error('bukti_gambar')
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

<script>
function previewBukti(input) {
    const wrap = document.getElementById('bukti-preview-wrap');
    const img  = document.getElementById('bukti-preview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            wrap.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        img.src = '';
        wrap.classList.add('hidden');
    }
}
</script>
@endsection
