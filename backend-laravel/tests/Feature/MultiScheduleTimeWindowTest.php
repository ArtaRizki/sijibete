<?php

namespace Tests\Feature;

use App\Livewire\Teacher\ProctorSchedulesIndex;
use App\Models\AcademicYear;
use App\Models\ExamPeriod;
use App\Models\ExamSchedule;
use App\Models\ExamScheduleOverride;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use App\Models\User;
use App\Services\ExamSessionService;
use App\Services\ExamTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MultiScheduleTimeWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_multiple_schedules_same_day_and_expired_window_requires_override(): void
    {
        $school = School::query()->create([
            'name' => 'SD Nusantara',
            'npsn' => '87654321',
            'address' => 'Jl. Merdeka 10',
        ]);

        $year = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $teacher = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $period = ExamPeriod::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'PSAS',
            'exam_type' => 'pas',
            'start_date' => today(),
            'end_date' => today()->addWeek(),
        ]);

        $math = Subject::query()->create(['school_id' => $school->id, 'code' => 'MTK', 'name' => 'Matematika']);
        $sbk = Subject::query()->create(['school_id' => $school->id, 'code' => 'SBK', 'name' => 'Seni Budaya']);
        $class = SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '4', 'name' => null]);

        $mathBank = QuestionBank::query()->create(['school_id' => $school->id, 'subject_id' => $math->id, 'grade_level' => '4', 'title' => 'Bank MTK', 'created_by' => $teacher->id]);
        $sbkBank = QuestionBank::query()->create(['school_id' => $school->id, 'subject_id' => $sbk->id, 'grade_level' => '4', 'title' => 'Bank SBK', 'created_by' => $teacher->id]);

        foreach ([$mathBank, $sbkBank] as $bank) {
            Question::query()->create([
                'question_bank_id' => $bank->id,
                'question_type' => 'pg',
                'question_text' => '<p>Contoh soal</p>',
                'options_json' => [['id' => 'A', 'text' => 'Benar'], ['id' => 'B', 'text' => 'Salah']],
                'answer_key_json' => ['correct' => 'A'],
                'points' => 100,
                'is_active' => true,
            ]);
        }

        $student = Student::query()->create(['school_id' => $school->id, 'nisn' => '01', 'name' => 'Budi', 'gender' => 'L', 'is_active' => true]);
        StudentClassEnrollment::query()->create(['student_id' => $student->id, 'class_id' => $class->id, 'academic_year_id' => $year->id]);

        $this->actingAs($teacher);

        $pastStart = now()->subHours(2)->format('H:i');
        $pastEnd = now()->subHour()->format('H:i');
        $activeStart = now()->subMinutes(15)->format('H:i');
        $activeEnd = now()->addHour()->format('H:i');

        // 1. Guru buat jadwal Matematika (jam sudah berakhir) & SBK (jam aktif) di hari yang sama
        Livewire::test(ProctorSchedulesIndex::class)
            ->set('exam_period_id', (string) $period->id)
            ->set('subject_id', (string) $math->id)
            ->set('class_id', (string) $class->id)
            ->set('question_bank_id', (string) $mathBank->id)
            ->set('exam_date', today()->toDateString())
            ->set('start_time', $pastStart)
            ->set('end_time', $pastEnd)
            ->set('duration_minutes', '60')
            ->set('passing_grade', '75')
            ->set('status', 'active')
            ->call('saveSchedule')
            ->assertHasNoErrors();

        Livewire::test(ProctorSchedulesIndex::class)
            ->set('exam_period_id', (string) $period->id)
            ->set('subject_id', (string) $sbk->id)
            ->set('class_id', (string) $class->id)
            ->set('question_bank_id', (string) $sbkBank->id)
            ->set('exam_date', today()->toDateString())
            ->set('start_time', $activeStart)
            ->set('end_time', $activeEnd)
            ->set('duration_minutes', '60')
            ->set('passing_grade', '75')
            ->set('status', 'active')
            ->call('saveSchedule')
            ->assertHasNoErrors();

        $mathSchedule = ExamSchedule::query()->where('subject_id', $math->id)->firstOrFail();
        $sbkSchedule = ExamSchedule::query()->where('subject_id', $sbk->id)->firstOrFail();

        $tokenService = app(ExamTokenService::class);
        $mathToken = $tokenService->issueToken($mathSchedule, $teacher);
        $sbkToken = $tokenService->issueToken($sbkSchedule, $teacher);

        $sessionService = app(ExamSessionService::class);

        // 2. Murid bisa masuk jadwal SBK yang sedang aktif
        $sbkAttempt = $sessionService->joinExam('01', $sbkToken, 'device-1');
        $this->assertSame($sbkSchedule->id, $sbkAttempt->exam_schedule_id);

        // 3. Murid ditolak masuk jadwal Matematika karena jam sudah berakhir
        $blocked = false;
        try {
            $sessionService->joinExam('01', $mathToken, 'device-1');
        } catch (ValidationException $e) {
            $blocked = true;
        }
        $this->assertTrue($blocked, 'Expired exam schedule should block students without override.');

        // 4. Guru membuka akses khusus (susulan) untuk Matematika, lalu murid berhasil masuk
        ExamScheduleOverride::query()->create([
            'exam_schedule_id' => $mathSchedule->id,
            'student_id' => $student->id,
            'override_type' => 'susulan',
            'extra_minutes' => 0,
            'custom_start_at' => now()->subMinutes(5),
            'custom_end_at' => now()->addMinutes(30),
            'reason' => 'Susulan',
            'approved_by' => $teacher->id,
        ]);

        $mathAttempt = $sessionService->joinExam('01', $mathToken, 'device-1');
        $this->assertSame($mathSchedule->id, $mathAttempt->exam_schedule_id);
    }
}
