<?php

namespace App\Livewire\Teacher;

use App\Exports\StudentsTemplateExport;
use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentClassEnrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.panel')]
class HomeroomStudentsIndex extends Component
{
    use WithFileUploads, WithPagination;

    public ?int $selectedClassId = null;
    public bool $showForm = false;
    public bool $showClassForm = false;
    public bool $showImportForm = false;
    public ?int $editingId = null;
    public string $search = '';

    public string $new_grade_level = '';
    public string $new_class_name = '';

    public string $nisn = '';
    public string $name = '';
    public string $gender = 'L';

    public $importFile = null;

    /** @var array<int, string> */
    public array $importErrors = [];

    public ?int $confirmingDeleteId = null;
    public string $confirmingDeleteName = '';

    public function mount(): void
    {
        $classes = $this->getHomeroomClasses();

        if ($classes->isNotEmpty()) {
            $ownClass = $classes->firstWhere('homeroom_teacher_id', auth()->id());
            $this->selectedClassId = ($ownClass ?? $classes->first())->id;
        }
    }

    protected function getHomeroomClasses()
    {
        return SchoolClass::query()
            ->with('academicYear')
            ->withCount('enrollments')
            ->where('school_id', auth()->user()->school_id)
            ->whereHas('academicYear', fn ($q) => $q->where('is_active', true))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();
    }

    protected function getCurrentClass(): ?SchoolClass
    {
        if (! $this->selectedClassId) {
            return null;
        }

        return SchoolClass::query()
            ->with('academicYear')
            ->where('id', $this->selectedClassId)
            ->where('school_id', auth()->user()->school_id)
            ->whereHas('academicYear', fn ($q) => $q->where('is_active', true))
            ->first();
    }

    public function toggleClassForm(): void
    {
        $this->resetValidation();
        $this->new_grade_level = '';
        $this->new_class_name = '';
        $this->showForm = false;
        $this->showImportForm = false;
        $this->showClassForm = ! $this->showClassForm;
    }

    public function createClass(): void
    {
        $user = auth()->user();

        $validated = $this->validate([
            'new_grade_level' => ['required', 'string', 'max:20'],
            'new_class_name' => ['nullable', 'string', 'max:30'],
        ], [
            'new_grade_level.required' => 'Tingkat kelas wajib diisi (contoh: 1, 2, 4, VII).',
        ]);

        $academicYear = AcademicYear::query()
            ->where('school_id', $user->school_id)
            ->orderByDesc('is_active')
            ->first();

        if (! $academicYear) {
            $academicYear = AcademicYear::query()->create([
                'school_id' => $user->school_id,
                'name' => now()->year . '/' . (now()->year + 1),
                'semester' => now()->month >= 7 ? 'ganjil' : 'genap',
                'is_active' => true,
            ]);
        }

        $grade = trim($validated['new_grade_level']);
        $rombel = trim((string) ($validated['new_class_name'] ?? '')) ?: null;

        $schoolClass = SchoolClass::query()->firstOrCreate(
            [
                'school_id' => $user->school_id,
                'academic_year_id' => $academicYear->id,
                'grade_level' => $grade,
                'name' => $rombel,
            ],
            [
                'homeroom_teacher_id' => $user->isTeacher() ? $user->id : null,
            ]
        );

        $this->selectedClassId = $schoolClass->id;
        $this->showClassForm = false;
        $this->reset(['new_grade_level', 'new_class_name']);
        $this->resetPage();
        session()->flash('success', "Kelas {$schoolClass->full_name} siap digunakan. Silakan tambahkan murid.");
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedClassId(): void
    {
        $this->resetPage();
        $this->resetForm();
    }

    public function toggleForm(): void
    {
        if ($this->showForm) {
            $this->resetForm();
        } else {
            $this->resetForm();
            $this->showImportForm = false;
            $this->showForm = true;
        }
    }

    public function toggleImportForm(): void
    {
        $this->resetValidation();
        $this->importErrors = [];
        $this->importFile = null;
        $this->showForm = false;
        $this->showImportForm = ! $this->showImportForm;
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->nisn = '';
        $this->name = '';
        $this->gender = 'L';
        $this->showForm = false;
    }

    public function save(): void
    {
        $schoolId = auth()->user()->school_id;
        $currentClass = $this->getCurrentClass();
        if (! $currentClass) {
            $this->addError('nisn', 'Buat atau pilih kelas terlebih dahulu sebelum menambahkan murid.');

            return;
        }

        $cleanNisn = trim($this->nisn);

        $this->validate([
            'nisn' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
        ], [
            'nisn.required' => 'Nomor Absen murid wajib diisi.',
            'name.required' => 'Nama murid wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
        ]);

        // Unik per kelas (bukan per sekolah), agar setiap kelas dapat memakai Nomor Absen 1, 2, dst.
        $duplicateInClass = Student::query()
            ->where('school_id', $schoolId)
            ->where('nisn', $cleanNisn)
            ->whereHas('enrollments', fn ($q) => $q->where('class_id', $currentClass->id))
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->exists();

        if ($duplicateInClass) {
            $this->addError('nisn', "Nomor Absen {$cleanNisn} sudah terdaftar di kelas {$currentClass->full_name}.");

            return;
        }

        DB::transaction(function () use ($currentClass, $cleanNisn): void {
            if ($this->editingId) {
                $student = Student::query()
                    ->whereHas('enrollments', fn ($q) => $q->where('class_id', $currentClass->id))
                    ->findOrFail($this->editingId);

                $student->update([
                    'nisn' => $cleanNisn,
                    'name' => trim($this->name),
                    'gender' => $this->gender,
                ]);
                session()->flash('success', 'Data murid berhasil diperbarui.');
            } else {
                $trashedStudent = Student::withoutGlobalScopes()
                    ->onlyTrashed()
                    ->where('school_id', auth()->user()->school_id)
                    ->where('nisn', $cleanNisn)
                    ->whereHas('enrollments', fn ($q) => $q->withTrashed()->where('class_id', $currentClass->id))
                    ->first();

                if ($trashedStudent) {
                    $trashedStudent->restore();
                    $trashedStudent->update([
                        'name' => trim($this->name),
                        'gender' => $this->gender,
                        'is_active' => true,
                    ]);
                    $student = $trashedStudent;
                } else {
                    $student = Student::query()->create([
                        'nisn' => $cleanNisn,
                        'name' => trim($this->name),
                        'gender' => $this->gender,
                        'is_active' => true,
                    ]);
                }

                $trashedEnrollment = StudentClassEnrollment::onlyTrashed()
                    ->where('student_id', $student->id)
                    ->where('academic_year_id', $currentClass->academic_year_id)
                    ->first();

                if ($trashedEnrollment) {
                    $trashedEnrollment->restore();
                    $trashedEnrollment->update(['class_id' => $currentClass->id]);
                } else {
                    StudentClassEnrollment::query()->updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'academic_year_id' => $currentClass->academic_year_id,
                        ],
                        [
                            'class_id' => $currentClass->id,
                        ]
                    );
                }
                session()->flash('success', "Murid {$student->name} berhasil ditambahkan ke kelas {$currentClass->full_name}.");
            }
        });

        $this->resetForm();
    }

    public function edit(int $studentId): void
    {
        $currentClass = $this->getCurrentClass();
        $student = Student::query()
            ->whereHas('enrollments', fn ($q) => $q->where('class_id', $currentClass->id))
            ->findOrFail($studentId);

        $this->resetValidation();
        $this->showImportForm = false;
        $this->editingId = $student->id;
        $this->nisn = $student->nisn;
        $this->name = $student->name;
        $this->gender = $student->gender ?? 'L';
        $this->showForm = true;
    }

    public function confirmDelete(int $studentId): void
    {
        $currentClass = $this->getCurrentClass();
        $student = Student::query()
            ->whereHas('enrollments', fn ($q) => $q->where('class_id', $currentClass->id))
            ->findOrFail($studentId);

        $this->confirmingDeleteId = $student->id;
        $this->confirmingDeleteName = "{$student->name} ({$student->nisn})";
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

        $currentClass = $this->getCurrentClass();

        DB::transaction(function () use ($currentClass): void {
            $student = Student::query()
                ->whereHas('enrollments', fn ($q) => $q->where('class_id', $currentClass->id))
                ->findOrFail($this->confirmingDeleteId);

            $student->enrollments()->where('class_id', $currentClass->id)->delete();
            $student->delete();
        });

        $this->cancelDelete();
        session()->flash('success', 'Data murid berhasil dihapus (Soft Delete).');
    }

    public function downloadTemplate()
    {
        return Excel::download(new StudentsTemplateExport(), 'template-import-murid.xlsx');
    }

    public function importExcel(): void
    {
        $this->importErrors = [];

        $this->validate([
            'importFile' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:5120'],
        ], [
            'importFile.required' => 'Pilih file Excel (.xlsx / .csv) terlebih dahulu.',
            'importFile.extensions' => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'importFile.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $currentClass = $this->getCurrentClass();
        if (! $currentClass) {
            $this->addError('importFile', 'Buat atau pilih kelas terlebih dahulu sebelum mengimpor murid.');

            return;
        }
        $importer = new StudentsImport(
            schoolId: (int) auth()->user()->school_id,
            classId: (int) $currentClass->id,
            academicYearId: (int) $currentClass->academic_year_id,
        );

        $ext = strtolower($this->importFile->getClientOriginalExtension());
        $readerType = match ($ext) {
            'csv' => \Maatwebsite\Excel\Excel::CSV,
            'xls' => \Maatwebsite\Excel\Excel::XLS,
            default => \Maatwebsite\Excel\Excel::XLSX,
        };

        Excel::import($importer, $this->importFile->getRealPath(), null, $readerType);

        $this->importErrors = $importer->rowErrors;
        $this->importFile = null;

        if ($importer->importedCount > 0 && empty($this->importErrors)) {
            session()->flash('success', "Berhasil mengimpor {$importer->importedCount} murid ke kelas {$currentClass->full_name}.");
            $this->showImportForm = false;
        } elseif ($importer->importedCount > 0) {
            session()->flash('success', "Berhasil mengimpor {$importer->importedCount} murid valid. Beberapa baris dilewati karena error validasi di bawah.");
        } else {
            session()->flash('warning', 'Tidak ada baris murid baru yang berhasil diimpor. Periksa daftar error di bawah.');
        }
    }

    public function render()
    {
        $homeroomClasses = $this->getHomeroomClasses();
        $currentClass = $this->getCurrentClass();

        if (! $currentClass && $homeroomClasses->isNotEmpty()) {
            $currentClass = $homeroomClasses->first();
            $this->selectedClassId = $currentClass->id;
        }

        $students = $currentClass
            ? Student::query()
                ->whereHas('enrollments', fn ($q) => $q->where('class_id', $currentClass->id))
                ->when($this->search !== '', function ($q): void {
                    $term = '%' . trim($this->search) . '%';
                    $q->where(function ($sub) use ($term): void {
                        $sub->where('nisn', 'like', $term)
                            ->orWhere('name', 'like', $term);
                    });
                })
                ->orderBy('name')
                ->paginate(10)
            : Student::query()->whereRaw('1 = 0')->paginate(10);

        $isAdmin = auth()->user()?->isSchoolAdmin() ?? false;

        return view('livewire.teacher.homeroom-students-index', [
            'homeroomClasses' => $homeroomClasses,
            'currentClass' => $currentClass,
            'students' => $students,
        ])->layoutData([
            'title' => $isAdmin ? 'Data Murid (Admin Sekolah)' : 'Data Murid (Wali Kelas)',
            'breadcrumb' => $isAdmin ? 'Data Murid' : 'Wali Kelas / Data Murid',
        ]);
    }
}
