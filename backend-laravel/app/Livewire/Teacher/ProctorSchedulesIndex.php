<?php

namespace App\Livewire\Teacher;

use App\Models\ExamPeriod;
use App\Models\ExamSchedule;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\ExamTokenService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class ProctorSchedulesIndex extends Component
{
    public bool $showForm = false;
    public ?int $editingId = null;
    public ?int $confirmingDeleteId = null;
    public string $confirmingDeleteName = '';

    public string $exam_period_id = '';
    public string $subject_id = '';
    public string $class_id = '';
    public string $question_bank_id = '';
    public string $exam_date = '';
    public string $start_time = '07:30';
    public string $end_time = '09:00';
    public string $duration_minutes = '60';
    public string $passing_grade = '75';
    public string $status = 'active';

    public function mount(): void
    {
        $this->exam_date = now()->toDateString();
    }

    public function updatedSubjectId($value): void
    {
        if ($value && ! $this->editingId) {
            $subject = Subject::query()->find((int) $value);
            if ($subject) {
                $this->passing_grade = rtrim(rtrim((string) $subject->default_passing_grade, '0'), '.');
            }
            $bank = QuestionBank::query()
                ->where('school_id', auth()->user()->school_id)
                ->where('subject_id', (int) $value)
                ->latest()
                ->first();
            if ($bank) {
                $this->question_bank_id = (string) $bank->id;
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
        $this->exam_period_id = '';
        $this->subject_id = '';
        $this->class_id = '';
        $this->question_bank_id = '';
        $this->exam_date = now()->toDateString();
        $this->start_time = '07:30';
        $this->end_time = '09:00';
        $this->duration_minutes = '60';
        $this->passing_grade = '75';
        $this->status = 'active';
        $this->showForm = false;
    }

    public function editSchedule(int $scheduleId): void
    {
        $schedule = ExamSchedule::query()
            ->where('proctor_id', auth()->id())
            ->findOrFail($scheduleId);

        $this->resetValidation();
        $this->editingId = $schedule->id;
        $this->exam_period_id = (string) $schedule->exam_period_id;
        $this->subject_id = (string) $schedule->subject_id;
        $this->class_id = (string) $schedule->class_id;
        $this->question_bank_id = (string) $schedule->question_bank_id;
        $this->exam_date = $schedule->exam_date->toDateString();
        $this->start_time = substr($schedule->start_time, 0, 5);
        $this->end_time = substr($schedule->end_time, 0, 5);
        $this->duration_minutes = (string) $schedule->duration_minutes;
        $this->passing_grade = rtrim(rtrim((string) $schedule->passing_grade, '0'), '.');
        $this->status = $schedule->status;
        $this->showForm = true;
    }

    public function saveSchedule(): void
    {
        $user = auth()->user();
        $schoolId = $user->school_id;

        $this->validate([
            'exam_period_id' => ['required', Rule::exists('exam_periods', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'subject_id' => ['required', Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'class_id' => ['required', Rule::exists('classes', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'question_bank_id' => ['required', Rule::exists('question_banks', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)->whereNull('deleted_at'))],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'passing_grade' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(['draft', 'active', 'finished'])],
        ], [
            'exam_period_id.required' => 'Periode / jenis ujian wajib dipilih.',
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'class_id.required' => 'Kelas wajib dipilih.',
            'question_bank_id.required' => 'Paket / bank soal wajib dipilih.',
            'start_time.date_format' => 'Format jam mulai harus 24 jam (contoh: 07:30).',
            'end_time.date_format' => 'Format jam selesai harus 24 jam (contoh: 09:00).',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'duration_minutes.min' => 'Durasi ujian minimal 1 menit.',
        ]);

        $payload = [
            'exam_period_id' => (int) $this->exam_period_id,
            'subject_id' => (int) $this->subject_id,
            'class_id' => (int) $this->class_id,
            'question_bank_id' => (int) $this->question_bank_id,
            'proctor_id' => $user->id,
            'exam_date' => $this->exam_date,
            'start_time' => $this->start_time . ':00',
            'end_time' => $this->end_time . ':00',
            'duration_minutes' => (int) $this->duration_minutes,
            'passing_grade' => (float) $this->passing_grade,
            'status' => $this->status,
        ];

        if ($this->editingId) {
            $schedule = ExamSchedule::query()
                ->where('proctor_id', $user->id)
                ->findOrFail($this->editingId);
            $schedule->update($payload);
            session()->flash('success', 'Jadwal ujian berhasil diperbarui.');
        } else {
            ExamSchedule::query()->create($payload + [
                'max_violations' => 3,
                'randomize_questions' => true,
                'randomize_options' => true,
            ]);
            session()->flash('success', 'Jadwal ujian mapel baru berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function generateToken(int $scheduleId, ExamTokenService $tokenService): void
    {
        $schedule = ExamSchedule::query()
            ->where('proctor_id', auth()->id())
            ->findOrFail($scheduleId);

        $token = $tokenService->issueToken($schedule, auth()->user());
        session()->flash('success', "Token ujian 6 karakter berhasil dibuat: {$token}");
    }

    public function confirmDelete(int $scheduleId): void
    {
        $schedule = ExamSchedule::query()
            ->with(['subject', 'schoolClass'])
            ->where('proctor_id', auth()->id())
            ->findOrFail($scheduleId);

        $this->confirmingDeleteId = $schedule->id;
        $this->confirmingDeleteName = ($schedule->subject?->name ?? 'Jadwal') . ' — Kelas ' . ($schedule->schoolClass?->full_name ?? '-');
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
        $this->confirmingDeleteName = '';
    }

    public function deleteSchedule(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        $schedule = ExamSchedule::query()
            ->where('proctor_id', auth()->id())
            ->findOrFail($this->confirmingDeleteId);

        if ((int) $this->editingId === (int) $schedule->id) {
            $this->resetForm();
        }

        $schedule->delete();
        $this->cancelDelete();
        session()->flash('success', 'Jadwal ujian berhasil dihapus (Soft Delete).');
    }

    public function render()
    {
        $schoolId = auth()->user()->school_id;

        $schedules = ExamSchedule::query()
            ->with(['examPeriod', 'subject', 'schoolClass', 'questionBank'])
            ->withCount('attempts')
            ->where('proctor_id', auth()->id())
            ->orderByDesc('exam_date')
            ->orderBy('start_time')
            ->get();

        $periods = ExamPeriod::query()
            ->where('school_id', $schoolId)
            ->orderByDesc('start_date')
            ->get();

        $subjects = Subject::query()
            ->where('school_id', $schoolId)
            ->orderBy('name')
            ->get();

        $classes = SchoolClass::query()
            ->withCount('enrollments')
            ->where('school_id', $schoolId)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $questionBanks = QuestionBank::query()
            ->with('subject')
            ->withCount('questions')
            ->where('school_id', $schoolId)
            ->when($this->subject_id !== '', fn ($q) => $q->where('subject_id', (int) $this->subject_id))
            ->latest()
            ->get();

        return view('livewire.teacher.proctor-schedules-index', [
            'schedules' => $schedules,
            'periods' => $periods,
            'subjects' => $subjects,
            'classes' => $classes,
            'questionBanks' => $questionBanks,
        ])->layoutData([
            'title' => 'Jadwal Ujian Saya (Pengawas)',
            'breadcrumb' => 'Jadwal Ujian Saya',
        ]);
    }
}
