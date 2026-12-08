<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return ['nomor_absen', 'nama', 'jenis_kelamin'];
    }

    public function array(): array
    {
        return [
            ['01', 'Contoh Murid Putra', 'L'],
            ['02', 'Contoh Murid Putri', 'P'],
        ];
    }
}
