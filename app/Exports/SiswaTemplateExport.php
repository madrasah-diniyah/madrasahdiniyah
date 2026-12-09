<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SiswaTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function headings(): array
    {
        return ['NIS', 'NISN', 'Nama', 'Kelas', 'Rombel', 'Wali Kelas', 'Status'];
    }

    public function array(): array
    {
        return [
            ['2024001', '0012345678', 'Ahmad Zaki', 'I Diniyah', 'A', 'UST. Ahmad Taufik', 'Aktif'],
        ];
    }
}
