<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePemasukanRequest;
use App\Http\Requests\UpdatePemasukanRequest;
use App\Http\Requests\UpdateStatusPemasukanRequest;
use App\Models\LogAktivitas;
use App\Models\Pemasukan;
use App\Notifications\StatusPemasukanBerubahNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PemasukanController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('pemasukan.riwayat');
    }

    public function riwayat(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $query = Pemasukan::with('user')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('catatan', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal', '>=', $request->input('dari')))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal', '<=', $request->input('sampai')))
            ->when(
                $request->input('status', '') !== '' && in_array($request->input('status'), Pemasukan::STATUSES, true),
                fn ($q) => $q->where('status', $request->input('status'))
            )
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        $totalNominal = (clone $query)->sum('nominal');
        $pemasukanList = $query->paginate(10)->withQueryString();
        $statusList = Pemasukan::daftarStatus();

        return view('pemilik.pemasukan.riwayat', compact('pemasukanList', 'totalNominal', 'statusList', 'search'));
    }

    public function create(): View
    {
        return view('pemilik.pemasukan.create');
    }

    public function store(StorePemasukanRequest $request): RedirectResponse
    {
        $buktiPath = null;
        if ($request->hasFile('bukti_gambar')) {
            $buktiPath = $request->file('bukti_gambar')->store('bukti-pemasukan', 'public');
        }

        $pemasukan = Pemasukan::create([
            'tanggal' => $request->validated('tanggal'),
            'user_id' => $request->user()->id,
            'nominal' => $request->validated('nominal'),
            'status' => Pemasukan::STATUS_DIAJUKAN,
            'catatan' => $request->validated('catatan'),
            'bukti_gambar' => $buktiPath,
        ]);

        LogAktivitas::catat(
            'Catat Pemasukan',
            "Mencatat pemasukan tanggal {$pemasukan->tanggal->format('d-m-Y')} sebesar Rp ".number_format((float) $pemasukan->nominal, 0, ',', '.').'.',
            $pemasukan
        );

        return redirect()
            ->route('pemasukan.riwayat')
            ->with('success', 'Pemasukan berhasil disimpan.');
    }

    public function show(Pemasukan $pemasukan): View
    {
        $pemasukan->load('user');

        return view('pemilik.pemasukan.show', compact('pemasukan'));
    }

    public function edit(Pemasukan $pemasukan): View
    {
        if (! $pemasukan->bisaDiubah()) {
            abort(403, 'Data pemasukan yang sudah diproses tidak dapat diubah.');
        }

        return view('pemilik.pemasukan.edit', compact('pemasukan'));
    }

    public function update(UpdatePemasukanRequest $request, Pemasukan $pemasukan): RedirectResponse
    {
        $data = $request->safe()->only(['tanggal', 'nominal', 'catatan']);

        if ($request->hasFile('bukti_gambar')) {
            // Hapus gambar lama jika ada
            if ($pemasukan->bukti_gambar) {
                Storage::disk('public')->delete($pemasukan->bukti_gambar);
            }
            $data['bukti_gambar'] = $request->file('bukti_gambar')->store('bukti-pemasukan', 'public');
        }

        $pemasukan->update($data);

        LogAktivitas::catat(
            'Ubah Pemasukan',
            "Mengubah data pemasukan tanggal {$pemasukan->tanggal->format('d-m-Y')} menjadi Rp ".number_format((float) $pemasukan->nominal, 0, ',', '.').'.',
            $pemasukan
        );

        return redirect()
            ->route('pemasukan.show', $pemasukan)
            ->with('success', 'Pemasukan berhasil diperbarui.');
    }

    public function updateStatus(UpdateStatusPemasukanRequest $request, Pemasukan $pemasukan): RedirectResponse
    {
        $statusLama = $pemasukan->status;
        $statusBaru = $request->validated('status');

        $pemasukan->update(['status' => $statusBaru]);

        $daftarStatus = Pemasukan::daftarStatus();
        $labelLama = $daftarStatus[$statusLama] ?? $statusLama;
        $labelBaru = $daftarStatus[$statusBaru] ?? $statusBaru;

        LogAktivitas::catat(
            'Ubah Status Pemasukan',
            "Mengubah status pemasukan tanggal {$pemasukan->tanggal->format('d-m-Y')} dari {$labelLama} menjadi {$labelBaru}.",
            $pemasukan
        );

        // Kirim notifikasi ke pencatat pemasukan, kecuali pencatat sama dengan pengubah status
        if ($pemasukan->user && $pemasukan->user_id !== $request->user()->id) {
            $pemasukan->user->notify(
                new StatusPemasukanBerubahNotification($pemasukan, $statusLama, $statusBaru)
            );
        }

        return redirect()
            ->route('pemasukan.show', $pemasukan)
            ->with('success', 'Status berhasil diubah menjadi '.$pemasukan->labelStatus().'.');
    }

    public function log(Request $request): View
    {
        $logs = LogAktivitas::with('user')
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('dari')))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('sampai')))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('pemilik.pemasukan.log', compact('logs'));
    }

    public function bacaNotifikasi(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }
}
