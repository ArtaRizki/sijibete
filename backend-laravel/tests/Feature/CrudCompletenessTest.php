<?php

namespace Tests\Feature;

use App\Livewire\Admin\ClassesIndex;
use App\Livewire\Admin\ExamPeriodDetail;
use App\Livewire\Admin\QuestionOfficersIndex;
use App\Livewire\Shared\ChangePasswordModal;
use App\Livewire\SuperAdmin\QuestionBanksOverview;
use App\Livewire\SuperAdmin\SchoolsIndex;
use App\Livewire\Teacher\HomeroomStudentsIndex;
use App\Livewire\Teacher\ProctorSchedulesIndex;
use App\Livewire\Teacher\QuestionAssignmentsIndex;
use App\Livewire\Teacher\QuestionBlueprintsIndex;
use App\Livewire\Teacher\QuestionEditor;
use App\Models\AcademicYear;
use App\Models\ExamPeriod;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionAssignment;
use App\Models\QuestionBank;
use App\Models\QuestionBlueprint;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CrudCompletenessTest extends TestCase
{
    use RefreshDatabase;

    private function seedSchoolContext(): array
    {
        $school = School::query()->create([
            'name' => 'SDN Uji CRUD',
            'npsn' => '88887777',
            'address' => 'Jl. Merdeka',
        ]);

        $year = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2026/2027',
            'semester' => 'ganjil',
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'school_admin',
            'is_active' => true,
        ]);

        $teacher = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'teacher',
            'is_active' => true,
        ]);

        return compact('school', 'year', 'admin', 'teacher');
    }

    public function test_teacher_can_edit_and_soft_delete_question_package(): void
    {
        ['school' => $school, 'teacher' => $teacher] = $this->seedSchoolContext();
        $this->actingAs($teacher);

        Livewire::test(QuestionAssignmentsIndex::class)
            ->set('exam_period_name', 'PSAS')
            ->set('subject_name', 'Matematika')
            ->set('class_grade', '4')
            ->set('title', 'Paket Awal')
            ->set('description', 'Desc awal')
            ->set('instructions', 'Instr awal')
            ->call('saveAssignment')
            ->assertHasNoErrors();

        $assignment = QuestionAssignment::query()->where('teacher_id', $teacher->id)->firstOrFail();

        Livewire::test(QuestionAssignmentsIndex::class)
            ->call('editAssignment', $assignment->id)
            ->set('title', 'Paket Revisi')
            ->set('description', 'Desc revisi')
            ->call('saveAssignment')
            ->assertHasNoErrors();

        $assignment->refresh();
        $this->assertSame('Paket Revisi', $assignment->questionBank->title);
        $this->assertSame('Desc revisi', $assignment->questionBank->description);

        Livewire::test(QuestionAssignmentsIndex::class)
            ->call('confirmDelete', $assignment->id)
            ->call('deleteAssignment')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('question_assignments', ['id' => $assignment->id]);
        $this->assertSoftDeleted('question_banks', ['id' => $assignment->question_bank_id]);
    }

    public function test_teacher_can_soft_delete_own_proctor_schedule(): void
    {
        ['school' => $school, 'year' => $year, 'teacher' => $teacher] = $this->seedSchoolContext();

        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'MTK', 'name' => 'Matematika']);
        $class = SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '4', 'name' => 'A']);
        $period = ExamPeriod::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'PSAS',
            'exam_type' => 'pas',
            'start_date' => today(),
            'end_date' => today()->addWeek(),
        ]);
        $bank = QuestionBank::query()->create([
            'school_id' => $school->id,
            'subject_id' => $subject->id,
            'grade_level' => '4',
            'title' => 'Bank MTK',
            'created_by' => $teacher->id,
        ]);
        $schedule = ExamSchedule::query()->create([
            'exam_period_id' => $period->id,
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'question_bank_id' => $bank->id,
            'proctor_id' => $teacher->id,
            'exam_date' => today()->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '09:30:00',
            'duration_minutes' => 90,
            'passing_grade' => 75,
            'status' => 'active',
        ]);

        $this->actingAs($teacher);

        Livewire::test(ProctorSchedulesIndex::class)
            ->call('confirmDelete', $schedule->id)
            ->call('deleteSchedule')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('exam_schedules', ['id' => $schedule->id]);
    }

    public function test_school_admin_can_access_and_manage_students_across_classes(): void
    {
        ['admin' => $admin] = $this->seedSchoolContext();
        $this->actingAs($admin);

        // Even with 0 classes initially, route renders without 404
        $this->get(route('admin.students'))->assertOk();

        Livewire::test(HomeroomStudentsIndex::class)
            ->set('new_grade_level', '5')
            ->set('new_class_name', 'B')
            ->call('createClass')
            ->assertHasNoErrors()
            ->set('nisn', '01')
            ->set('name', 'Bintang Pratama')
            ->set('gender', 'L')
            ->call('save')
            ->assertHasNoErrors();

        $student = Student::query()->where('nisn', '01')->firstOrFail();
        $this->assertSame('Bintang Pratama', $student->name);

        $class = SchoolClass::query()->where('grade_level', '5')->where('name', 'B')->firstOrFail();
        $this->assertNull($class->homeroom_teacher_id);

        Livewire::test(HomeroomStudentsIndex::class)
            ->set('selectedClassId', $class->id)
            ->call('edit', $student->id)
            ->set('name', 'Bintang P. Updated')
            ->call('save')
            ->assertHasNoErrors()
            ->call('confirmDelete', $student->id)
            ->call('delete')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('students', ['id' => $student->id]);
    }

    public function test_teacher_can_access_master_classes_and_perform_full_crud(): void
    {
        ['teacher' => $teacher] = $this->seedSchoolContext();
        $this->actingAs($teacher);

        $this->get(route('guru.walikelas.classes'))->assertOk();

        Livewire::test(ClassesIndex::class)
            ->call('toggleForm')
            ->set('grade_level', '4')
            ->set('name', 'A')
            ->call('save')
            ->assertHasNoErrors();

        $created = SchoolClass::query()->where('grade_level', '4')->where('name', 'A')->firstOrFail();

        Livewire::test(ClassesIndex::class)
            ->call('edit', $created->id)
            ->set('name', 'Unggulan')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Unggulan', $created->fresh()->name);

        Livewire::test(ClassesIndex::class)
            ->call('confirmDelete', $created->id)
            ->call('delete')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('classes', ['id' => $created->id]);
    }

    public function test_super_admin_can_reset_school_admin_password_and_users_can_change_own_password(): void
    {
        ['school' => $school, 'admin' => $admin] = $this->seedSchoolContext();

        $superAdmin = User::factory()->create([
            'school_id' => null,
            'role' => 'super_admin',
            'is_active' => true,
            'password' => Hash::make('oldpass123'),
        ]);

        // 1. Super Admin resets School Admin password
        $this->actingAs($superAdmin);

        Livewire::test(SchoolsIndex::class)
            ->call('openResetPassword', $school->id)
            ->set('selectedAdminUserId', (string) $admin->id)
            ->set('newAdminPassword', 'adminbaru123')
            ->set('newAdminPasswordConfirmation', 'adminbaru123')
            ->call('submitResetPassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('adminbaru123', $admin->fresh()->password));

        // 2. Self-service ChangePasswordModal rejects wrong current password & accepts valid one
        $this->actingAs($admin->fresh());

        Livewire::test(ChangePasswordModal::class)
            ->call('openModal')
            ->set('current_password', 'salahpassword')
            ->set('new_password', 'gantisendiri99')
            ->set('new_password_confirmation', 'gantisendiri99')
            ->call('updatePassword')
            ->assertHasErrors(['current_password']);

        Livewire::test(ChangePasswordModal::class)
            ->call('openModal')
            ->set('current_password', 'adminbaru123')
            ->set('new_password', 'gantisendiri99')
            ->set('new_password_confirmation', 'gantisendiri99')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSet('savedSuccess', true);

        $this->assertTrue(Hash::check('gantisendiri99', $admin->fresh()->password));
    }

    public function test_search_filters_do_not_leak_across_tenants_or_filters(): void
    {
        ['school' => $schoolA, 'year' => $yearA, 'admin' => $adminA, 'teacher' => $teacherA] = $this->seedSchoolContext();

        $schoolB = School::query()->create(['name' => 'SDN Lain', 'npsn' => '99990001', 'address' => 'Bandung']);
        $yearB = AcademicYear::query()->create(['school_id' => $schoolB->id, 'name' => '2026/2027', 'semester' => 'ganjil', 'is_active' => true]);
        $teacherB = User::factory()->create(['school_id' => $schoolB->id, 'role' => 'teacher', 'name' => 'Bambang Rahasia', 'is_active' => true]);

        $subjectA = Subject::query()->create(['school_id' => $schoolA->id, 'code' => 'IPA', 'name' => 'Ilmu Alam']);
        $subjectB = Subject::query()->create(['school_id' => $schoolB->id, 'code' => 'IPS', 'name' => 'Sosial Khusus']);

        $classA = SchoolClass::query()->create(['school_id' => $schoolA->id, 'academic_year_id' => $yearA->id, 'grade_level' => '5', 'name' => 'A']);
        $classB = SchoolClass::query()->create(['school_id' => $schoolB->id, 'academic_year_id' => $yearB->id, 'grade_level' => '6', 'name' => 'Rahasia']);

        $periodA = ExamPeriod::query()->create(['school_id' => $schoolA->id, 'academic_year_id' => $yearA->id, 'name' => 'STS A', 'exam_type' => 'pts', 'start_date' => today(), 'end_date' => today()->addDays(5)]);
        $periodB = ExamPeriod::query()->create(['school_id' => $schoolB->id, 'academic_year_id' => $yearB->id, 'name' => 'STS B', 'exam_type' => 'pts', 'start_date' => today(), 'end_date' => today()->addDays(5)]);

        $bankA = QuestionBank::query()->create(['school_id' => $schoolA->id, 'subject_id' => $subjectA->id, 'grade_level' => '5', 'title' => 'Bank A', 'created_by' => $teacherA->id]);
        $bankB = QuestionBank::query()->create(['school_id' => $schoolB->id, 'subject_id' => $subjectB->id, 'grade_level' => '6', 'title' => 'Bank Rahasia Sekolah B', 'created_by' => $teacherB->id]);

        QuestionAssignment::query()->create(['exam_period_id' => $periodB->id, 'teacher_id' => $teacherB->id, 'subject_id' => $subjectB->id, 'class_id' => $classB->id, 'question_bank_id' => $bankB->id]);

        ExamSchedule::query()->create([
            'exam_period_id' => $periodB->id,
            'subject_id' => $subjectB->id,
            'class_id' => $classB->id,
            'question_bank_id' => $bankB->id,
            'proctor_id' => $teacherB->id,
            'exam_date' => today()->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'duration_minutes' => 60,
            'passing_grade' => 75,
            'status' => 'active',
        ]);

        $this->actingAs($adminA);

        Livewire::test(ExamPeriodDetail::class, ['period' => $periodA])
            ->set('search', 'Bambang Rahasia')
            ->assertDontSee('Bambang Rahasia')
            ->assertDontSee('Sosial Khusus');

        Livewire::test(QuestionOfficersIndex::class)
            ->set('search', 'Bank Rahasia Sekolah B')
            ->assertDontSee('Bank Rahasia Sekolah B')
            ->assertDontSee('Bambang Rahasia');

        $superAdmin = User::factory()->create(['school_id' => null, 'role' => 'super_admin', 'is_active' => true]);
        $this->actingAs($superAdmin);

        Livewire::test(QuestionBanksOverview::class)
            ->set('schoolFilter', (string) $schoolA->id)
            ->set('search', '6')
            ->assertDontSee('Bank Rahasia Sekolah B');
    }

    public function test_teacher_assignments_sync_with_master_data_and_blueprint_supports_edit_and_all_types(): void
    {
        ['school' => $school, 'year' => $year, 'teacher' => $teacher] = $this->seedSchoolContext();

        Subject::query()->create(['school_id' => $school->id, 'code' => 'INF', 'name' => 'Informatika', 'default_passing_grade' => 75]);
        $class5A = SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '5', 'name' => 'A']);

        $this->actingAs($teacher);

        Livewire::test(QuestionAssignmentsIndex::class)
            ->set('exam_period_name', 'PSAS')
            ->set('subject_name', 'Informatika')
            ->set('class_grade', '5 A')
            ->set('title', 'Ujian Informatika 5 A')
            ->set('description', 'Deskripsi Khusus')
            ->set('instructions', 'Baca soal dengan cermat.')
            ->call('saveAssignment')
            ->assertHasNoErrors();

        $assignment = QuestionAssignment::query()->where('teacher_id', $teacher->id)->firstOrFail();
        $this->assertSame($class5A->id, $assignment->class_id);

        Livewire::test(QuestionBlueprintsIndex::class, ['assignment' => $assignment])
            ->set('question_type', 'benar_salah')
            ->set('target_count', '2')
            ->set('weight_score', '40')
            ->call('addBlueprint')
            ->assertHasNoErrors();

        $bp = QuestionBlueprint::query()->where('assignment_id', $assignment->id)->where('question_type', 'benar_salah')->firstOrFail();

        Livewire::test(QuestionBlueprintsIndex::class, ['assignment' => $assignment])
            ->call('editBlueprint', $bp->id)
            ->set('target_count', '4')
            ->set('weight_score', '50')
            ->call('addBlueprint')
            ->assertHasNoErrors();

        $this->assertSame(4, $bp->fresh()->target_count);
        $this->assertSame(50.0, (float) $bp->fresh()->weight_score);
    }

    public function test_exam_join_and_runner_expose_bank_instructions_and_nomor_absen_labels(): void
    {
        ['school' => $school, 'year' => $year, 'teacher' => $teacher] = $this->seedSchoolContext();

        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'MTK', 'name' => 'Matematika']);
        $class = SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '5', 'name' => 'A']);
        $student = Student::query()->create(['school_id' => $school->id, 'nisn' => '15', 'name' => 'Ani Murid', 'is_active' => true]);
        StudentClassEnrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
        ]);

        $period = ExamPeriod::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'PSAS', 'exam_type' => 'pas', 'start_date' => today(), 'end_date' => today()->addDays(5)]);
        $bank = QuestionBank::query()->create([
            'school_id' => $school->id,
            'subject_id' => $subject->id,
            'grade_level' => '5',
            'title' => 'Bank MTK 5A',
            'description' => 'Materi Pecahan',
            'instructions' => 'Dilarang menggunakan kalkulator.',
            'created_by' => $teacher->id,
        ]);
        $assignment = QuestionAssignment::query()->create(['exam_period_id' => $period->id, 'teacher_id' => $teacher->id, 'subject_id' => $subject->id, 'class_id' => $class->id, 'question_bank_id' => $bank->id]);
        $bp = QuestionBlueprint::query()->create(['assignment_id' => $assignment->id, 'question_type' => 'pg', 'target_count' => 1, 'weight_score' => 100, 'scoring_mode' => 'exact']);
        Question::query()->create([
            'question_bank_id' => $bank->id,
            'blueprint_id' => $bp->id,
            'question_type' => 'pg',
            'question_text' => '<p>1 + 1 = ...</p>',
            'options_json' => [['id' => 'A', 'text' => '2', 'image_url' => null], ['id' => 'B', 'text' => '3', 'image_url' => null]],
            'answer_key_json' => ['correct' => 'A'],
            'points' => 100,
            'is_active' => true,
        ]);

        $schedule = ExamSchedule::query()->create([
            'exam_period_id' => $period->id,
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'question_bank_id' => $bank->id,
            'proctor_id' => $teacher->id,
            'exam_date' => today()->toDateString(),
            'start_time' => '00:00:00',
            'end_time' => '23:59:00',
            'duration_minutes' => 60,
            'passing_grade' => 75,
            'token' => 'ABC234',
            'token_expires_at' => now()->addHours(4),
            'status' => 'active',
        ]);

        $this->get(route('student.exam.entry'))
            ->assertOk()
            ->assertDontSee('Satu NISN')
            ->assertSee('Nomor Absen');

        $this->postJson('/api/v1/exam/join', [
            'nisn' => '15',
            'token' => 'ABC234',
            'device_fingerprint' => 'dev-test-1',
        ])->assertOk()
            ->assertJsonPath('schedule.description', 'Materi Pecahan')
            ->assertJsonPath('schedule.instructions', 'Dilarang menggunakan kalkulator.');

        // Pastikan web exam-runner juga menampilkan deskripsi & instruksi paket soal
        $attempt = \App\Models\ExamAttempt::query()->where('student_id', $student->id)->firstOrFail();
        $this->withSession(['student_exam_sessions' => [$attempt->id => $attempt->active_session_token]])
            ->get(route('student.exam.runner', $attempt->id))
            ->assertOk()
            ->assertSee('Petunjuk Pengerjaan')
            ->assertSee('Materi Pecahan')
            ->assertSee('Dilarang menggunakan kalkulator.');
    }
}
