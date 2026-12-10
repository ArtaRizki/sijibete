<?php

namespace App\Livewire\Admin;

use App\Models\ExamPeriod;
use App\Models\ExamSchedule;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Services\ExamTokenService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class ExamPeriodDetail extends Component
{
    use WithPagination;

    public ExamPeriod $period;
    public bool $showForm = false;
    public ?int $editingId = null;
    public string $search = '';

    public string $subject_id = '';
    public string $class_id = '';
    public string $question_bank_id = '';
    public string $proctor_id = '';
    public string $exam_date = '';
    public string $start_time = '07:30';
    public string $end_time = '17:00';
    public string $duration_minutes = '60';
    public string $passing_grade = '75';
    public string $max_violations = '3';
    public bool $randomize_questions = true;
    public bool $randomize_options = true;
    public string $status = 'active';

    public ?int $confirmingDeleteId = null;
    public string $confirmingDeleteName = '';

    public function mount(ExamPeriod $period): void
    {
        // BelongsToSchool global scope otomatis menolak periode milik sekolah lain
        $this->period = ExamPeriod::query()->with('academicYear')->findOrFail($period->id);
        $this->exam_date = now()->toDateString();
    }

    public function updatedSubjectId($value): void
    {
        if ($value) {
            $subject = Subject::query()->find((int) $value);
            if ($subject && ! $this->editingId) {
                $this->passing_grade = rtrim(rtrim((string) $subject->default_passing_grade, '0'), '.');
            }
        }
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
        $this->subject_id = '';
        $this->class_id = '';
        $this->question_bank_id = '';
        $this->proctor_id = '';
        $this->exam_date = now()->toDateString();
        $this->start_time = '07:30';
        $this->end_time = '17:00';
        $this->duration_minutes = '60';
        $this->passing_grade = '75';
        $this->max_violations = '3';
        $this->randomize_questions = true;
        $this->randomize_options = true;
        $this->status = 'active';
        $this->showForm = false;
    }

    public function save(): void
    {
        $schoolId = auth()->user()->school_id;

        $this->validate([
            'subject_id' => ['required', Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'class_id' => ['required', Rule::exists('classes', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'question_bank_id' => ['required', Rule::exists('question_banks', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'proctor_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->where('role', 'teacher')->whereNull('deleted_at'))],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'passing_grade' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_violations' => ['required', 'integer', 'min:1', 'max:10'],
            'randomize_questions' => ['boolean'],
            'randomize_options' => ['boolean'],
            'status' => ['required', Rule::in(['draft', 'active', 'finished'])],
        ], [
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'class_id.required' => 'Kelas wajib dipilih.',
            'question_bank_id.required' => 'Bank soal wajib dipilih.',
            'proctor_id.required' => 'Guru pengawas wajib dipilih.',
            'start_time.date_format' => 'Format jam mulai harus 24 jam (contoh: 07:30).',
            'end_time.date_format' => 'Format jam selesai harus 24 jam (contoh: 17:00).',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'duration_minutes.min' => 'Durasi ujian minimal 1 menit.',
        ]);

        $payload = [
            'exam_period_id' => $this->period->id,
            'subject_id' => (int) $this->subject_id,
            'class_id' => (int) $this->class_id,
            'question_bank_id' => (int) $this->question_bank_id,
            'proctor_id' => (int) $this->proctor_id,
            'exam_date' => $this->exam_date,
            'start_time' => $this->start_time . ':00',
            'end_time' => $this->end_time . ':00',
            'duration_minutes' => (int) $this->duration_minutes,
            'passing_grade' => (float) $this->passing_grade,
            'max_violations' => (int) $this->max_violations,
            'randomize_questions' => $this->randomize_questions,
            'randomize_options' => $this->randomize_options,
            'status' => $this->status,
        ];

        if ($this->editingId) {
            $schedule = ExamSchedule::query()
                ->where('exam_period_id', $this->period->id)
                ->findOrFail($this->editingId);
            $schedule->update($payload);
            session()->flash('success', 'Jadwal ujian berhasil diperbarui.');
        } else {
            ExamSchedule::query()->create($payload);
            session()->flash('success', 'Jadwal ujian baru berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $schedule = ExamSchedule::query()
            ->where('exam_period_id', $this->period->id)
            ->findOrFail($id);

        $this->resetValidation();
        $this->editingId = $schedule->id;
        $this->subject_id = (string) $schedule->subject_id;
        $this->class_id = (string) $schedule->class_id;
        $this->question_bank_id = (string) $schedule->question_bank_id;
        $this->proctor_id = (string) $schedule->proctor_id;
        $this->exam_date = $schedule->exam_date->toDateString();
        $this->start_time = substr((string) $schedule->start_time, 0, 5);
        $this->end_time = substr((string) $schedule->end_time, 0, 5);
        $this->duration_minutes = (string) $schedule->duration_minutes;
        $this->passing_grade = rtrim(rtrim((string) $schedule->passing_grade, '0'), '.');
        $this->max_violations = (string) $schedule->max_violations;
        $this->randomize_questions = (bool) $schedule->randomize_questions;
        $this->randomize_options = (bool) $schedule->randomize_options;
        $this->status = $schedule->status;
        $this->showForm = true;
    }

    public function generateToken(int $id, ExamTokenService $tokenService): void
    {
        $schedule = ExamSchedule::query()
            ->where('exam_period_id', $this->period->id)
            ->findOrFail($id);

        $token = $tokenService->issueToken($schedule, auth()->user());
        session()->flash('success', "Token ujian berhasil diperbarui: {$token}");
    }

    public function confirmDelete(int $id): void
    {
        $schedule = ExamSchedule::query()
            ->with(['subject', 'schoolClass'])
            ->where('exam_period_id', $this->period->id)
            ->findOrFail($id);
        $this->confirmingDeleteId = $schedule->id;
        $this->confirmingDeleteName = "{$schedule->subject?->name} - {$schedule->schoolClass?->full_name}";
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

        ExamSchedule::query()
            ->where('exam_period_id', $this->period->id)
            ->findOrFail($this->confirmingDeleteId)
            ->delete();

        $this->cancelDelete();
        session()->flash('success', 'Jadwal ujian berhasil dihapus.');
    }

    public function render()
    {
        $schoolId = auth()->user()->school_id;

        $subjects = Subject::query()->orderBy('name')->get();
        $classes = SchoolClass::query()
            ->where('academic_year_id', $this->period->academic_year_id)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $questionBanks = QuestionBank::query()
            ->with('subject')
            ->withCount('questions')
            ->when($this->subject_id !== '', fn ($q) => $q->where('subject_id', (int) $this->subject_id))
            ->latest()
            ->get();

        $teachers = User::query()
            ->where('school_id', $schoolId)
            ->where('role', 'teacher')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $schedules = ExamSchedule::query()
            ->with(['subject', 'schoolClass', 'questionBank', 'proctor'])
            ->withCount('attempts')
            ->where('exam_period_id', $this->period->id)
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->whereHas('subject', fn ($s) => $s->where('name', 'like', $term))
                        ->orWhereHas('schoolClass', fn ($c) => $c->where('name', 'like', $term)->orWhere('grade_level', 'like', $term))
                        ->orWhereHas('proctor', fn ($p) => $p->where('name', 'like', $term));
                });
            })
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->paginate(10);

        return view('livewire.admin.exam-period-detail', [
            'subjects' => $subjects,
            'classes' => $classes,
            'questionBanks' => $questionBanks,
            'teachers' => $teachers,
            'schedules' => $schedules,
        ])->layoutData([
            'title' => 'Detail Periode: ' . $this->period->name,
            'breadcrumb' => 'Jadwal Ujian / ' . $this->period->name,
        ]);
    }
}
