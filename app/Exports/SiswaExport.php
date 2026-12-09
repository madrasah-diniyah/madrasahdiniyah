<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SiswaExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    private int $no = 0;

    public function __construct(private Collection $siswas) {}

    public function collection(): Collection
    {
        return $this->siswas;
    }

    public function headings(): array
    {
        return ['No', 'Nama Siswa', 'Jenis Kelamin', 'Tingkat', 'Kelas', 'NIS', 'Status'];
    }

    public function map($s): array
    {
        return [
            ++$this->no,
            $s->nama,
            $s->jenis_kelamin,
            $s->kelas,
            trim($s->kelas . ' ' . ($s->rombel ?? '')),
            $s->nis,
            $s->status,
        ];
    }
}
