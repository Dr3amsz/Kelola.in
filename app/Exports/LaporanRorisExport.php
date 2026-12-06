<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanRorisExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    private readonly LaporanRorisXlsxGenerator $generator;

    public function __construct(
        ?string $search = null,
        ?string $dari = null,
        ?string $sampai = null,
        ?string $statusNilai = null
    ) {
        $this->generator = new LaporanRorisXlsxGenerator($search, $dari, $sampai, $statusNilai);
    }

    public function title(): string
    {
        return $this->generator->title();
    }

    public function collection(): Collection
    {
        return $this->generator->rows();
    }

    public function headings(): array
    {
        return $this->generator->headings();
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DBEAFE']],
            ],
        ];
    }
}
