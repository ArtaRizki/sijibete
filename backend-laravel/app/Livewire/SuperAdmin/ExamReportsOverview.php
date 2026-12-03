<?php

namespace App\Livewire\SuperAdmin;

use App\Exports\CrossSchoolExamReportExport;
use App\Models\ExamAttempt;
use App\Models\ExamPeriod;
use App\Models\School;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.panel')]
class ExamReportsOverview extends Component
{
    use WithPagination;

    public string $schoolFilter = '';
    public string $periodFilter = '';

    public function updatingSchoolFilter(): void
    {
        $this->periodFilter = '';
        $this->resetPage();
    }

    public function updatingPeriodFilter(): void
    {
        $this->resetPage();
    }

    public function exportExcel()
    {
        $schoolId = $this->schoolFilter !== '' ? (int) $this->schoolFilter : null;
        $periodId = $this->periodFilter !== '' ? (int) $this->periodFilter : null;

        return Excel::download(
            new CrossSchoolExamReportExport($schoolId, $periodId),
            'laporan-ujian-lintas-sekolah-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function render()
    {
        $schools = School::query()->orderBy('name')->get();

        $periods = ExamPeriod::withoutGlobalScopes()
            ->when($this->schoolFilter !== '', fn ($q) => $q->where('school_id', (int) $this->schoolFilter))
            ->orderByDesc('start_date')
            ->get();

        $attempts = ExamAttempt::query()
            ->with([
                'student.school',
                'examSchedule.subject',
                'examSchedule.schoolClass',
                'examSchedule.examPeriod',
            ])
            ->when($this->schoolFilter !== '', function ($query): void {
                $query->whereHas('student', fn ($q) => $q->withoutGlobalScopes()->where('school_id', (int) $this->schoolFilter));
            })
            ->when($this->periodFilter !== '', function ($query): void {
                $query->whereHas('examSchedule', fn ($q) => $q->where('exam_period_id', (int) $this->periodFilter));
            })
            ->latest('started_at')
            ->paginate(10);

        return view('livewire.super-admin.exam-reports-overview', [
            'schools' => $schools,
            'periods' => $periods,
            'attempts' => $attempts,
        ])->layoutData([
            'title' => 'Laporan Ujian Lintas Sekolah',
            'breadcrumb' => 'Laporan Ujian (Lintas Sekolah)',
        ]);
    }
}
