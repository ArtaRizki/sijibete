<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class ClassesIndex extends Component
{
    use WithPagination;

    public const GRADE_LEVELS = ['1', '2', '3', '4', '5', '6', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    public bool $showForm = false;
    public ?int $editingId = null;
    public string $search = '';

    public string $academic_year_id = '';
    public string $grade_level = '';
    public string $name = '';
    public string $homeroom_teacher_id = '';

    public ?int $confirmingDeleteId = null;
    public string $confirmingDeleteName = '';

    public function mount(): void
    {
        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        if ($activeYear) {
            $this->academic_year_id = (string) $activeYear->id;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleForm(): void
    {
        if ($this->showForm) {
            $this->resetForm();
        } else {
            $this->resetForm();
            $this->showForm = true;
        }
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $this->academic_year_id = $activeYear ? (string) $activeYear->id : '';
        $this->grade_level = '';
        $this->name = '';
        $this->homeroom_teacher_id = '';
        $this->showForm = false;
    }

    public function save(): void
    {
        $schoolId = auth()->user()->school_id;

        if ($this->academic_year_id === '') {
            $activeYear = AcademicYear::query()->orderByDesc('is_active')->first();
            if (! $activeYear) {
                $activeYear = AcademicYear::query()->create([
                    'school_id' => $schoolId,
                    'name' => now()->year . '/' . (now()->year + 1),
                    'semester' => now()->month >= 7 ? 'ganjil' : 'genap',
                    'is_active' => true,
                ]);
            }
            $this->academic_year_id = (string) $activeYear->id;
        }

        $this->validate([
            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at')),
            ],
            'grade_level' => ['required', Rule::in(self::GRADE_LEVELS)],
            'name' => ['nullable', 'string', 'max:50'],
            'homeroom_teacher_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->where('role', 'teacher')->whereNull('deleted_at')),
            ],
        ], [
            'academic_year_id.required' => 'Tahun ajaran wajib dipilih.',
            'grade_level.required' => 'Tingkat kelas wajib dipilih.',
            'grade_level.in' => 'Tingkat kelas tidak valid.',
            'homeroom_teacher_id.exists' => 'Wali kelas harus merupakan guru dari sekolah ini.',
        ]);

        $payload = [
            'academic_year_id' => (int) $this->academic_year_id,
            'grade_level' => $this->grade_level,
            'name' => trim($this->name) !== '' ? trim($this->name) : null,
            'homeroom_teacher_id' => $this->homeroom_teacher_id !== '' ? (int) $this->homeroom_teacher_id : null,
        ];

        if ($this->editingId) {
            $class = SchoolClass::query()->findOrFail($this->editingId);
            $class->update($payload);
            session()->flash('success', 'Data kelas berhasil diperbarui.');
        } else {
            SchoolClass::query()->create($payload);
            session()->flash('success', 'Data kelas berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $class = SchoolClass::query()->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $class->id;
        $this->academic_year_id = (string) $class->academic_year_id;
        $this->grade_level = $class->grade_level;
        $this->name = $class->name ?? '';
        $this->homeroom_teacher_id = $class->homeroom_teacher_id ? (string) $class->homeroom_teacher_id : '';
        $this->showForm = true;
    }

    public function confirmDelete(int $id): void
    {
        $class = SchoolClass::query()->findOrFail($id);
        $this->confirmingDeleteId = $class->id;
        $this->confirmingDeleteName = $class->full_name;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
        $this->confirmingDeleteName = '';
    }

    public function delete(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        $class = SchoolClass::query()->findOrFail($this->confirmingDeleteId);
        $class->delete();

        $this->cancelDelete();
        session()->flash('success', 'Data kelas berhasil dihapus (Soft Delete).');
    }

    public function render()
    {
        $schoolId = auth()->user()->school_id;

        $academicYears = AcademicYear::query()->orderByDesc('is_active')->latest()->get();
        $teachers = User::query()
            ->where('school_id', $schoolId)
            ->where('role', 'teacher')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $classes = SchoolClass::query()
            ->with(['academicYear', 'homeroomTeacher'])
            ->withCount('enrollments')
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('grade_level', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhereHas('homeroomTeacher', fn ($t) => $t->where('name', 'like', $term));
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.admin.classes-index', [
            'classes' => $classes,
            'academicYears' => $academicYears,
            'teachers' => $teachers,
            'gradeLevels' => self::GRADE_LEVELS,
        ])->layoutData([
            'title' => 'Data Kelas',
            'breadcrumb' => 'Data Kelas',
        ]);
    }
}
