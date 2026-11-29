<?php

namespace App\Notifications;

use App\Models\Pemasukan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StatusPemasukanBerubahNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Pemasukan $pemasukan,
        public string $statusLama,
        public string $statusBaru,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $daftarStatus = Pemasukan::daftarStatus();
        $labelLama = $daftarStatus[$this->statusLama] ?? $this->statusLama;
        $labelBaru = $daftarStatus[$this->statusBaru] ?? $this->statusBaru;
        $tanggal = $this->pemasukan->tanggal->format('d-m-Y');
        $nominalFormat = number_format((float) $this->pemasukan->nominal, 0, ',', '.');

        return [
            'pemasukan_id' => $this->pemasukan->id,
            'tanggal' => $tanggal,
            'nominal' => (float) $this->pemasukan->nominal,
            'status_lama' => $this->statusLama,
            'status_baru' => $this->statusBaru,
            'label_status_lama' => $labelLama,
            'label_status_baru' => $labelBaru,
            'pesan' => "Status pemasukan tanggal {$tanggal} sebesar Rp {$nominalFormat} diubah dari {$labelLama} menjadi {$labelBaru}.",
            'url' => route('pemasukan.show', $this->pemasukan),
        ];
    }
}
