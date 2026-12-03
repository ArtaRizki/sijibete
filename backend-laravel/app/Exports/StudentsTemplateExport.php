<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return ['nisn', 'nama', 'jenis_kelamin'];
    }

    public function array(): array
    {
        return [
            ['0099110001', 'Contoh Murid Putra', 'L'],
            ['0099110002', 'Contoh Murid Putri', 'P'],
        ];
    }
}
