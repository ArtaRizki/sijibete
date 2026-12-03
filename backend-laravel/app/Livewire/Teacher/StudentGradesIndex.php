<?php

namespace App\Livewire\Teacher;

use App\Exports\StudentGradesExport;
use App\Models\ExamAttempt;
use App\Models\ExamPeriod;
use App\Models\SchoolClass;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.panel')]
class StudentGradesIndex extends Component
{
    public string $periodFilter = '';
    public string $subjectFilter = '';
    public string $classFilter = '';

    public function mount(): void
    {
        $user = auth()->user();
        if ($user->isTeacher() && ! $user->isHomeroomTeacher()) {
            abort(403, 'Halaman Nilai Murid hanya dapat diakses oleh Wali Kelas atau Admin Sekolah.');
        }

        $latestPeriod = ExamPeriod::query()->latest('start_date')->first();
        if ($latestPeriod) {
            $this->periodFilter = (string) $latestPeriod->id;
        }
    }

    protected function getAccessibleClasses(): Collection
    {
        $user = auth()->user();

        return SchoolClass::query()
            ->with('academicYear')
            ->when($user->isTeacher(), fn ($q) => $q->where('homeroom_teacher_id', $user->id))
            ->whereHas('academicYear', fn ($q) => $q->where('is_active', true))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();
    }

    protected function buildGradeRows(Collection $accessibleClasses): Collection
    {
        $classIds = $this->classFilter !== ''
            ? collect([(int) $this->classFilter])->intersect($accessibleClasses->pluck('id'))
            : $accessibleClasses->pluck('id');

        if ($classIds->isEmpty()) {
            return collect();
        }

        $attempts = ExamAttempt::query()
            ->with(['student', 'examSchedule.subject', 'examSchedule.examPeriod', 'examSchedule.schoolClass'])
            ->whereHas('examSchedule', function ($q) use ($classIds): void {
                $q->whereIn('class_id', $classIds)
                    ->when($this->periodFilter !== '', fn ($p) => $p->where('exam_period_id', (int) $this->periodFilter))
                    ->when($this->subjectFilter !== '', fn ($s) => $s->where('subject_id', (int) $this->subjectFilter));
            })
            ->orderByDesc('attempt_number')
            ->get();

        $rows = $attempts->map(function (ExamAttempt $attempt): array {
            $status = is_null($attempt->is_passed)
                ? 'Sedang Mengerjakan'
                : ($attempt->is_passed ? 'Tuntas' : 'Belum Tuntas');

            return [
                'nisn' => $attempt->student?->nisn ?? '-',
                'student_name' => $attempt->student?->name ?? '-',
                'class_name' => $attempt->examSchedule?->schoolClass?->full_name ?? '-',
                'period_name' => $attempt->examSchedule?->examPeriod?->name ?? '-',
                'subject_name' => $attempt->examSchedule?->subject?->name ?? '-',
                'score' => (float) $attempt->total_score,
                'score_display' => number_format((float) $attempt->total_score, 2),
                'kkm_display' => number_format((float) ($attempt->examSchedule?->passing_grade ?? 75), 2),
                'is_passed' => $attempt->is_passed,
                'status_label' => $status,
            ];
        });

        if ($rows->isNotEmpty()) {
            return $rows->sortBy('student_name')->values();
        }

        // Jika belum ada attempt, tampilkan daftar murid kelas binaan dengan status Belum Ujian
        return StudentClassEnrollment::query()
            ->with(['student', 'schoolClass'])
            ->whereIn('class_id', $classIds)
            ->get()
            ->map(fn ($enr): array => [
                'nisn' => $enr->student?->nisn ?? '-',
                'student_name' => $enr->student?->name ?? '-',
                'class_name' => $enr->schoolClass?->full_name ?? '-',
                'period_name' => '-',
                'subject_name' => '-',
                'score' => 0.0,
                'score_display' => '-',
                'kkm_display' => '-',
                'is_passed' => null,
                'status_label' => 'Belum Ujian',
            ])
            ->sortBy('student_name')
            ->values();
    }

    public function exportExcel()
    {
        $rows = $this->buildGradeRows($this->getAccessibleClasses());

        return Excel::download(
            new StudentGradesExport($rows),
            'rekap-nilai-murid-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function render()
    {
        $accessibleClasses = $this->getAccessibleClasses();
        $periods = ExamPeriod::query()->latest('start_date')->get();
        $subjects = Subject::query()->orderBy('name')->get();
        $rows = $this->buildGradeRows($accessibleClasses);

        return view('livewire.teacher.student-grades-index', [
            'accessibleClasses' => $accessibleClasses,
            'periods' => $periods,
            'subjects' => $subjects,
            'rows' => $rows,
        ])->layoutData([
            'title' => 'Rekap Nilai Murid',
            'breadcrumb' => 'Wali Kelas / Nilai Murid',
        ]);
    }
}
