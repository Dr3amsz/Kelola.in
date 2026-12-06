<?php

namespace App\Exports;

use App\Http\Controllers\Pemilik\LaporanRorisController;
use Illuminate\Support\Collection;

class LaporanRorisXlsxGenerator
{
    public function __construct(
        private readonly ?string $search = null,
        private readonly ?string $dari = null,
        private readonly ?string $sampai = null,
        private readonly ?string $statusNilai = null
    ) {}

    public function title(): string
    {
        return 'Laporan RORIS';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'No',
            'No. RORIS',
            'Tanggal RORIS',
            'Dibuat Oleh',
            'Jumlah Item',
            'Total Modal (Rp)',
            'Total Pendapatan (Rp)',
            'Nilai RORIS (Rp)',
            'Catatan',
        ];
    }

    public function rows(): Collection
    {
        $rorisList = LaporanRorisController::buildFilteredQuery(
            $this->search,
            $this->dari,
            $this->sampai,
            $this->statusNilai
        )
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return $rorisList->values()->map(fn ($r, $i) => [
            'No' => $i + 1,
            'No. RORIS' => '#RORIS-'.str_pad((string) $r->id, 4, '0', STR_PAD_LEFT),
            'Tanggal RORIS' => $r->tanggal->format('d-m-Y'),
            'Dibuat Oleh' => $r->user?->name ?? '-',
            'Jumlah Item' => (int) ($r->details_count ?? 0),
            'Total Modal (Rp)' => (float) $r->total_modal,
            'Total Pendapatan (Rp)' => (float) $r->total_pendapatan,
            'Nilai RORIS (Rp)' => (float) $r->nilai_roris,
            'Catatan' => $r->catatan ?: '-',
        ]);
    }

    /**
     * Menghasilkan konten biner .xlsx murni menggunakan ekstensi zlib bawaan PHP.
     */
    public function toXlsxBinary(): string
    {
        $rows = array_merge([$this->headings()], $this->rows()->map(fn (array $row) => array_values($row))->all());

        $sheetRowsXml = '';
        foreach ($rows as $rowIndex => $row) {
            $rNum = $rowIndex + 1;
            $sheetRowsXml .= '<row r="'.$rNum.'">';
            foreach ($row as $colIndex => $value) {
                $colRef = $this->columnLetter($colIndex + 1).$rNum;
                $styleAttr = $rowIndex === 0 ? ' s="1"' : '';

                if (is_int($value) || is_float($value)) {
                    $sheetRowsXml .= '<c r="'.$colRef.'"'.$styleAttr.'><v>'.$value.'</v></c>';
                } else {
                    $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $sheetRowsXml .= '<c r="'.$colRef.'"'.$styleAttr.' t="inlineStr"><is><t>'.$escaped.'</t></is></c>';
                }
            }
            $sheetRowsXml .= '</row>';
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="'.htmlspecialchars($this->title(), ENT_XML1 | ENT_QUOTES, 'UTF-8').'" sheetId="1" r:id="rId1"/></sheets>'
                .'</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/></patternFill></fill></fills>'
                .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
                .'</styleSheet>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetData>'.$sheetRowsXml.'</sheetData>'
                .'</worksheet>',
        ];

        return $this->buildZipArchive($files);
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = (int) (($index - $mod) / 26);
        }

        return $letter;
    }

    /**
     * @param  array<string, string>  $files
     */
    private function buildZipArchive(array $files): string
    {
        $data = '';
        $centralDirectory = '';
        $offset = 0;

        foreach ($files as $name => $content) {
            $nameLen = strlen($name);
            $uncompressedLen = strlen($content);
            $crc = crc32($content);
            $compressed = gzdeflate($content, 6);
            $compressedLen = strlen($compressed);

            $localHeader = "\x50\x4b\x03\x04\x14\x00\x00\x00\x08\x00\x00\x00\x00\x00"
                .pack('V', $crc)
                .pack('V', $compressedLen)
                .pack('V', $uncompressedLen)
                .pack('v', $nameLen)
                .pack('v', 0)
                .$name;

            $data .= $localHeader.$compressed;

            $centralHeader = "\x50\x4b\x01\x02\x14\x00\x14\x00\x00\x00\x08\x00\x00\x00\x00\x00"
                .pack('V', $crc)
                .pack('V', $compressedLen)
                .pack('V', $uncompressedLen)
                .pack('v', $nameLen)
                .pack('v', 0)
                .pack('v', 0)
                .pack('v', 0)
                .pack('v', 0)
                .pack('V', 0)
                .pack('V', $offset)
                .$name;

            $centralDirectory .= $centralHeader;
            $offset = strlen($data);
        }

        $count = count($files);
        $endOfCentralDir = "\x50\x4b\x05\x06\x00\x00\x00\x00"
            .pack('v', $count)
            .pack('v', $count)
            .pack('V', strlen($centralDirectory))
            .pack('V', strlen($data))
            .pack('v', 0);

        return $data.$centralDirectory.$endOfCentralDir;
    }
}
