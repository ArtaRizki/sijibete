<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ExamAttempt;
use App\Models\ExamPeriod;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PercentageGradingFormulaTest extends TestCase
{
    use RefreshDatabase;

    public function test_recalculate_attempt_uses_earned_over_max_times_100(): void
    {
        $school = School::query()->create(['name' => 'SD Test', 'npsn' => '11223344', 'address' => 'Jl. A']);
        $year = AcademicYear::query()->create(['school_id' => $school->id, 'name' => '2026/2027', 'semester' => 'ganjil', 'is_active' => true]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'is_active' => true]);
        $period = ExamPeriod::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'PSAS', 'exam_type' => 'pas', 'start_date' => today(), 'end_date' => today()->addDay()]);
        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'SBK', 'name' => 'Seni Budaya']);
        $class = SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '4', 'name' => null]);
        $bank = QuestionBank::query()->create(['school_id' => $school->id, 'subject_id' => $subject->id, 'grade_level' => '4', 'title' => 'Bank SBK', 'created_by' => $teacher->id]);

        $q1 = Question::query()->create(['question_bank_id' => $bank->id, 'question_type' => 'pg', 'question_text' => '<p>1</p>', 'options_json' => [['id' => 'A', 'text' => 'A']], 'answer_key_json' => ['correct' => 'A'], 'points' => 2, 'is_active' => true]);
        $q2 = Question::query()->create(['question_bank_id' => $bank->id, 'question_type' => 'pg', 'question_text' => '<p>2</p>', 'options_json' => [['id' => 'A', 'text' => 'A']], 'answer_key_json' => ['correct' => 'A'], 'points' => 2, 'is_active' => true]);
        $q3 = Question::query()->create(['question_bank_id' => $bank->id, 'question_type' => 'pg', 'question_text' => '<p>3</p>', 'options_json' => [['id' => 'A', 'text' => 'A']], 'answer_key_json' => ['correct' => 'A'], 'points' => 2, 'is_active' => true]);

        $schedule = ExamSchedule::query()->create([
            'exam_period_id' => $period->id,
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'question_bank_id' => $bank->id,
            'proctor_id' => $teacher->id,
            'exam_date' => today(),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'duration_minutes' => 60,
            'passing_grade' => 65,
            'status' => 'active',
        ]);

        $student = Student::query()->create(['school_id' => $school->id, 'nisn' => '01', 'name' => 'Pratama', 'gender' => 'L', 'is_active' => true]);
        $attempt = ExamAttempt::query()->create([
            'exam_schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'question_order_json' => [$q1->id, $q2->id, $q3->id],
            'started_at' => now()->subMinutes(10),
            'expires_at' => now()->addMinutes(50),
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);

        StudentAnswer::query()->create(['exam_attempt_id' => $attempt->id, 'question_id' => $q1->id, 'answer_json' => ['selected' => 'A']]);
        StudentAnswer::query()->create(['exam_attempt_id' => $attempt->id, 'question_id' => $q2->id, 'answer_json' => ['selected' => 'B']]);
        StudentAnswer::query()->create(['exam_attempt_id' => $attempt->id, 'question_id' => $q3->id, 'answer_json' => ['selected' => 'A']]);

        $updated = app(GradingService::class)->recalculateAttempt($attempt);

        $this->assertEquals(66.67, (float) $updated->total_score);
        $this->assertTrue($updated->is_passed);
    }
}
