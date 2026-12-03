<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Dashboard extends Component
{
    public function render()
    {
        $schoolId = auth()->user()->school_id;

        $activeAcademicYear = AcademicYear::query()->where('is_active', true)->first();
        $totalTeachers = User::query()
            ->where('school_id', $schoolId)
            ->where('role', 'teacher')
            ->where('is_active', true)
            ->count();

        $totalClasses = SchoolClass::query()
            ->when($activeAcademicYear, fn ($q) => $q->where('academic_year_id', $activeAcademicYear->id))
            ->count();

        $totalStudents = Student::query()->where('is_active', true)->count();
        $totalSubjects = Subject::query()->count();

        $todaySchedulesCount = ExamSchedule::query()
            ->whereHas('examPeriod', fn ($q) => $q->where('school_id', $schoolId))
            ->whereDate('exam_date', today())
            ->where('status', 'active')
            ->count();

        $problematicSessionsCount = ExamAttempt::query()
            ->whereHas('student', fn ($q) => $q->where('school_id', $schoolId))
            ->where(function ($query): void {
                $query->where('violation_count', '>=', 1)
                    ->orWhere('is_locked', true)
                    ->orWhere('status', 'force_submitted');
            })
            ->count();

        return view('livewire.admin.dashboard', [
            'activeAcademicYear' => $activeAcademicYear,
            'totalTeachers' => $totalTeachers,
            'totalClasses' => $totalClasses,
            'totalStudents' => $totalStudents,
            'totalSubjects' => $totalSubjects,
            'todaySchedulesCount' => $todaySchedulesCount,
            'problematicSessionsCount' => $problematicSessionsCount,
        ])->layoutData([
            'title' => 'Dashboard Admin Sekolah',
            'breadcrumb' => 'Dashboard Admin Sekolah',
        ]);
    }
}
