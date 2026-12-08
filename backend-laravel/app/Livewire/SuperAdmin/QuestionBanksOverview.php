<?php

namespace App\Livewire\SuperAdmin;

use App\Models\QuestionBank;
use App\Models\School;
use App\Models\Subject;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class QuestionBanksOverview extends Component
{
    use WithPagination;

    public string $schoolFilter = '';
    public string $subjectFilter = '';
    public string $search = '';

    public function updatingSchoolFilter(): void
    {
        $this->subjectFilter = '';
        $this->resetPage();
    }

    public function updatingSubjectFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $schools = School::query()->orderBy('name')->get();

        $subjects = Subject::withoutGlobalScopes()
            ->when($this->schoolFilter !== '', fn ($q) => $q->where('school_id', (int) $this->schoolFilter))
            ->orderBy('name')
            ->get();

        $banks = QuestionBank::withoutGlobalScopes()
            ->with(['school', 'subject', 'creator'])
            ->withCount('questions')
            ->when($this->schoolFilter !== '', fn ($q) => $q->where('school_id', (int) $this->schoolFilter))
            ->when($this->subjectFilter !== '', fn ($q) => $q->where('subject_id', (int) $this->subjectFilter))
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', $term)
                        ->orWhere('grade_level', 'like', $term);
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.super-admin.question-banks-overview', [
            'schools' => $schools,
            'subjects' => $subjects,
            'banks' => $banks,
        ])->layoutData([
            'title' => 'Kelola Soal Lintas Sekolah',
            'breadcrumb' => 'Kelola Soal (Lintas Sekolah)',
        ]);
    }
}
