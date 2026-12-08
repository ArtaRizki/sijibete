<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentGradesExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(
        protected Collection $rows,
    ) {}

    public function collection(): Collection
    {
        return $this->rows->map(fn (array $row): array => [
            $row['nisn'],
            $row['student_name'],
            $row['class_name'],
            $row['period_name'],
            $row['subject_name'],
            $row['score_display'],
            $row['kkm_display'],
            $row['status_label'],
        ]);
    }

    public function headings(): array
    {
        return [
            'No. Absen',
            'Nama Murid',
            'Kelas',
            'Periode Ujian',
            'Mata Pelajaran',
            'Nilai',
            'KKM',
            'Status Ketuntasan',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
