<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class AcademicYearsIndex extends Component
{
    use WithPagination;

    public bool $showForm = false;
    public ?int $editingId = null;
    public string $search = '';

    public string $name = '';
    public string $semester = 'ganjil';
    public bool $is_active = false;

    public ?int $confirmingDeleteId = null;
    public string $confirmingDeleteName = '';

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
        $this->name = '';
        $this->semester = 'ganjil';
        $this->is_active = false;
        $this->showForm = false;
    }

    public function save(): void
    {
        $schoolId = auth()->user()->school_id;

        $this->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('academic_years', 'name')
                    ->where(fn ($q) => $q->where('school_id', $schoolId)
                        ->where('semester', $this->semester)
                        ->whereNull('deleted_at'))
                    ->ignore($this->editingId),
            ],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'is_active' => ['boolean'],
        ], [
            'name.required' => 'Nama tahun ajaran wajib diisi (contoh: 2026/2027).',
            'name.unique' => 'Kombinasi tahun ajaran dan semester sudah ada di sekolah ini.',
            'semester.required' => 'Semester wajib dipilih.',
        ]);

        DB::transaction(function (): void {
            if ($this->is_active) {
                AcademicYear::query()->update(['is_active' => false]);
            }

            if ($this->editingId) {
                $year = AcademicYear::query()->findOrFail($this->editingId);
                $year->update([
                    'name' => trim($this->name),
                    'semester' => $this->semester,
                    'is_active' => $this->is_active,
                ]);
                session()->flash('success', 'Tahun ajaran berhasil diperbarui.');
            } else {
                AcademicYear::query()->create([
                    'name' => trim($this->name),
                    'semester' => $this->semester,
                    'is_active' => $this->is_active,
                ]);
                session()->flash('success', 'Tahun ajaran baru berhasil ditambahkan.');
            }
        });

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $year = AcademicYear::query()->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $year->id;
        $this->name = $year->name;
        $this->semester = $year->semester;
        $this->is_active = (bool) $year->is_active;
        $this->showForm = true;
    }

    public function activate(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $year = AcademicYear::query()->findOrFail($id);
            AcademicYear::query()->where('id', '!=', $year->id)->update(['is_active' => false]);
            $year->update(['is_active' => true]);

            session()->flash('success', "Tahun Ajaran {$year->name} (" . ucfirst($year->semester) . ') berhasil diaktifkan.');
        });
    }

    public function confirmDelete(int $id): void
    {
        $year = AcademicYear::query()->findOrFail($id);
        $this->confirmingDeleteId = $year->id;
        $this->confirmingDeleteName = "{$year->name} (" . ucfirst($year->semester) . ')';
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

        $year = AcademicYear::query()->findOrFail($this->confirmingDeleteId);
        $year->delete();

        $this->cancelDelete();
        session()->flash('success', 'Tahun ajaran berhasil dihapus.');
    }

    public function render()
    {
        $academicYears = AcademicYear::query()
            ->withCount('classes')
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('semester', 'like', $term);
                });
            })
            ->orderByDesc('is_active')
            ->latest()
            ->paginate(10);

        return view('livewire.admin.academic-years-index', [
            'academicYears' => $academicYears,
        ])->layoutData([
            'title' => 'Tahun Ajaran',
            'breadcrumb' => 'Tahun Ajaran',
        ]);
    }
}
