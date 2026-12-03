<?php

namespace App\Livewire\Teacher;

use App\Models\ExamSchedule;
use App\Models\QuestionAssignment;
use App\Models\SchoolClass;
use App\Models\StudentClassEnrollment;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();

        $homeroomClasses = SchoolClass::query()
            ->with('academicYear')
            ->withCount('enrollments')
            ->where('homeroom_teacher_id', $user->id)
            ->whereHas('academicYear', fn ($q) => $q->where('is_active', true))
            ->get();

        $homeroomStudentCount = StudentClassEnrollment::query()
            ->whereIn('class_id', $homeroomClasses->pluck('id'))
            ->count();

        $assignmentCount = QuestionAssignment::query()
            ->where('teacher_id', $user->id)
            ->count();

        $proctorScheduleCount = ExamSchedule::query()
            ->where('proctor_id', $user->id)
            ->count();

        return view('livewire.teacher.dashboard', [
            'homeroomClasses' => $homeroomClasses,
            'homeroomStudentCount' => $homeroomStudentCount,
            'assignmentCount' => $assignmentCount,
            'proctorScheduleCount' => $proctorScheduleCount,
        ])->layoutData([
            'title' => 'Dashboard Guru',
            'breadcrumb' => 'Dashboard Guru',
        ]);
    }
}
