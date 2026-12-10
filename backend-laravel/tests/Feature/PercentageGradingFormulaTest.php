<?php

namespace Tests\Feature;

use App\Livewire\Shared\ExamMonitoring;
use App\Livewire\Teacher\EssayGrading;
use App\Livewire\Teacher\QuestionEditor;
use App\Livewire\Teacher\StudentGradesIndex;
use App\Models\AcademicYear;
use App\Models\ExamAttempt;
use App\Models\ExamPeriod;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionAssignment;
use App\Models\QuestionBank;
use App\Models\QuestionBlueprint;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAnswer;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use App\Models\User;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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

    public function test_student_grades_displays_score_formula_and_toggles_essay_benar_salah(): void
    {
        $school = School::query()->create(['name' => 'SD Nilai', 'npsn' => '33445566', 'address' => 'Jl. B']);
        $year = AcademicYear::query()->create(['school_id' => $school->id, 'name' => '2026/2027', 'semester' => 'ganjil', 'is_active' => true]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'is_active' => true]);
        $period = ExamPeriod::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'PSAS', 'exam_type' => 'pas', 'start_date' => today(), 'end_date' => today()->addDay()]);
        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'BIN', 'name' => 'Bahasa Indonesia']);
        $class = SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '5', 'name' => 'A']);
        $bank = QuestionBank::query()->create(['school_id' => $school->id, 'subject_id' => $subject->id, 'grade_level' => '5', 'title' => 'Bank BIN', 'created_by' => $teacher->id]);

        $pg = Question::query()->create([
            'question_bank_id' => $bank->id,
            'question_type' => 'pg',
            'question_text' => '<p>Sinonim kata pintar adalah...</p>',
            'options_json' => [['id' => 'A', 'text' => 'Cerdas'], ['id' => 'B', 'text' => 'Malas']],
            'answer_key_json' => ['correct' => 'A'],
            'points' => 10,
            'is_active' => true,
        ]);

        $essay = Question::query()->create([
            'question_bank_id' => $bank->id,
            'question_type' => 'essay',
            'question_text' => '<p>Jelaskan pengertian ide pokok paragraf!</p>',
            'options_json' => null,
            'answer_key_json' => ['rubric' => 'Gagasan utama yang menjadi dasar pengembangan paragraf.'],
            'points' => 15,
            'is_active' => true,
        ]);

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
            'passing_grade' => 75,
            'status' => 'active',
        ]);

        $student = Student::query()->create(['school_id' => $school->id, 'nisn' => '07', 'name' => 'Siti Aminah', 'gender' => 'P', 'is_active' => true]);
        StudentClassEnrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
        ]);

        $attempt = ExamAttempt::query()->create([
            'exam_schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'question_order_json' => [$pg->id, $essay->id],
            'started_at' => now()->subMinutes(10),
            'expires_at' => now()->addMinutes(50),
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);

        StudentAnswer::query()->create(['exam_attempt_id' => $attempt->id, 'question_id' => $pg->id, 'answer_json' => ['selected' => 'A']]);
        StudentAnswer::query()->create(['exam_attempt_id' => $attempt->id, 'question_id' => $essay->id, 'answer_json' => ['text' => 'Ide pokok adalah inti pembahasan utama dalam suatu paragraf.']]);

        app(GradingService::class)->recalculateAttempt($attempt);
        $this->assertEquals(40.00, (float) $attempt->fresh()->total_score); // 10 / 25 * 100

        $this->actingAs($teacher);

        $component = Livewire::test(StudentGradesIndex::class)
            ->assertSee('10 / 25')
            ->assertSee('10 / 25 × 100')
            ->assertSee('40.00')
            ->call('openDetailModal', $attempt->id)
            ->assertSee('Ide pokok adalah inti pembahasan utama dalam suatu paragraf.')
            ->assertSee('10 / 25 × 100 = 40.00');

        // 1. Ubah essay belum dikoreksi -> Benar (+15) => total skor 25 / 25 * 100 = 100.00
        $component->call('setEssayCorrectness', $essay->id, true)
            ->assertHasNoErrors()
            ->assertSee('25 / 25 × 100 = 100.00')
            ->assertSee('Ubah jadi Salah (0)');

        $attempt->refresh();
        $essayAns = StudentAnswer::query()->where('exam_attempt_id', $attempt->id)->where('question_id', $essay->id)->firstOrFail();
        $this->assertTrue($essayAns->is_correct);
        $this->assertEquals(15.0, (float) $essayAns->score_awarded);
        $this->assertEquals(100.0, (float) $attempt->total_score);
        $this->assertTrue($attempt->is_passed);

        // 2. Ubah dari Benar -> Salah (0) => total skor kembali 10 / 25 * 100 = 40.00
        $component->call('setEssayCorrectness', $essay->id, false)
            ->assertHasNoErrors()
            ->assertSee('10 / 25 × 100 = 40.00')
            ->assertSee('Ubah jadi Benar (+15)');

        $attempt->refresh();
        $essayAns->refresh();
        $this->assertFalse($essayAns->is_correct);
        $this->assertEquals(0.0, (float) $essayAns->score_awarded);
        $this->assertEquals(40.0, (float) $attempt->total_score);
        $this->assertFalse($attempt->is_passed);

        // 3. Verifikasi ExamMonitoring juga bisa toggle Benar <-> Salah dengan sinkron
        Livewire::test(ExamMonitoring::class, ['schedule' => $schedule])
            ->call('openDetailModal', $attempt->id)
            ->call('setEssayCorrectness', $essay->id, true)
            ->assertHasNoErrors();

        $this->assertEquals(100.0, (float) $attempt->fresh()->total_score);

        // 4. Verifikasi EssayGrading::setCorrectness juga bisa mengubah Benar -> Salah
        Livewire::test(EssayGrading::class, ['schedule' => $schedule])
            ->call('setCorrectness', $essayAns->id, false)
            ->assertHasNoErrors();

        $this->assertEquals(40.0, (float) $attempt->fresh()->total_score);

        // 5. Isolasi sekolah lain tidak bisa membuka detail attempt sekolah ini
        $otherSchool = School::query()->create(['name' => 'SD Asing', 'npsn' => '99887766', 'address' => 'Jl. C']);
        $otherAdmin = User::factory()->create(['school_id' => $otherSchool->id, 'role' => 'school_admin', 'is_active' => true]);
        $this->actingAs($otherAdmin);

        Livewire::test(StudentGradesIndex::class)
            ->call('openDetailModal', $attempt->id)
            ->assertStatus(404);
    }

    public function test_essay_with_exact_answer_auto_grades_case_insensitively_and_allows_teacher_override(): void
    {
        $school = School::query()->create(['name' => 'SD Essay Auto', 'npsn' => '44556677', 'address' => 'Jl. C']);
        $year = AcademicYear::query()->create(['school_id' => $school->id, 'name' => '2026/2027', 'semester' => 'ganjil', 'is_active' => true]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'is_active' => true]);
        $period = ExamPeriod::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'PSAS', 'exam_type' => 'pas', 'start_date' => today(), 'end_date' => today()->addDay()]);
        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'IPA', 'name' => 'IPA']);
        $class = SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '4', 'name' => 'A']);
        $bank = QuestionBank::query()->create(['school_id' => $school->id, 'subject_id' => $subject->id, 'grade_level' => '4', 'title' => 'Bank IPA', 'created_by' => $teacher->id]);

        $assignment = QuestionAssignment::query()->create([
            'exam_period_id' => $period->id,
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'question_bank_id' => $bank->id,
        ]);
        $blueprint = QuestionBlueprint::query()->create([
            'assignment_id' => $assignment->id,
            'question_type' => 'essay',
            'target_count' => 1,
            'weight_score' => 80,
            'scoring_mode' => 'partial',
        ]);

        $this->actingAs($teacher);

        // Guru membuat soal essay cukup isi "Jawaban Benar" tanpa wajib rubrik
        Livewire::test(QuestionEditor::class, ['assignment' => $assignment, 'blueprint' => $blueprint])
            ->set('question_text', '<p>siapa namamu</p>')
            ->set('points', '8')
            ->set('essayExactAnswer', 'Arta')
            ->set('essayRubric', '')
            ->call('saveQuestion')
            ->assertHasNoErrors();

        $essayQ = Question::query()->where('blueprint_id', $blueprint->id)->firstOrFail();
        $this->assertSame('Arta', $essayQ->answer_key_json['exact_answer']);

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
            'passing_grade' => 75,
            'status' => 'active',
        ]);

        // Murid 1 menjawab dengan huruf acak & spasi ("  aRtA ") -> Otomatis Benar (100.00)
        $student1 = Student::query()->create(['school_id' => $school->id, 'nisn' => '01', 'name' => 'Murid Benar', 'gender' => 'L', 'is_active' => true]);
        StudentClassEnrollment::query()->create(['student_id' => $student1->id, 'class_id' => $class->id, 'academic_year_id' => $year->id]);
        $attempt1 = ExamAttempt::query()->create([
            'exam_schedule_id' => $schedule->id,
            'student_id' => $student1->id,
            'attempt_number' => 1,
            'question_order_json' => [$essayQ->id],
            'started_at' => now()->subMinutes(5),
            'expires_at' => now()->addMinutes(55),
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);
        $ans1 = StudentAnswer::query()->create(['exam_attempt_id' => $attempt1->id, 'question_id' => $essayQ->id, 'answer_json' => ['text' => '  aRtA ']]);

        $grading = app(GradingService::class);
        $grading->recalculateAttempt($attempt1);

        $this->assertTrue($ans1->fresh()->is_correct);
        $this->assertEquals(8.0, (float) $ans1->fresh()->score_awarded);
        $this->assertNull($ans1->fresh()->graded_by);
        $this->assertEquals(100.0, (float) $attempt1->fresh()->total_score);

        // Murid 2 menjawab salah ("budi") -> Otomatis Salah (0.00), lalu Guru override jadi Benar!
        $student2 = Student::query()->create(['school_id' => $school->id, 'nisn' => '02', 'name' => 'Murid Salah', 'gender' => 'P', 'is_active' => true]);
        StudentClassEnrollment::query()->create(['student_id' => $student2->id, 'class_id' => $class->id, 'academic_year_id' => $year->id]);
        $attempt2 = ExamAttempt::query()->create([
            'exam_schedule_id' => $schedule->id,
            'student_id' => $student2->id,
            'attempt_number' => 1,
            'question_order_json' => [$essayQ->id],
            'started_at' => now()->subMinutes(5),
            'expires_at' => now()->addMinutes(55),
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);
        $ans2 = StudentAnswer::query()->create(['exam_attempt_id' => $attempt2->id, 'question_id' => $essayQ->id, 'answer_json' => ['text' => 'budi']]);

        $grading->recalculateAttempt($attempt2);
        $this->assertFalse($ans2->fresh()->is_correct);
        $this->assertEquals(0.0, (float) $attempt2->fresh()->total_score);

        // Guru membuka Nilai Murid -> preview jawaban "budi" & ubah jadi Benar
        Livewire::test(StudentGradesIndex::class)
            ->call('openDetailModal', $attempt2->id)
            ->assertSee('budi')
            ->assertSee('Ubah jadi Benar (+8)')
            ->call('setEssayCorrectness', $essayQ->id, true)
            ->assertHasNoErrors();

        $this->assertTrue($ans2->fresh()->is_correct);
        $this->assertEquals($teacher->id, $ans2->fresh()->graded_by);
        $this->assertEquals(100.0, (float) $attempt2->fresh()->total_score);

        // Hitung ulang berikutnya tetap mempertahankan keputusan guru
        $grading->recalculateAttempt($attempt2);
        $this->assertTrue($ans2->fresh()->is_correct);
        $this->assertEquals(100.0, (float) $attempt2->fresh()->total_score);
    }
}
