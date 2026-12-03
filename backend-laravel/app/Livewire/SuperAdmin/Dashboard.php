<?php

namespace App\Livewire\SuperAdmin;

use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class Dashboard extends Component
{
    public function render()
    {
        $activeExamRooms = ExamSchedule::query()->where('status', 'active')->count();
        $monthlySessions = ExamAttempt::query()
            ->whereYear('started_at', now()->year)
            ->whereMonth('started_at', now()->month)
            ->count();

        $gradedAttempts = ExamAttempt::query()->whereNotNull('is_passed')->count();
        $passedAttempts = ExamAttempt::query()->where('is_passed', true)->count();
        $passPercentage = $gradedAttempts > 0 ? round(($passedAttempts / $gradedAttempts) * 100, 1) : 0;

        $totalStudents = Student::withoutGlobalScopes()->where('is_active', true)->count();
        $activeQuestionBanks = QuestionBank::withoutGlobalScopes()->count();
        $totalSchools = School::query()->where('is_active', true)->count();

        $totalAttempts = ExamAttempt::query()->count();
        $completedAttempts = ExamAttempt::query()->whereIn('status', ['submitted', 'force_submitted'])->count();
        $inProgressAttempts = ExamAttempt::query()->where('status', 'in_progress')->count();
        $problematicSessions = ExamAttempt::query()
            ->where(function ($query): void {
                $query->where('violation_count', '>=', 1)
                    ->orWhere('is_locked', true)
                    ->orWhere('status', 'force_submitted');
            })
            ->count();

        $attendanceRate = $totalStudents > 0
            ? min(100, round(($totalAttempts / $totalStudents) * 100, 1))
            : 0;

        // Progres ujian per tingkat kelas dari data aktual
        $gradeOrder = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $existingGrades = SchoolClass::withoutGlobalScopes()
            ->select('grade_level')
            ->distinct()
            ->pluck('grade_level')
            ->toArray();

        $gradesToShow = collect($gradeOrder)
            ->filter(fn (string $g) => in_array($g, $existingGrades, true))
            ->values();

        if ($gradesToShow->isEmpty()) {
            $gradesToShow = collect(['VII', 'VIII', 'IX', 'XII']);
        }

        $gradeProgress = $gradesToShow->map(function (string $grade): array {
            $classIds = SchoolClass::withoutGlobalScopes()
                ->where('grade_level', $grade)
                ->pluck('id');

            $studentCount = DB::table('student_class_enrollments')
                ->whereNull('deleted_at')
                ->whereIn('class_id', $classIds)
                ->count();

            $scheduleIds = ExamSchedule::query()
                ->whereIn('class_id', $classIds)
                ->pluck('id');

            $doneCount = ExamAttempt::query()
                ->whereIn('exam_schedule_id', $scheduleIds)
                ->whereIn('status', ['submitted', 'force_submitted'])
                ->count();

            $percent = $studentCount > 0 ? min(100, (int) round(($doneCount / $studentCount) * 100)) : 0;

            return [
                'grade' => $grade,
                'students' => $studentCount,
                'completed' => $doneCount,
                'percent' => $percent,
            ];
        });

        return view('livewire.super-admin.dashboard', [
            'activeExamRooms' => $activeExamRooms,
            'monthlySessions' => $monthlySessions,
            'passPercentage' => $passPercentage,
            'totalStudents' => $totalStudents,
            'activeQuestionBanks' => $activeQuestionBanks,
            'totalSchools' => $totalSchools,
            'attendanceRate' => $attendanceRate,
            'problematicSessions' => $problematicSessions,
            'completedAttempts' => $completedAttempts,
            'inProgressAttempts' => $inProgressAttempts,
            'gradeProgress' => $gradeProgress,
        ])->layoutData([
            'title' => 'Dashboard Super Admin',
            'breadcrumb' => 'Dashboard Super Admin',
        ]);
    }
}
