<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

/**
 * Template import Nilai Kegiatan satu kelas.
 * Kolom: No, Nama Siswa, Kelas, Jenis Kegiatan, Nilai, Predikat, Keterangan.
 * Semua siswa & jenis kegiatan sudah terisi; cukup isi kolom Nilai (Predikat/Keterangan boleh kosong).
 */
class NilaiKegiatanKelasTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithEvents
{
    /** @var array<int, array<int, mixed>> */
    private array $rows;

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return ['No', 'Nama Siswa', 'Kelas', 'Jenis Kegiatan', 'Nilai', 'Predikat', 'Keterangan'];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $last = count($this->rows) + 1;

                $sheet->getStyle('A1:G1')->getFont()->setBold(true);
                $sheet->getStyle('A1:G1')->getFill()
                    ->setFillType('solid')->getStartColor()->setRGB('FFFF00');
                $sheet->freezePane('A2');

                if ($last < 2) {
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
                for ($r = 3; $r <= $last; $r++) {
                    $sheet->getCell('E' . $r)->setDataValidation(clone $rule);
                }
            },
        ];
    }
}
