<?php

namespace Tests\Feature;

use App\Livewire\Admin\ClassesIndex;
use App\Livewire\Shared\ChangePasswordModal;
use App\Livewire\SuperAdmin\SchoolsIndex;
use App\Livewire\Teacher\HomeroomStudentsIndex;
use App\Livewire\Teacher\ProctorSchedulesIndex;
use App\Livewire\Teacher\QuestionAssignmentsIndex;
use App\Models\AcademicYear;
use App\Models\ExamPeriod;
use App\Models\ExamSchedule;
use App\Models\QuestionAssignment;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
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
}
