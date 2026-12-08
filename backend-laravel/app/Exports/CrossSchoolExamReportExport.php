<?php

namespace App\Exports;

use App\Models\ExamAttempt;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CrossSchoolExamReportExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        protected ?int $schoolId = null,
        protected ?int $periodId = null,
    ) {}

    public function collection()
    {
        return ExamAttempt::query()
            ->with([
                'student.school',
                'examSchedule.subject',
                'examSchedule.schoolClass',
                'examSchedule.examPeriod',
            ])
            ->when($this->schoolId, function (Builder $query): void {
                $query->whereHas('student', fn (Builder $q) => $q->withoutGlobalScopes()->where('school_id', $this->schoolId));
            })
            ->when($this->periodId, function (Builder $query): void {
                $query->whereHas('examSchedule', fn (Builder $q) => $q->where('exam_period_id', $this->periodId));
            })
            ->latest('started_at')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Sekolah',
            'NPSN',
            'Periode Ujian',
            'Mata Pelajaran',
            'Kelas',
            'No. Absen',
            'Nama Murid',
            'Status Sesi',
            'Nilai Akhir',
            'KKM',
            'Ketuntasan',
        ];
    }

    public function map($attempt): array
    {
        return [
            $attempt->student?->school?->name ?? '-',
            $attempt->student?->school?->npsn ?? '-',
            $attempt->examSchedule?->examPeriod?->name ?? '-',
            $attempt->examSchedule?->subject?->name ?? '-',
            $attempt->examSchedule?->schoolClass?->full_name ?? '-',
            $attempt->student?->nisn ?? '-',
            $attempt->student?->name ?? '-',
            $attempt->status,
            number_format((float) $attempt->total_score, 2),
            number_format((float) ($attempt->examSchedule?->passing_grade ?? 0), 2),
            is_null($attempt->is_passed) ? 'Belum Dinilai' : ($attempt->is_passed ? 'Tuntas' : 'Belum Tuntas'),
        ];
    }
}
