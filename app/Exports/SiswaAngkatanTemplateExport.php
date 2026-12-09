<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SiswaAngkatanTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [new SiswaAngkatanTemplateSheet('PUTRA'), new SiswaAngkatanTemplateSheet('PUTRI')];
    }
}
