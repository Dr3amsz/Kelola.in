<?php

namespace App\Models;

use Database\Factories\PemasukanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pemasukan extends Model
{
    /** @use HasFactory<PemasukanFactory> */
    use HasFactory;

    protected $table = 'pemasukan_harian';

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DITOLAK = 'ditolak';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_DIAJUKAN,
        self::STATUS_DIPROSES,
        self::STATUS_SELESAI,
        self::STATUS_DITOLAK,
    ];

    protected $fillable = [
        'tanggal',
        'user_id',
        'nominal',
        'status',
        'catatan',
        'bukti_gambar',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => self::STATUS_DIAJUKAN,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'decimal:2',
        ];
    }

    /**
     * Daftar seluruh status yang tersedia beserta labelnya.
     *
     * @return array<string, string>
     */
    public static function daftarStatus(): array
    {
        return [
            self::STATUS_DIAJUKAN => 'Diajukan',
            self::STATUS_DIPROSES => 'Diproses',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_DITOLAK => 'Ditolak',
        ];
    }

    public function labelStatus(): string
    {
        return self::daftarStatus()[$this->status] ?? 'Diajukan';
    }

    public function badgeStatusClass(): string
    {
        return match ($this->status) {
            self::STATUS_DIPROSES => 'bg-blue-50 text-blue-700',
            self::STATUS_SELESAI => 'bg-emerald-50 text-emerald-700',
            self::STATUS_DITOLAK => 'bg-rose-50 text-rose-700',
            default => 'bg-amber-50 text-amber-700',
        };
    }

    /**
     * Daftar status tujuan yang valid dari status saat ini.
     *
     * @return list<string>
     */
    public function statusBerikutnya(): array
    {
        return match ($this->status) {
            self::STATUS_DIAJUKAN => [self::STATUS_DIPROSES, self::STATUS_DITOLAK],
            self::STATUS_DIPROSES => [self::STATUS_SELESAI, self::STATUS_DITOLAK],
            default => [],
        };
    }

    public function bisaPindahKe(string $status): bool
    {
        return in_array($status, $this->statusBerikutnya(), true);
    }

    public function bisaDiubah(): bool
    {
        return $this->status === self::STATUS_DIAJUKAN;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
