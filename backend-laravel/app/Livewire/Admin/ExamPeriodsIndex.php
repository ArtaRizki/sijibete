<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\ExamPeriod;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class ExamPeriodsIndex extends Component
{
    use WithPagination;

    public bool $showForm = false;
    public ?int $editingId = null;
    public string $search = '';

    public string $academic_year_id = '';
    public string $name = '';
    public string $exam_type = 'pas';
    public string $start_date = '';
    public string $end_date = '';

    public ?int $confirmingDeleteId = null;
    public string $confirmingDeleteName = '';

    public function mount(): void
    {
        $this->initDefaults();
    }

    protected function initDefaults(): void
    {
        $activeAy = AcademicYear::query()->where('is_active', true)->first();
        $this->academic_year_id = $activeAy ? (string) $activeAy->id : '';
        $this->start_date = now()->toDateString();
        $this->end_date = now()->addDays(7)->toDateString();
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
        $this->name = '';
        $this->exam_type = 'pas';
        $this->initDefaults();
        $this->showForm = false;
    }

    public function save(): void
    {
        $schoolId = auth()->user()->school_id;

        $this->validate([
            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at')),
            ],
            'name' => ['required', 'string', 'max:200'],
            'exam_type' => ['required', Rule::in(['formatif', 'pts', 'pas', 'us'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'academic_year_id.required' => 'Tahun ajaran wajib dipilih.',
            'name.required' => 'Nama periode ujian wajib diisi.',
            'exam_type.required' => 'Jenis ujian wajib dipilih.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $payload = [
            'academic_year_id' => (int) $this->academic_year_id,
            'name' => trim($this->name),
            'exam_type' => $this->exam_type,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
        ];

        if ($this->editingId) {
            $period = ExamPeriod::query()->findOrFail($this->editingId);
            $period->update($payload);
            session()->flash('success', 'Periode ujian berhasil diperbarui.');
        } else {
            ExamPeriod::query()->create($payload);
            session()->flash('success', 'Periode ujian baru berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $period = ExamPeriod::query()->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $period->id;
        $this->academic_year_id = (string) $period->academic_year_id;
        $this->name = $period->name;
        $this->exam_type = $period->exam_type;
        $this->start_date = $period->start_date->toDateString();
        $this->end_date = $period->end_date->toDateString();
        $this->showForm = true;
    }

    public function confirmDelete(int $id): void
    {
        $period = ExamPeriod::query()->findOrFail($id);
        $this->confirmingDeleteId = $period->id;
        $this->confirmingDeleteName = $period->name;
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

        ExamPeriod::query()->findOrFail($this->confirmingDeleteId)->delete();
        $this->cancelDelete();
        session()->flash('success', 'Periode ujian berhasil dihapus (Soft Delete).');
    }

    public function render()
    {
        $academicYears = AcademicYear::query()->orderByDesc('is_active')->latest()->get();

        $periods = ExamPeriod::query()
            ->with('academicYear')
            ->withCount('examSchedules')
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('exam_type', 'like', $term);
                });
            })
            ->latest('start_date')
            ->paginate(10);

        return view('livewire.admin.exam-periods-index', [
            'academicYears' => $academicYears,
            'periods' => $periods,
        ])->layoutData([
            'title' => 'Jadwal Ujian (Periode)',
            'breadcrumb' => 'Jadwal Ujian',
        ]);
    }
}
