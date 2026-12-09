<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SiswaAngkatanTemplateSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    public function __construct(private string $judul) {}

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return ['NO', 'NAMA', 'JENIS KELAMIN', 'NIS', 'NISN'];
    }

    public function title(): string
    {
        return $this->judul;
    }
}
