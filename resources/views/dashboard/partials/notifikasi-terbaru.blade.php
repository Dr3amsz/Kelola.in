<div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm mt-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 class="text-base font-bold text-[#0F2B5C]">Notifikasi Terbaru</h2>
            <p class="text-xs text-slate-400 mt-0.5">Maksimal 5 pemberitahuan perubahan status pemasukan</p>
        </div>

        @if ($notifikasiTerbaru->whereNull('read_at')->isNotEmpty())
            <form method="POST" action="{{ route('pemasukan.notifikasi.baca') }}">
                @csrf
                <button type="submit"
                        class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-lg transition">
                    Tandai sudah dibaca
                </button>
            </form>
        @endif
    </div>

    @if ($notifikasiTerbaru->isEmpty())
        <div class="py-6 text-center text-slate-400 text-sm">
            Belum ada notifikasi.
        </div>
    @else
        <div class="space-y-2.5">
            @foreach ($notifikasiTerbaru as $notifikasi)
                @php
                    $belumDibaca = is_null($notifikasi->read_at);
                @endphp
                <div class="p-3.5 rounded-xl border transition flex flex-wrap items-center justify-between gap-3 {{ $belumDibaca ? 'bg-blue-50/60 border-blue-100' : 'bg-slate-50/70 border-slate-100' }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            @if ($belumDibaca)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-600 text-white">
                                    Belum dibaca
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-200 text-slate-600">
                                    Sudah dibaca
                                </span>
                            @endif
                            <span class="text-[11px] text-slate-400">{{ $notifikasi->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-sm text-slate-700 {{ $belumDibaca ? 'font-semibold' : '' }}">
                            {{ $notifikasi->data['pesan'] ?? '-' }}
                        </p>
                    </div>
                    @if (! empty($notifikasi->data['url']))
                        <a href="{{ $notifikasi->data['url'] }}"
                           class="text-xs font-semibold text-[#1A6CF0] hover:underline shrink-0">
                            Lihat detail
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
