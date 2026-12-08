<?php

namespace Tests\Feature;

use App\Livewire\Admin\AcademicYearsIndex;
use App\Livewire\Admin\ClassesIndex;
use App\Livewire\Admin\SubjectsIndex;
use App\Livewire\Admin\TeachersIndex;
use App\Livewire\SuperAdmin\SchoolsIndex;
use App\Livewire\Teacher\HomeroomStudentsIndex;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MasterDataAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirects_each_web_role_correctly_and_enforces_403_boundaries(): void
    {
        $this->seed();

        // 1. Negative login: wrong password
        $this->post('/login', [
            'email' => 'admin@cbt.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        // 2. Super Admin login & access
        $this->post('/login', [
            'email' => 'admin@cbt.local',
            'password' => 'password',
        ])->assertRedirect(route('super-admin.dashboard'));

        $this->get(route('super-admin.dashboard'))->assertOk();
        $this->get(route('super-admin.schools'))->assertOk();
        $this->get(route('super-admin.questions'))->assertOk();
        $this->get(route('super-admin.reports'))->assertOk();
        $this->get(route('admin.dashboard'))->assertForbidden();

        $this->post('/logout')->assertRedirect(route('login'));

        // 3. School Admin login & 403 boundary
        $this->post('/login', [
            'email' => 'adminsekolah@cbt.local',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('super-admin.schools'))->assertForbidden();
        $this->get(route('guru.dashboard'))->assertForbidden();

        $this->post('/logout')->assertRedirect(route('login'));

        // 4. Teacher (Wali Kelas) login & 403 boundary
        $this->post('/login', [
            'email' => 'guru@cbt.local',
            'password' => 'password',
        ])->assertRedirect(route('guru.dashboard'));

        $this->get(route('guru.dashboard'))->assertOk();
        $this->get(route('guru.walikelas.students'))->assertOk();
        $this->get(route('admin.teachers'))->assertForbidden();
    }

    public function test_school_admin_cannot_view_or_delete_other_schools_teachers_and_classes(): void
    {
        $schoolA = School::query()->create(['npsn' => '11110001', 'name' => 'Sekolah Alpha']);
        $schoolB = School::query()->create(['npsn' => '22220002', 'name' => 'Sekolah Beta']);

        $adminA = User::query()->create([
            'school_id' => $schoolA->id,
            'name' => 'Admin Alpha',
            'email' => 'admin.alpha@cbt.local',
            'password' => Hash::make('password'),
            'role' => 'school_admin',
        ]);

        $teacherB = User::query()->create([
            'school_id' => $schoolB->id,
            'name' => 'Guru Beta Rahasia',
            'email' => 'guru.beta@cbt.local',
            'password' => Hash::make('password'),
            'role' => 'teacher',
        ]);

        $ayB = AcademicYear::withoutGlobalScopes()->create([
            'school_id' => $schoolB->id,
            'name' => '2025/2026',
            'semester' => 'genap',
            'is_active' => true,
        ]);

        $classB = SchoolClass::withoutGlobalScopes()->create([
            'school_id' => $schoolB->id,
            'academic_year_id' => $ayB->id,
            'grade_level' => 'IX',
            'name' => 'Beta Khusus',
            'homeroom_teacher_id' => $teacherB->id,
        ]);

        $this->actingAs($adminA);

        // Tidak terlihat di halaman Data Guru & Data Kelas Admin A
        Livewire::test(TeachersIndex::class)
            ->assertDontSee('Guru Beta Rahasia');

        Livewire::test(ClassesIndex::class)
            ->assertDontSee('Beta Khusus');

        // Mencoba hapus Guru B oleh Admin A harus ditolak (404 Not Found)
        Livewire::test(TeachersIndex::class)
            ->call('confirmDelete', $teacherB->id)
            ->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $teacherB->id, 'deleted_at' => null]);

        // Mencoba hapus Kelas B oleh Admin A harus ditolak (404 Not Found)
        Livewire::test(ClassesIndex::class)
            ->call('confirmDelete', $classB->id)
            ->assertNotFound();
        $this->assertDatabaseHas('classes', ['id' => $classB->id, 'deleted_at' => null]);
    }

    public function test_super_admin_school_crud_and_admin_master_data_crud_positive_and_negative(): void
    {
        $this->seed();
        $superAdmin = User::query()->where('email', 'admin@cbt.local')->firstOrFail();

        // Super Admin: Negative duplicate NPSN + short password, then Positive create & soft delete
        $this->actingAs($superAdmin);

        Livewire::test(SchoolsIndex::class)
            ->call('toggleForm')
            ->set('npsn', '235432423') // duplicate seeded NPSN
            ->set('name', 'Sekolah Duplikat')
            ->set('admin_name', 'Admin Dup')
            ->set('admin_email', 'dup@cbt.local')
            ->set('admin_password', '123') // < 6 chars
            ->call('save')
            ->assertHasErrors(['npsn', 'admin_password']);

        Livewire::test(SchoolsIndex::class)
            ->call('toggleForm')
            ->set('npsn', '99887766')
            ->set('name', 'SMAN 9 Uji Coba')
            ->set('address', 'Jl. Merdeka 9')
            ->set('admin_name', 'Admin SMAN 9')
            ->set('admin_email', 'admin.sman9@cbt.local')
            ->set('admin_password', 'rahasia123')
            ->call('save')
            ->assertHasNoErrors();

        $createdSchool = School::query()->where('npsn', '99887766')->firstOrFail();
        $this->assertDatabaseHas('users', ['email' => 'admin.sman9@cbt.local', 'school_id' => $createdSchool->id, 'role' => 'school_admin']);

        // Admin Sekolah Demo: Tahun Ajaran activate, Mapel negative KKM, Guru reset password, Soft Delete
        $schoolAdmin = User::query()->where('email', 'adminsekolah@cbt.local')->firstOrFail();
        $this->actingAs($schoolAdmin);

        // Tahun ajaran baru & aktivasi otomatis menonaktifkan yang lama
        Livewire::test(AcademicYearsIndex::class)
            ->call('toggleForm')
            ->set('name', '2026/2027')
            ->set('semester', 'ganjil')
            ->set('is_active', false)
            ->call('save')
            ->assertHasNoErrors();

        $newAy = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        Livewire::test(AcademicYearsIndex::class)->call('activate', $newAy->id);
        $this->assertTrue($newAy->fresh()->is_active);
        $this->assertSame(1, AcademicYear::query()->where('is_active', true)->count());

        // Mata Pelajaran: Negative KKM > 100
        Livewire::test(SubjectsIndex::class)
            ->call('toggleForm')
            ->set('code', 'BIN')
            ->set('name', 'Bahasa Indonesia')
            ->set('default_passing_grade', '150')
            ->call('save')
            ->assertHasErrors(['default_passing_grade']);

        // Mata Pelajaran: Positive create & soft delete
        Livewire::test(SubjectsIndex::class)
            ->call('toggleForm')
            ->set('code', 'BIN')
            ->set('name', 'Bahasa Indonesia')
            ->set('default_passing_grade', '78')
            ->call('save')
            ->assertHasNoErrors();

        $subject = Subject::query()->where('code', 'BIN')->firstOrFail();
        Livewire::test(SubjectsIndex::class)
            ->call('confirmDelete', $subject->id)
            ->call('delete');
        $this->assertSoftDeleted('subjects', ['id' => $subject->id]);

        // Guru: Reset Password manual
        $teacher = User::query()->where('email', 'guru@cbt.local')->firstOrFail();
        Livewire::test(TeachersIndex::class)
            ->call('openResetPassword', $teacher->id)
            ->set('newPassword', 'baruku123')
            ->set('newPasswordConfirmation', 'baruku123')
            ->call('submitResetPassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('baruku123', $teacher->fresh()->password));
    }

    public function test_homeroom_excel_import_saves_valid_students_and_rejects_duplicate_nisn(): void
    {
        $this->seed();
        $teacher = User::query()->where('email', 'guru@cbt.local')->firstOrFail();

        $this->actingAs($teacher);

        // CSV compatible with Maatwebsite Excel containing 3 valid students + 1 duplicate NISN (12121212 Angga)
        $csvContent = implode("\n", [
            'nisn,nama,jenis_kelamin',
            '77000001,Alya Kusuma,P',
            '77000002,Bagas Pratama,L',
            '12121212,Duplikat Angga,L',
            '77000003,Citra Lestari,P',
        ]);

        $file = UploadedFile::fake()->createWithContent('murid-import.csv', $csvContent);

        Livewire::test(HomeroomStudentsIndex::class)
            ->set('importFile', $file)
            ->call('importExcel')
            ->assertHasNoErrors()
            ->assertSet('importErrors', [
                'Baris 4: Nomor Absen 12121212 sudah terdaftar di sekolah ini.',
            ]);

        // 3 valid students created in students & student_class_enrollments
        foreach (['77000001', '77000002', '77000003'] as $nisn) {
            $student = Student::withoutGlobalScopes()->where('nisn', $nisn)->first();
            $this->assertNotNull($student, "Student {$nisn} should be imported.");
            $this->assertDatabaseHas('student_class_enrollments', [
                'student_id' => $student->id,
            ]);
        }

        // Duplicate NISN did NOT create a second record
        $this->assertSame(1, Student::withoutGlobalScopes()->where('nisn', '12121212')->count());
        $this->assertSame(8, StudentClassEnrollment::query()->count()); // 5 seeded + 3 imported
    }
}
