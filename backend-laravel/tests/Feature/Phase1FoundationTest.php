<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ExamPeriod;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_data(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', ['email' => 'admin@cbt.local', 'role' => 'super_admin']);
        $this->assertDatabaseHas('schools', ['npsn' => '235432423']);
        $this->assertDatabaseHas('academic_years', ['name' => '2025/2026', 'semester' => 'genap', 'is_active' => true]);
        $this->assertDatabaseHas('users', ['email' => 'adminsekolah@cbt.local', 'role' => 'school_admin']);
        $this->assertDatabaseHas('users', ['email' => 'guru@cbt.local', 'name' => 'Sari Anggraini', 'role' => 'teacher']);
        $this->assertDatabaseHas('subjects', ['name' => 'Matematika']);
        $this->assertDatabaseHas('subjects', ['name' => 'IPA']);
        $this->assertDatabaseHas('classes', ['grade_level' => 'II', 'name' => 'A']);
        $this->assertDatabaseHas('classes', ['grade_level' => 'VII', 'name' => 'A']);
        $this->assertDatabaseHas('students', ['nisn' => '12121212', 'name' => 'Angga']);
        $this->assertSame(5, Student::withoutGlobalScopes()->count());
        $this->assertSame(2, User::query()->where('role', 'teacher')->count());
    }

    public function test_belongs_to_school_isolates_tenant_data_and_autofills_school_id(): void
    {
        $schoolA = School::query()->create(['npsn' => '10000001', 'name' => 'Sekolah A']);
        $schoolB = School::query()->create(['npsn' => '10000002', 'name' => 'Sekolah B']);

        $superAdmin = User::query()->create([
            'school_id' => null,
            'name' => 'Super',
            'email' => 'super@test.local',
            'password' => 'password',
            'role' => 'super_admin',
        ]);

        $adminA = User::query()->create([
            'school_id' => $schoolA->id,
            'name' => 'Admin A',
            'email' => 'admina@test.local',
            'password' => 'password',
            'role' => 'school_admin',
        ]);

        Subject::query()->create(['school_id' => $schoolA->id, 'code' => 'A1', 'name' => 'Mapel A']);
        Subject::query()->create(['school_id' => $schoolB->id, 'code' => 'B1', 'name' => 'Mapel B']);

        $this->actingAs($adminA);
        $this->assertSame(1, Subject::query()->count());
        $this->assertSame('Mapel A', Subject::query()->first()->name);

        $autoCreated = Subject::query()->create(['code' => 'A2', 'name' => 'Mapel A2']);
        $this->assertSame($schoolA->id, $autoCreated->school_id);

        $this->actingAs($superAdmin);
        $this->assertSame(3, Subject::query()->count());
    }

    public function test_question_hides_answer_key_json_when_serialized(): void
    {
        $school = School::query()->create(['npsn' => '10000003', 'name' => 'Sekolah C']);
        $teacher = User::query()->create([
            'school_id' => $school->id,
            'name' => 'Guru C',
            'email' => 'guruc@test.local',
            'password' => 'password',
            'role' => 'teacher',
        ]);
        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'MTK', 'name' => 'Matematika']);
        $bank = QuestionBank::query()->create([
            'school_id' => $school->id,
            'subject_id' => $subject->id,
            'grade_level' => 'VII',
            'title' => 'Bank Matematika VII',
            'created_by' => $teacher->id,
        ]);

        $question = Question::query()->create([
            'question_bank_id' => $bank->id,
            'question_type' => 'pg',
            'question_text' => '<p>2 + 2 = ?</p>',
            'options_json' => [
                ['id' => 'A', 'text' => '3', 'image_url' => null],
                ['id' => 'B', 'text' => '4', 'image_url' => null],
            ],
            'answer_key_json' => ['correct' => 'B'],
            'points' => 10.00,
        ]);

        $serialized = $question->toArray();
        $this->assertArrayNotHasKey('answer_key_json', $serialized);
        $this->assertSame(['correct' => 'B'], $question->answer_key_json);
    }

    public function test_exam_period_computed_status_accessor(): void
    {
        $school = School::query()->create(['npsn' => '10000004', 'name' => 'Sekolah D']);
        $ay = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2025/2026',
            'semester' => 'genap',
            'is_active' => true,
        ]);

        $pending = ExamPeriod::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $ay->id,
            'name' => 'PTS Mendatang',
            'exam_type' => 'pts',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ]);

        $active = ExamPeriod::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $ay->id,
            'name' => 'PAS Berlangsung',
            'exam_type' => 'pas',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ]);

        $inactive = ExamPeriod::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $ay->id,
            'name' => 'US Selesai',
            'exam_type' => 'us',
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ]);

        $this->assertSame('Pending', $pending->computed_status);
        $this->assertSame('Aktif', $active->computed_status);
        $this->assertSame('Tidak Aktif', $inactive->computed_status);
    }
}
