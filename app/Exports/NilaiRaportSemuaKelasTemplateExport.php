<?php

namespace App\Exports;

use App\Http\Controllers\RaportController;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Template nilai raport SEMUA kelas dalam satu file: satu sheet per kelas
 * (NIS, nama, rombel, dan kolom tiap kitab sudah terisi).
 */
class NilaiRaportSemuaKelasTemplateExport implements WithMultipleSheets
{
    /** @param string[] $kelasList */
    public function __construct(private array $kelasList) {}

    public function sheets(): array
    {
        $sheets = [];
        foreach ($this->kelasList as $kelas) {
            if (! empty(RaportController::KITAB[$kelas] ?? [])) {
                $sheets[] = new NilaiRaportTemplateExport($kelas);
            }
        }

        return $sheets;
    }
}
