<?php

namespace App\Exports;

use App\Http\Controllers\RaportController;
use App\Models\Raport;
use App\Models\Siswa;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Template nilai raport satu tingkat (rombel A dan B sekaligus).
 * Kolom: No, NIS, Nama Siswa, Rombel, lalu satu kolom per nama kitab.
 * Siswa sudah terisi; nilai yang pernah tersimpan ikut terisi. Cukup isi/ubah angka nilai.
 */
class NilaiRaportTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    private string $kelas;
    private array $kitab;
    private array $rows = [];

    public function __construct(string $kelas)
    {
        $this->kelas = $kelas;
        $this->kitab = RaportController::KITAB[$kelas] ?? [];

        $siswas = Siswa::where('kelas', $kelas)->where('status', 'Aktif')
            ->orderBy('rombel')->orderBy('nama')->get();

        $nilai = Raport::whereIn('siswa_id', $siswas->pluck('id'))
            ->where('tahun_pelajaran', RaportController::TAHUN_PELAJARAN)
            ->get()
            ->groupBy('siswa_id');

        $no = 1;
        foreach ($siswas as $s) {
            $peta = ($nilai->get($s->id) ?? collect())->pluck('nilai', 'mapel');
            $baris = [$no++, (string) $s->nis, $s->nama, (string) $s->rombel];
            foreach ($this->kitab as $k) {
                $baris[] = $peta->has($k) ? (int) $peta[$k] : '';
            }
            $this->rows[] = $baris;
        }
    }

    public function array(): array
    {
        return $this->rows;
    }

    /** Nama sheet = nama kelas, supaya import bisa mengenali kelasnya (template semua kelas). */
    public function title(): string
    {
        return mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $this->kelas), 0, 31);
    }

    public function headings(): array
    {
        return array_merge(['No', 'NIS', 'Nama Siswa', 'Rombel'], $this->kitab);
    }

    public function columnFormats(): array
    {
        return ['B' => NumberFormat::FORMAT_TEXT];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $jumlahKolom = 4 + count($this->kitab);
                $kolomAkhir = Coordinate::stringFromColumnIndex($jumlahKolom);
                $last = count($this->rows) + 1;

                $sheet->getStyle("A1:{$kolomAkhir}1")->getFont()->setBold(true);
                $sheet->getStyle("A1:{$kolomAkhir}1")->getFill()
                    ->setFillType('solid')->getStartColor()->setRGB('FFFF00');
                $sheet->getStyle("A1:{$kolomAkhir}1")->getAlignment()->setWrapText(true);
                $sheet->freezePane('E2');

                if ($last < 2 || count($this->kitab) === 0) {
                    return;
                }

                $rule = $sheet->getCell('E2')->getDataValidation();
                $rule->setType(DataValidation::TYPE_WHOLE);
                $rule->setOperator(DataValidation::OPERATOR_BETWEEN);
                $rule->setFormula1('0');
                $rule->setFormula2('100');
                $rule->setAllowBlank(true);
                $rule->setShowErrorMessage(true);
                $rule->setErrorTitle('Nilai tidak valid');
                $rule->setError('Isi angka bulat 0 sampai 100.');

                for ($c = 5; $c <= $jumlahKolom; $c++) {
                    $huruf = Coordinate::stringFromColumnIndex($c);
                    for ($r = 2; $r <= $last; $r++) {
                        $sheet->getCell($huruf . $r)->setDataValidation(clone $rule);
                    }
                }
            },
        ];
    }
}
