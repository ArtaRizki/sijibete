<?php

namespace Tests\Feature;

use App\Livewire\Teacher\QuestionAssignmentsIndex;
use App\Models\AcademicYear;
use App\Models\ExamPeriod;
use App\Models\QuestionAssignment;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TeacherCreateQuestionPackageTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_question_package_with_custom_dropdowns(): void
    {
        $school = School::query()->create([
            'name' => 'SD Negeri 1 Test',
            'npsn' => '12345678',
            'address' => 'Jl. Pendidikan No. 1',
        ]);

        AcademicYear::query()->create([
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

        $this->actingAs($teacher);

        foreach (['PSAS', 'PSAT', 'STS Ganjil', 'STS Genap'] as $idx => $examType) {
            Livewire::test(QuestionAssignmentsIndex::class)
                ->set('exam_period_name', $examType)
                ->set('subject_name', 'Bahasa Indonesia')
                ->set('class_grade', (string) ($idx + 1))
                ->set('title', "Paket {$examType} Bahasa Indonesia Kelas " . ($idx + 1))
                ->set('description', "Deskripsi {$examType}")
                ->set('instructions', "Kerjakan dengan teliti untuk {$examType}")
                ->call('createAssignment')
                ->assertHasNoErrors();
        }

        $this->assertSame(4, QuestionAssignment::query()->where('teacher_id', $teacher->id)->count());
        $this->assertSame(4, QuestionBank::query()->where('created_by', $teacher->id)->count());

        $bank = QuestionBank::query()->where('title', 'Paket PSAS Bahasa Indonesia Kelas 1')->first();
        $this->assertNotNull($bank);
        $this->assertSame('Deskripsi PSAS', $bank->description);
        $this->assertSame('Kerjakan dengan teliti untuk PSAS', $bank->instructions);
        $this->assertSame('1', $bank->grade_level);
    }
}
