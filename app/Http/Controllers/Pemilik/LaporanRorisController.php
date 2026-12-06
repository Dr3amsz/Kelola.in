<?php

namespace App\Http\Controllers\Pemilik;

use App\Exports\LaporanRorisExport;
use App\Exports\LaporanRorisXlsxGenerator;
use App\Http\Controllers\Controller;
use App\Models\Roris;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class LaporanRorisController extends Controller
{
    /**
     * Halaman laporan RORIS (filter, ringkasan, tabel, dan pagination).
     */
    public function index(Request $request)
    {
        $this->authorizePermission('lihat-laporan-roris');

        $search = trim((string) $request->input('search', ''));
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');
        $statusNilai = $request->input('status_nilai');
        $errors = [];

        if ($dari && $sampai && $dari > $sampai) {
            $errors[] = 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.';
        }

        if (! empty($errors)) {
            $rorisList = Roris::whereRaw('1 = 0')->paginate(10)->withQueryString();
            $totalModal = 0;
            $totalPendapatan = 0;
            $nilaiRoris = 0;
        } else {
            $query = self::buildFilteredQuery($search, $dari, $sampai, $statusNilai);

            $totalModal = (float) (clone $query)->sum('total_modal');
            $totalPendapatan = (float) (clone $query)->sum('total_pendapatan');
            $nilaiRoris = (float) (clone $query)->sum('nilai_roris');

            $rorisList = $query
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();
        }

        return view('pemilik.laporan-roris.index', compact(
            'rorisList',
            'search',
            'dari',
            'sampai',
            'statusNilai',
            'totalModal',
            'totalPendapatan',
            'nilaiRoris',
            'errors'
        ));
    }

    /**
     * Ekspor laporan RORIS dalam format Excel (.xlsx) sesuai filter aktif.
     */
    public function excel(Request $request)
    {
        $this->authorizePermission('lihat-laporan-roris');

        $search = trim((string) $request->input('search', ''));
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');
        $statusNilai = $request->input('status_nilai');

        if ($dari && $sampai && $dari > $sampai) {
            return redirect()->route('pemilik.roris.laporan', $request->only(['search', 'dari', 'sampai', 'status_nilai']))
                ->withErrors(['dari' => 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.']);
        }

        $periodeLabel = match (true) {
            (bool) ($dari && $sampai) => "{$dari}_sd_{$sampai}",
            (bool) $dari => "dari_{$dari}",
            (bool) $sampai => "sampai_{$sampai}",
            default => 'semua_periode',
        };

        $filename = 'Laporan_RORIS_'.$periodeLabel.'.xlsx';

        if (class_exists(Excel::class)) {
            return Excel::download(new LaporanRorisExport($search, $dari, $sampai, $statusNilai), $filename);
        }

        $generator = new LaporanRorisXlsxGenerator($search, $dari, $sampai, $statusNilai);

        return response($generator->toXlsxBinary(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Query builder bersama untuk halaman laporan dan ekspor Excel.
     */
    public static function buildFilteredQuery(?string $search = null, ?string $dari = null, ?string $sampai = null, ?string $statusNilai = null): Builder
    {
        $search = trim((string) $search);

        return Roris::with('user')
            ->withCount('details')
            ->when($search !== '', function (Builder $query) use ($search) {
                $numericId = ltrim(str_ireplace('#RORIS-', '', $search), '0');

                $query->where(function (Builder $q) use ($search, $numericId) {
                    $q->where('catatan', 'like', "%{$search}%")
                        ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%");
                        });

                    if ($numericId !== '' && ctype_digit($numericId)) {
                        $q->orWhere('id', (int) $numericId);
                    }
                });
            })
            ->when($dari, function (Builder $query, string $dari) {
                $query->whereDate('tanggal', '>=', $dari);
            })
            ->when($sampai, function (Builder $query, string $sampai) {
                $query->whereDate('tanggal', '<=', $sampai);
            })
            ->when($statusNilai === 'surplus', function (Builder $query) {
                $query->where('nilai_roris', '>=', 0);
            })
            ->when($statusNilai === 'minus', function (Builder $query) {
                $query->where('nilai_roris', '<', 0);
            });
    }

    // ─── Helper ────────────────────────────────────────────────────────────────

    private function authorizePermission(string $slug): void
    {
        if (! auth()->user()?->hasRole('pemilik_toko')) {
            abort(403, 'Akses Ditolak: Halaman ini hanya untuk Pemilik Toko.');
        }
    }
}
