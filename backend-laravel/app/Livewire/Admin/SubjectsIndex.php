<?php

namespace App\Livewire\Admin;

use App\Models\Subject;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class SubjectsIndex extends Component
{
    use WithPagination;

    public bool $showForm = false;
    public ?int $editingId = null;
    public string $search = '';

    public string $code = '';
    public string $name = '';
    public string $default_passing_grade = '75';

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
        $this->code = '';
        $this->name = '';
        $this->default_passing_grade = '75';
        $this->showForm = false;
    }

    public function save(): void
    {
        $schoolId = auth()->user()->school_id;

        $this->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('subjects', 'code')
                    ->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))
                    ->ignore($this->editingId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'default_passing_grade' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'code.required' => 'Kode mata pelajaran wajib diisi.',
            'code.unique' => 'Kode mata pelajaran sudah digunakan di sekolah ini.',
            'name.required' => 'Nama mata pelajaran wajib diisi.',
            'default_passing_grade.required' => 'KKM default wajib diisi.',
            'default_passing_grade.numeric' => 'KKM default harus berupa angka.',
            'default_passing_grade.min' => 'KKM default minimal 0.',
            'default_passing_grade.max' => 'KKM default maksimal 100.',
        ]);

        if ($this->editingId) {
            $subject = Subject::query()->findOrFail($this->editingId);
            $subject->update([
                'code' => strtoupper(trim($this->code)),
                'name' => trim($this->name),
                'default_passing_grade' => (float) $this->default_passing_grade,
            ]);
            session()->flash('success', 'Mata pelajaran berhasil diperbarui.');
        } else {
            Subject::query()->create([
                'code' => strtoupper(trim($this->code)),
                'name' => trim($this->name),
                'default_passing_grade' => (float) $this->default_passing_grade,
            ]);
            session()->flash('success', 'Mata pelajaran berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $subject = Subject::query()->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $subject->id;
        $this->code = $subject->code;
        $this->name = $subject->name;
        $this->default_passing_grade = rtrim(rtrim((string) $subject->default_passing_grade, '0'), '.');
        $this->showForm = true;
    }

    public function confirmDelete(int $id): void
    {
        $subject = Subject::query()->findOrFail($id);
        $this->confirmingDeleteId = $subject->id;
        $this->confirmingDeleteName = "{$subject->code} - {$subject->name}";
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

        $subject = Subject::query()->findOrFail($this->confirmingDeleteId);
        $subject->delete();

        $this->cancelDelete();
        session()->flash('success', 'Mata pelajaran berhasil dihapus.');
    }

    public function render()
    {
        $subjects = Subject::query()
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term);
                });
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.admin.subjects-index', [
            'subjects' => $subjects,
        ])->layoutData([
            'title' => 'Mata Pelajaran',
            'breadcrumb' => 'Mata Pelajaran',
        ]);
    }
}
