<?php

namespace App\Livewire\Admin;

use App\Models\ExamPeriod;
use App\Models\QuestionAssignment;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\QuestionAssignmentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class QuestionOfficersIndex extends Component
{
    use WithPagination;

    public bool $showForm = false;
    public string $search = '';

    public string $exam_period_id = '';
    public string $teacher_id = '';
    public string $subject_id = '';
    public string $class_id = '';
    public string $bank_mode = 'new'; // 'new' or 'existing'
    public string $question_bank_id = '';
    public string $new_bank_title = '';

    public ?int $confirmingDeleteId = null;

    public function mount(): void
    {
        $activePeriod = ExamPeriod::query()
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->first() ?? ExamPeriod::query()->latest('start_date')->first();

        if ($activePeriod) {
            $this->exam_period_id = (string) $activePeriod->id;
        }
    }

    public function toggleForm(): void
    {
        $this->resetValidation();
        $this->showForm = ! $this->showForm;
    }

    public function save(): void
    {
        $schoolId = auth()->user()->school_id;

        $rules = [
            'exam_period_id' => ['required', Rule::exists('exam_periods', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'teacher_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->where('role', 'teacher')->whereNull('deleted_at'))],
            'subject_id' => ['required', Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'class_id' => ['required', Rule::exists('classes', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'bank_mode' => ['required', Rule::in(['new', 'existing'])],
        ];

        if ($this->bank_mode === 'existing') {
            $rules['question_bank_id'] = ['required', Rule::exists('question_banks', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))];
        } else {
            $rules['new_bank_title'] = ['nullable', 'string', 'max:200'];
        }

        $this->validate($rules, [
            'exam_period_id.required' => 'Periode ujian wajib dipilih.',
            'teacher_id.required' => 'Guru petugas soal wajib dipilih.',
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'class_id.required' => 'Kelas wajib dipilih.',
            'question_bank_id.required' => 'Pilih bank soal induk yang sudah ada.',
        ]);

        DB::transaction(function () use ($schoolId): void {
            $subject = Subject::query()->findOrFail((int) $this->subject_id);
            $schoolClass = SchoolClass::query()->findOrFail((int) $this->class_id);
            $period = ExamPeriod::query()->findOrFail((int) $this->exam_period_id);
            $teacher = User::query()
                ->where('school_id', $schoolId)
                ->where('role', 'teacher')
                ->findOrFail((int) $this->teacher_id);

            if ($this->bank_mode === 'existing') {
                $bankId = (int) $this->question_bank_id;
            } else {
                $title = trim($this->new_bank_title) !== ''
                    ? trim($this->new_bank_title)
                    : "Bank Soal {$subject->name} Kelas {$schoolClass->grade_level} ({$period->name})";

                $bank = QuestionBank::query()->create([
                    'school_id' => $schoolId,
                    'subject_id' => $subject->id,
                    'grade_level' => $schoolClass->grade_level,
                    'title' => $title,
                    'created_by' => $teacher->id,
                ]);
                $bankId = $bank->id;
            }

            $assignment = QuestionAssignment::query()->create([
                'exam_period_id' => $period->id,
                'teacher_id' => $teacher->id,
                'subject_id' => $subject->id,
                'class_id' => $schoolClass->id,
                'question_bank_id' => $bankId,
            ]);

            $teacher->notify(new QuestionAssignmentNotification($assignment));
        });

        session()->flash('success', 'Petugas soal berhasil ditugaskan dan notifikasi telah dikirim ke guru.');
        $this->reset(['teacher_id', 'subject_id', 'class_id', 'question_bank_id', 'new_bank_title']);
        $this->bank_mode = 'new';
        $this->showForm = false;
    }

    public function confirmDelete(int $id): void
    {
        $schoolId = auth()->user()->school_id;
        QuestionAssignment::query()
            ->whereHas('examPeriod', fn ($q) => $q->where('school_id', $schoolId))
            ->findOrFail($id);

        $this->confirmingDeleteId = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
    }

    public function delete(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        $schoolId = auth()->user()->school_id;
        QuestionAssignment::query()
            ->whereHas('examPeriod', fn ($q) => $q->where('school_id', $schoolId))
            ->findOrFail($this->confirmingDeleteId)
            ->delete();

        $this->cancelDelete();
        session()->flash('success', 'Penugasan petugas soal berhasil dihapus.');
    }

    public function render()
    {
        $schoolId = auth()->user()->school_id;

        $periods = ExamPeriod::query()->latest('start_date')->get();
        $teachers = User::query()->where('school_id', $schoolId)->where('role', 'teacher')->where('is_active', true)->orderBy('name')->get();
        $subjects = Subject::query()->orderBy('name')->get();
        $classes = SchoolClass::query()->orderBy('grade_level')->orderBy('name')->get();
        $existingBanks = QuestionBank::query()
            ->with('subject')
            ->when($this->subject_id !== '', fn ($q) => $q->where('subject_id', (int) $this->subject_id))
            ->latest()
            ->get();

        $assignments = QuestionAssignment::query()
            ->with(['examPeriod', 'teacher', 'subject', 'schoolClass', 'questionBank'])
            ->withCount('blueprints')
            ->whereHas('examPeriod', fn ($q) => $q->where('school_id', $schoolId))
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->whereHas('teacher', fn ($t) => $t->where('name', 'like', $term))
                        ->orWhereHas('subject', fn ($s) => $s->where('name', 'like', $term))
                        ->orWhereHas('questionBank', fn ($b) => $b->where('title', 'like', $term));
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.admin.question-officers-index', [
            'periods' => $periods,
            'teachers' => $teachers,
            'subjects' => $subjects,
            'classes' => $classes,
            'existingBanks' => $existingBanks,
            'assignments' => $assignments,
        ])->layoutData([
            'title' => 'Petugas Soal',
            'breadcrumb' => 'Petugas Soal',
        ]);
    }
}
