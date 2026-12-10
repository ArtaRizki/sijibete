<?php

namespace Tests\Feature;

use App\Livewire\Shared\ExamMonitoring;
use App\Livewire\Teacher\EssayGrading;
use App\Livewire\Teacher\QuestionBlueprintsIndex;
use App\Livewire\Teacher\QuestionEditor;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionAssignment;
use App\Models\QuestionBlueprint;
use App\Models\Student;
use App\Models\StudentAnswer;
use App\Models\User;
use App\Services\ExamSessionService;
use App\Services\ExamTokenService;
use App\Services\GradingService;
use App\Services\ImageUploadService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ExamEngineAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_cannot_access_other_teachers_assignment_and_blueprint_weight_cannot_exceed_100(): void
    {
        $this->seed();

        $teacherSari = User::query()->where('email', 'guru@cbt.local')->firstOrFail();
        $teacherBudi = User::query()->where('email', 'guru2@cbt.local')->firstOrFail();
        $assignment = QuestionAssignment::query()->where('teacher_id', $teacherSari->id)->firstOrFail();

        // Guru Budi tidak boleh membuka penugasan Guru Sari (403)
        $this->actingAs($teacherBudi);
        $this->get(route('guru.questions.blueprints', $assignment->id))->assertForbidden();

        // Guru Sari sudah punya total bobot 100 dari CbtDemoExamSeeder -> tambah bobot baru harus ditolak!
        $this->actingAs($teacherSari);
        Livewire::test(QuestionBlueprintsIndex::class, ['assignment' => $assignment])
            ->set('question_type', 'pg')
            ->set('target_count', '1')
            ->set('weight_score', '10')
            ->call('addBlueprint')
            ->assertHasErrors(['weight_score']);
    }

    public function test_token_generation_excludes_ambiguous_chars_and_enforces_authorization(): void
    {
        $this->seed();

        $schedule = ExamSchedule::query()->firstOrFail();
        $proctor = User::query()->where('email', 'guru@cbt.local')->firstOrFail();
        $otherTeacher = User::query()->where('email', 'guru2@cbt.local')->firstOrFail();
        $schoolAdmin = User::query()->where('email', 'adminsekolah@cbt.local')->firstOrFail();

        $tokenService = app(ExamTokenService::class);

        // Pengawas terkait boleh generate token
        $token1 = $tokenService->issueToken($schedule, $proctor);
        $this->assertSame(6, strlen($token1));
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $token1);

        // Admin Sekolah boleh generate token
        $token2 = $tokenService->issueToken($schedule, $schoolAdmin);
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $token2);

        // Guru lain (bukan pengawas) ditolak
        $this->expectException(AuthorizationException::class);
        $tokenService->issueToken($schedule, $otherTeacher);
    }

    public function test_image_upload_service_compresses_oversized_images_to_max_1200px(): void
    {
        Storage::fake('public');

        $tmpFile = tempnam(sys_get_temp_dir(), 'cbt_img_');
        $img = imagecreatetruecolor(2400, 1200);
        $blue = imagecolorallocate($img, 25, 118, 210);
        imagefilledrectangle($img, 0, 0, 2400, 1200, $blue);
        imagejpeg($img, $tmpFile, 95);
        imagedestroy($img);

        $uploaded = new UploadedFile($tmpFile, 'big-photo.jpg', 'image/jpeg', null, true);
        $relPath = app(ImageUploadService::class)->storeQuestionImage($uploaded);

        $this->assertStringStartsWith('questions/soal_', $relPath);
        Storage::disk('public')->assertExists($relPath);

        $savedBytes = Storage::disk('public')->get($relPath);
        [$width, $height] = getimagesizefromstring($savedBytes);
        $this->assertSame(1200, $width);
        $this->assertSame(600, $height);
        @unlink($tmpFile);
    }

    public function test_api_exam_lifecycle_single_device_lock_hidden_keys_dynamic_url_and_partial_scoring(): void
    {
        $this->seed();

        // 1. Ping endpoint
        $this->getJson('/api/v1/ping')
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        // 2. Join Exam (Angga, NISN 12121212, Token CBT26X, Device A)
        $joinResp = $this->postJson('/api/v1/exam/join', [
            'nisn' => '12121212',
            'token' => 'CBT26X',
            'device_fingerprint' => 'android-device-A',
        ])->assertOk();

        $accessToken = $joinResp->json('access_token');
        $attemptId = $joinResp->json('attempt.id');
        $this->assertNotEmpty($accessToken);
        $this->assertNotEmpty($attemptId);

        // 3. Single-Device Lock: Device B harus ditolak!
        $this->postJson('/api/v1/exam/join', [
            'nisn' => '12121212',
            'token' => 'CBT26X',
            'device_fingerprint' => 'android-device-B',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['nisn']);

        // 4. GET /questions: tidak boleh ada answer_key_json & URL gambar mengikuti host LAN request
        $qResp = $this->withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
            'Host' => '192.168.1.99:8000',
        ])->getJson("http://192.168.1.99:8000/api/v1/exam/{$attemptId}/questions")
            ->assertOk();

        $questions = $qResp->json('questions');
        $this->assertCount(10, $questions);
        foreach ($questions as $q) {
            $this->assertArrayNotHasKey('answer_key_json', $q);
        }

        // Cek Dynamic Media URL (gambar segitiga harus mengarah ke host request 192.168.1.99:8000)
        $imgQuestion = collect($questions)->first(fn ($q) => str_contains($q['question_text'], '/storage/questions/'));
        $this->assertNotNull($imgQuestion);
        $this->assertStringContainsString('http://192.168.1.99:8000/storage/questions/', $imgQuestion['question_text']);

        // Cek deterministic option shuffling (panggil kedua kali urutan opsi identik!)
        $qResp2 = $this->withHeader('Authorization', 'Bearer ' . $accessToken)
            ->getJson("/api/v1/exam/{$attemptId}/questions")
            ->assertOk();
        $this->assertSame($questions[0]['options_json'], $qResp2->json('questions.0.options_json'));

        // 5. Uji Skoring Parsial PG Kompleks (kunci A,C; murid pilih A,B,C -> (2-1)/2 * 10 = 5.0)
        //    & Menjodohkan (4 pasangan; murid benar 3 -> 3/4 * 15 = 11.25)
        $pgkQuestion = Question::query()->where('question_type', 'pg_kompleks')->firstOrFail();
        $matchQuestion = Question::query()->where('question_type', 'menjodohkan')->firstOrFail();
        $essayQuestion = Question::query()->where('question_type', 'essay')->firstOrFail();

        $this->withHeader('Authorization', 'Bearer ' . $accessToken)
            ->postJson("/api/v1/exam/{$attemptId}/answers", [
                'answers' => [
                    [
                        'question_id' => $pgkQuestion->id,
                        'answer_json' => ['selected' => ['A', 'B', 'C']], // 2 benar - 1 salah = 50% of 10 = 5.00
                        'client_timestamp' => now()->toIso8601String(),
                    ],
                    [
                        'question_id' => $matchQuestion->id,
                        'answer_json' => ['pairs' => ['L1' => 'R2', 'L2' => 'R1', 'L3' => 'R4', 'L4' => 'R1']], // 3/4 of 15 = 11.25
                        'client_timestamp' => now()->toIso8601String(),
                    ],
                    [
                        'question_id' => $essayQuestion->id,
                        'answer_json' => ['text' => 'Keliling = 2(15+10) = 50 m, Luas = 15 x 10 = 150 m2.'],
                        'client_timestamp' => now()->toIso8601String(),
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('saved_count', 3);

        // 6. Submit via API (tidak boleh bocor kunci jawaban)
        $this->withHeader('Authorization', 'Bearer ' . $accessToken)
            ->postJson("/api/v1/exam/{$attemptId}/submit")
            ->assertOk()
            ->assertJsonPath('status', 'submitted');

        $pgkAns = StudentAnswer::query()->where('exam_attempt_id', $attemptId)->where('question_id', $pgkQuestion->id)->firstOrFail();
        $matchAns = StudentAnswer::query()->where('exam_attempt_id', $attemptId)->where('question_id', $matchQuestion->id)->firstOrFail();
        $essayAns = StudentAnswer::query()->where('exam_attempt_id', $attemptId)->where('question_id', $essayQuestion->id)->firstOrFail();

        $this->assertEquals(5.00, (float) $pgkAns->score_awarded);
        $this->assertEquals(11.25, (float) $matchAns->score_awarded);
        $this->assertNull($essayAns->is_correct);
        $this->assertEquals(0.00, (float) $essayAns->score_awarded);

        $attempt = ExamAttempt::query()->findOrFail($attemptId);
        $this->assertEquals(16.25, (float) $attempt->total_score);

        // 7. Koreksi Manual Essay oleh Guru -> total_score otomatis bertambah 15 -> 31.25!
        $teacherSari = User::query()->where('email', 'guru@cbt.local')->firstOrFail();
        $this->actingAs($teacherSari);

        Livewire::test(EssayGrading::class, ['schedule' => $attempt->examSchedule])
            ->set("scores.{$essayAns->id}", '15')
            ->call('saveScore', $essayAns->id)
            ->assertHasNoErrors();

        $this->assertEquals($teacherSari->id, $essayAns->fresh()->graded_by);
        $this->assertEquals(31.25, (float) $attempt->fresh()->total_score);
    }

    public function test_third_violation_triggers_force_submit_proctor_notification_and_monitoring_can_unblock(): void
    {
        $this->seed();

        $join = $this->postJson('/api/v1/exam/join', [
            'nisn' => '12121213', // Nadia Putri
            'token' => 'CBT26X',
            'device_fingerprint' => 'nadia-hp-1',
        ])->assertOk();

        $token = $join->json('access_token');
        $attemptId = $join->json('attempt.id');
        $proctor = User::query()->where('email', 'guru@cbt.local')->firstOrFail();

        // Pelanggaran 1 & 2
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/exam/{$attemptId}/violations", ['violation_type' => 'tab_switch', 'duration_seconds' => 3])
            ->assertOk()
            ->assertJsonPath('violation_count', 1)
            ->assertJsonPath('is_force_submitted', false);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/exam/{$attemptId}/violations", ['violation_type' => 'window_blur', 'duration_seconds' => 4])
            ->assertOk()
            ->assertJsonPath('violation_count', 2)
            ->assertJsonPath('is_force_submitted', false);

        // Pelanggaran ke-3 -> force_submitted + notifikasi pengawas!
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/exam/{$attemptId}/violations", ['violation_type' => 'app_paused', 'duration_seconds' => 5])
            ->assertOk()
            ->assertJsonPath('violation_count', 3)
            ->assertJsonPath('is_force_submitted', true);

        $attempt = ExamAttempt::query()->with('cheatLogs')->findOrFail($attemptId);
        $this->assertSame('force_submitted', $attempt->status);
        $this->assertGreaterThanOrEqual(1, $proctor->unreadNotifications()->count());

        // Pengawas memaafkan 1 log pelanggaran -> status kembali in_progress & violation_count jadi 2!
        $this->actingAs($proctor);
        $firstLog = $attempt->cheatLogs->first();

        Livewire::test(ExamMonitoring::class, ['schedule' => $attempt->examSchedule])
            ->call('openCheatModal', $attempt->id)
            ->call('forgiveCheatLog', $firstLog->id)
            ->call('resetLogin', $attempt->id);

        $attempt->refresh();
        $this->assertSame(2, $attempt->violation_count);
        $this->assertSame('in_progress', $attempt->status);
        $this->assertFalse($attempt->is_locked);

        // Setelah Reset Login, perangkat kedua bisa melanjutkan sesi & token lama dicabut!
        $rejoin = $this->postJson('/api/v1/exam/join', [
            'nisn' => '12121213',
            'token' => 'CBT26X',
            'device_fingerprint' => 'nadia-hp-cadangan',
        ])->assertOk()
            ->assertJsonPath('attempt.id', $attempt->id);

        $this->assertNotSame($token, $rejoin->json('access_token'));
        $this->assertSame(1, $attempt->student->tokens()->where('name', 'cbt-attempt-' . $attempt->id)->count());
    }

    public function test_soft_deleted_student_can_be_readded_without_duplicate_constraint_error(): void
    {
        $this->seed();
        $teacher = User::query()->where('email', 'guru@cbt.local')->firstOrFail();
        $this->actingAs($teacher);

        // Tambah murid baru
        Livewire::test(\App\Livewire\Teacher\HomeroomStudentsIndex::class)
            ->call('toggleForm')
            ->set('nisn', '55667788')
            ->set('name', 'Murid Lama')
            ->set('gender', 'L')
            ->call('save')
            ->assertHasNoErrors();

        $student = Student::withoutGlobalScopes()->where('nisn', '55667788')->firstOrFail();

        // Hapus (Soft Delete)
        Livewire::test(\App\Livewire\Teacher\HomeroomStudentsIndex::class)
            ->call('confirmDelete', $student->id)
            ->call('delete');
        $this->assertSoftDeleted('students', ['id' => $student->id]);

        // Tambah ulang dengan NISN yang sama -> harus restore otomatis tanpa error SQL!
        Livewire::test(\App\Livewire\Teacher\HomeroomStudentsIndex::class)
            ->call('toggleForm')
            ->set('nisn', '55667788')
            ->set('name', 'Murid Dipulihkan')
            ->set('gender', 'P')
            ->call('save')
            ->assertHasNoErrors();

        $restored = Student::withoutGlobalScopes()->where('nisn', '55667788')->firstOrFail();
        $this->assertNull($restored->deleted_at);
        $this->assertSame('Murid Dipulihkan', $restored->name);
        $this->assertSame('P', $restored->gender);
    }

    public function test_close_expired_attempts_command_auto_submits_overdue_sessions(): void
    {
        $this->seed();

        $attempt = app(ExamSessionService::class)->joinExam('12121214', 'CBT26X', 'rizky-device');
        $attempt->update([
            'started_at' => now()->subMinutes(15),
            'expires_at' => now()->subMinutes(2),
        ]);

        Artisan::call('cbt:close-expired-attempts');

        $attempt->refresh();
        $this->assertSame('force_submitted', $attempt->status);
        $this->assertNotNull($attempt->submitted_at);
        $this->assertNotNull($attempt->is_passed);
    }

    public function test_different_classes_can_share_same_nomor_absen_and_join_concurrent_exams_via_class_token(): void
    {
        $this->seed();

        $school = \App\Models\School::query()->firstOrFail();
        $year = \App\Models\AcademicYear::query()->where('school_id', $school->id)->where('is_active', true)->firstOrFail();
        $teacher = User::query()->where('email', 'guru@cbt.local')->firstOrFail();
        $subject = \App\Models\Subject::query()->where('school_id', $school->id)->firstOrFail();
        $period = \App\Models\ExamPeriod::query()->where('school_id', $school->id)->firstOrFail();
        $bank = \App\Models\QuestionBank::query()->where('school_id', $school->id)->firstOrFail();

        $class4A = \App\Models\SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '4', 'name' => 'A']);
        $class4B = \App\Models\SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '4', 'name' => 'B']);

        $this->actingAs($teacher);

        // Tambah Nomor Absen 1 di Kelas 4 A -> Budi 4A
        Livewire::test(\App\Livewire\Teacher\HomeroomStudentsIndex::class)
            ->set('selectedClassId', $class4A->id)
            ->call('toggleForm')
            ->set('nisn', '1')
            ->set('name', 'Budi Kelas 4A')
            ->set('gender', 'L')
            ->call('save')
            ->assertHasNoErrors();

        // Duplikat Nomor Absen 1 di kelas yang SAMA (4 A) harus ditolak
        Livewire::test(\App\Livewire\Teacher\HomeroomStudentsIndex::class)
            ->set('selectedClassId', $class4A->id)
            ->call('toggleForm')
            ->set('nisn', '1')
            ->set('name', 'Duplikat 4A')
            ->set('gender', 'L')
            ->call('save')
            ->assertHasErrors(['nisn']);

        // Tambah Nomor Absen 1 di Kelas 4 B -> Siti 4B (HARUS DIIZINKAN!)
        Livewire::test(\App\Livewire\Teacher\HomeroomStudentsIndex::class)
            ->set('selectedClassId', $class4B->id)
            ->call('toggleForm')
            ->set('nisn', '1')
            ->set('name', 'Siti Kelas 4B')
            ->set('gender', 'P')
            ->call('save')
            ->assertHasNoErrors();

        $sched4A = ExamSchedule::query()->create([
            'exam_period_id' => $period->id,
            'subject_id' => $subject->id,
            'class_id' => $class4A->id,
            'question_bank_id' => $bank->id,
            'proctor_id' => $teacher->id,
            'exam_date' => today(),
            'start_time' => '00:00:00',
            'end_time' => '23:59:00',
            'duration_minutes' => 60,
            'passing_grade' => 75,
            'token' => 'KLS4AA',
            'token_expires_at' => now()->addHours(4),
            'status' => 'active',
        ]);

        $sched4B = ExamSchedule::query()->create([
            'exam_period_id' => $period->id,
            'subject_id' => $subject->id,
            'class_id' => $class4B->id,
            'question_bank_id' => $bank->id,
            'proctor_id' => $teacher->id,
            'exam_date' => today(),
            'start_time' => '00:00:00',
            'end_time' => '23:59:00',
            'duration_minutes' => 60,
            'passing_grade' => 75,
            'token' => 'KLS4BB',
            'token_expires_at' => now()->addHours(4),
            'status' => 'active',
        ]);

        // Keduanya masuk bersamaan dengan Nomor Absen "1", dibedakan oleh Token kelasnya masing-masing!
        $join4A = $this->postJson('/api/v1/exam/join', [
            'nisn' => '1',
            'token' => 'KLS4AA',
            'device_fingerprint' => 'dev-budi-4a',
        ])->assertOk()
            ->assertJsonPath('student.name', 'Budi Kelas 4A')
            ->assertJsonPath('schedule.id', $sched4A->id);

        $join4B = $this->postJson('/api/v1/exam/join', [
            'nisn' => '1',
            'token' => 'KLS4BB',
            'device_fingerprint' => 'dev-siti-4b',
        ])->assertOk()
            ->assertJsonPath('student.name', 'Siti Kelas 4B')
            ->assertJsonPath('schedule.id', $sched4B->id);

        $this->assertNotSame($join4A->json('student.id'), $join4B->json('student.id'));
    }
}
