<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePemasukanRequest;
use App\Http\Requests\UpdatePemasukanRequest;
use App\Http\Requests\UpdateStatusPemasukanRequest;
use App\Models\Pemasukan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        Pemasukan::create([
            'tanggal' => $request->validated('tanggal'),
            'user_id' => $request->user()->id,
            'nominal' => $request->validated('nominal'),
            'status' => Pemasukan::STATUS_DIAJUKAN,
            'catatan' => $request->validated('catatan'),
        ]);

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
        $pemasukan->update($request->safe()->only(['tanggal', 'nominal', 'catatan']));

        return redirect()
            ->route('pemasukan.show', $pemasukan)
            ->with('success', 'Pemasukan berhasil diperbarui.');
    }

    public function updateStatus(UpdateStatusPemasukanRequest $request, Pemasukan $pemasukan): RedirectResponse
    {
        $pemasukan->update(['status' => $request->validated('status')]);

        return redirect()
            ->route('pemasukan.show', $pemasukan)
            ->with('success', 'Status berhasil diubah menjadi '.$pemasukan->labelStatus().'.');
    }
}
