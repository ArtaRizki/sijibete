<?php

namespace App\Livewire\Shared;

use App\Models\CheatLog;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\ExamScheduleOverride;
use App\Models\Question;
use App\Models\Student;
use App\Models\StudentAnswer;
use App\Models\StudentClassEnrollment;
use App\Services\ExamSessionService;
use App\Services\ExamTokenService;
use App\Services\GradingService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class ExamMonitoring extends Component
{
    public ?int $scheduleId = null;
    public bool $lockedToSchedule = false;
    public string $search = '';

    // Modal Maafkan / Buka Blokir
    public ?int $cheatModalAttemptId = null;

    // Modal Detail Jawaban & Koreksi Uraian
    public ?int $detailModalAttemptId = null;
    public array $essayScores = [];

    // Modal Tambah Waktu / Susulan
    public ?int $overrideModalScheduleId = null;
    public ?int $overrideStudentId = null;
    public ?int $overrideAttemptId = null;
    public string $overrideStudentName = '';
    public string $override_type = 'extra_time';
    public string $extra_minutes = '15';
    public string $custom_start_at = '';
    public string $custom_end_at = '';
    public string $reason = '';

    public function mount(?ExamSchedule $schedule = null): void
    {
        app(ExamSessionService::class)->closeExpiredAttempts();

        $user = auth()->user();

        if ($schedule && $schedule->exists) {
            $schedule->loadMissing('examPeriod');
            $allowed = ($user->isSchoolAdmin() && (int) $schedule->examPeriod?->school_id === (int) $user->school_id)
                || ($user->isTeacher() && (int) $schedule->proctor_id === (int) $user->id);

            if (! $allowed) {
                abort(403, 'Anda tidak memiliki akses monitoring pada jadwal ujian ini.');
            }

            $this->scheduleId = $schedule->id;
            $this->lockedToSchedule = true;
        } else {
            $firstSchedule = $this->availableSchedulesQuery()->first();
            $this->scheduleId = $firstSchedule?->id;
        }
    }

    protected function availableSchedulesQuery()
    {
        $user = auth()->user();

        return ExamSchedule::query()
            ->with(['examPeriod', 'subject', 'schoolClass', 'proctor'])
            ->whereHas('examPeriod', fn ($q) => $q->where('school_id', $user->school_id))
            ->when($user->isTeacher(), fn ($q) => $q->where('proctor_id', $user->id))
            ->orderByDesc('exam_date')
            ->orderBy('start_time');
    }

    protected function findScopedAttempt(int $attemptId): ExamAttempt
    {
        $user = auth()->user();

        return ExamAttempt::query()
            ->with(['examSchedule.examPeriod', 'student'])
            ->whereHas('examSchedule.examPeriod', fn ($q) => $q->where('school_id', $user->school_id))
            ->when($user->isTeacher(), fn ($q) => $q->whereHas('examSchedule', fn ($s) => $s->where('proctor_id', $user->id)))
            ->findOrFail($attemptId);
    }

    public function refreshToken(ExamTokenService $tokenService): void
    {
        if (! $this->scheduleId) {
            return;
        }

        $schedule = $this->availableSchedulesQuery()->findOrFail($this->scheduleId);
        $token = $tokenService->issueToken($schedule, auth()->user());
        session()->flash('success', "Token ujian baru berhasil diterbitkan (berlaku 4 jam): {$token}");
    }

    public function resetLogin(int $attemptId): void
    {
        $attempt = $this->findScopedAttempt($attemptId);
        $attempt->update([
            'device_fingerprint' => null,
            'is_locked' => false,
        ]);

        session()->flash('success', "Kunci perangkat untuk {$attempt->student?->name} berhasil direset. Murid dapat login ulang di perangkat cadangan.");
    }

    public function openCheatModal(int $attemptId): void
    {
        $attempt = $this->findScopedAttempt($attemptId);
        $this->cheatModalAttemptId = $attempt->id;
    }

    public function closeCheatModal(): void
    {
        $this->cheatModalAttemptId = null;
    }

    public function forgiveCheatLog(int $cheatLogId): void
    {
        if (! $this->cheatModalAttemptId) {
            return;
        }

        $attempt = $this->findScopedAttempt($this->cheatModalAttemptId);

        DB::transaction(function () use ($attempt, $cheatLogId): void {
            $log = CheatLog::query()
                ->where('exam_attempt_id', $attempt->id)
                ->findOrFail($cheatLogId);

            if ($log->is_forgiven) {
                return;
            }

            $log->update(['is_forgiven' => true]);

            $newCount = max(0, (int) $attempt->violation_count - 1);
            $updates = ['violation_count' => $newCount];

            // Jika sebelumnya force_submitted namun waktu masih tersedia, kembalikan ke in_progress!
            if ($attempt->status === 'force_submitted' && $attempt->expires_at && $attempt->expires_at->isFuture()) {
                $updates['status'] = 'in_progress';
                $updates['submitted_at'] = null;
                $updates['is_passed'] = null;
            }

            $attempt->update($updates);
        });

        session()->flash('success', "Pelanggaran untuk {$attempt->student?->name} telah dimaafkan dan status sesi diperbarui.");
    }

    public function openOverrideModal(?int $attemptId = null, ?int $studentId = null): void
    {
        $this->resetValidation();
        $this->overrideAttemptId = $attemptId;
        $this->overrideModalScheduleId = $this->scheduleId;
        $this->override_type = $attemptId ? 'extra_time' : 'susulan';
        $this->extra_minutes = '15';
        $this->custom_start_at = now()->format('Y-m-d\TH:i');
        $this->custom_end_at = now()->addHours(2)->format('Y-m-d\TH:i');
        $this->reason = '';

        if ($attemptId) {
            $attempt = $this->findScopedAttempt($attemptId);
            $this->overrideStudentId = $attempt->student_id;
            $this->overrideStudentName = $attempt->student?->name ?? '-';
            $this->overrideModalScheduleId = $attempt->exam_schedule_id;
        } elseif ($studentId) {
            $student = Student::query()->findOrFail($studentId);
            $this->overrideStudentId = $student->id;
            $this->overrideStudentName = $student->name;
        }
    }

    public function closeOverrideModal(): void
    {
        $this->overrideModalScheduleId = null;
        $this->overrideStudentId = null;
        $this->overrideAttemptId = null;
        $this->overrideStudentName = '';
        $this->reason = '';
    }

    public function saveOverride(): void
    {
        $this->validate([
            'override_type' => ['required', 'in:susulan,remedial,extra_time'],
            'extra_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Alasan pemberian tambahan waktu / susulan wajib diisi.',
        ]);

        DB::transaction(function (): void {
            ExamScheduleOverride::query()->create([
                'exam_schedule_id' => $this->overrideModalScheduleId,
                'student_id' => $this->overrideStudentId,
                'override_type' => $this->override_type,
                'extra_minutes' => (int) $this->extra_minutes,
                'custom_start_at' => in_array($this->override_type, ['susulan', 'remedial'], true) && $this->custom_start_at
                    ? $this->custom_start_at
                    : null,
                'custom_end_at' => in_array($this->override_type, ['susulan', 'remedial'], true) && $this->custom_end_at
                    ? $this->custom_end_at
                    : null,
                'reason' => trim($this->reason),
                'approved_by' => auth()->id(),
            ]);

            if ($this->overrideAttemptId && (int) $this->extra_minutes > 0) {
                $attempt = $this->findScopedAttempt($this->overrideAttemptId);
                $attempt->update([
                    'expires_at' => $attempt->expires_at->copy()->addMinutes((int) $this->extra_minutes),
                ]);
            }
        });

        $name = $this->overrideStudentName;
        $this->closeOverrideModal();
        session()->flash('success', "Override jadwal / tambahan waktu untuk {$name} berhasil disimpan.");
    }

    public function forceSubmit(int $attemptId, ExamSessionService $examSessionService): void
    {
        $attempt = $this->findScopedAttempt($attemptId);
        $examSessionService->submitExam($attempt, true);

        session()->flash('success', "Sesi ujian {$attempt->student?->name} berhasil dipaksa selesai dan nilainya dihitung.");
    }

    public function openDetailModal(int $attemptId): void
    {
        $attempt = $this->findScopedAttempt($attemptId);
        $detailItems = app(GradingService::class)->buildAttemptDetailItems($attempt);

        $this->essayScores = [];
        foreach ($detailItems as $item) {
            $q = $item['question'];
            $ans = $item['answer'];
            if ($q->question_type === 'essay') {
                $this->essayScores[$q->id] = ($ans && $ans->graded_by !== null)
                    ? GradingService::formatScore((float) $ans->score_awarded)
                    : '';
            }
        }

        $this->detailModalAttemptId = $attempt->id;
    }

    public function closeDetailModal(): void
    {
        $this->detailModalAttemptId = null;
        $this->essayScores = [];
        $this->resetErrorBag();
    }

    public function setEssayCorrectness(int $questionId, bool $markCorrect, GradingService $gradingService): void
    {
        if (! $this->detailModalAttemptId) {
            return;
        }

        $attempt = $this->findScopedAttempt($this->detailModalAttemptId);
        $question = $this->resolveEssayQuestionInAttempt($attempt, $questionId);

        $updatedAttempt = $gradingService->toggleEssayCorrectness($attempt, $question, $markCorrect, (int) auth()->id());
        $summary = $gradingService->getAttemptScoreSummary($updatedAttempt);
        $this->essayScores[$question->id] = $markCorrect ? GradingService::formatScore((float) $question->points) : '0';

        $label = $markCorrect ? 'Benar' : 'Salah';
        session()->flash(
            'success',
            "Jawaban uraian diubah menjadi {$label}. Skor: {$summary['earned_display']} / {$summary['max_display']} × 100 = " . number_format($summary['final_score'], 2) . '.'
        );
    }

    public function saveEssayScore(int $questionId, GradingService $gradingService): void
    {
        if (! $this->detailModalAttemptId) {
            return;
        }

        $attempt = $this->findScopedAttempt($this->detailModalAttemptId);
        $question = $this->resolveEssayQuestionInAttempt($attempt, $questionId);

        $maxPoints = (float) $question->points;
        $rawVal = $this->essayScores[$questionId] ?? null;

        if ($rawVal === null || $rawVal === '' || ! is_numeric($rawVal)) {
            $this->addError("essayScores.{$questionId}", 'Skor wajib berupa angka.');

            return;
        }

        $numericScore = (float) $rawVal;
        if ($numericScore < 0 || $numericScore > $maxPoints) {
            $this->addError("essayScores.{$questionId}", "Skor harus antara 0 hingga {$maxPoints}.");

            return;
        }

        $updatedAttempt = $gradingService->gradeEssayAnswer($attempt, $question, $numericScore, (int) auth()->id());
        $summary = $gradingService->getAttemptScoreSummary($updatedAttempt);
        $this->essayScores[$question->id] = GradingService::formatScore($numericScore);

        session()->flash(
            'success',
            "Skor uraian tersimpan. Skor: {$summary['earned_display']} / {$summary['max_display']} × 100 = " . number_format($summary['final_score'], 2) . '.'
        );
    }

    protected function resolveEssayQuestionInAttempt(ExamAttempt $attempt, int $questionId): Question
    {
        $orderIds = array_values(array_filter((array) $attempt->question_order_json));
        if (! empty($orderIds) && ! in_array($questionId, $orderIds, true)) {
            abort(404);
        }

        return Question::query()
            ->where('question_bank_id', $attempt->examSchedule?->question_bank_id)
            ->where('question_type', 'essay')
            ->findOrFail($questionId);
    }

    public function render()
    {
        app(ExamSessionService::class)->closeExpiredAttempts();

        $schedules = $this->availableSchedulesQuery()->get();
        $selectedSchedule = $this->scheduleId
            ? $schedules->firstWhere('id', $this->scheduleId)
            : $schedules->first();

        if ($selectedSchedule && ! $this->scheduleId) {
            $this->scheduleId = $selectedSchedule->id;
        }

        $attempts = collect();
        $enrolledStudents = collect();
        $totalExpected = 0;
        $inProgressCount = 0;
        $submittedCount = 0;
        $problematicCount = 0;

        if ($selectedSchedule) {
            $enrolledStudents = StudentClassEnrollment::query()
                ->with('student')
                ->where('class_id', $selectedSchedule->class_id)
                ->get()
                ->pluck('student')
                ->filter();

            $totalExpected = $enrolledStudents->count();

            $attempts = ExamAttempt::query()
                ->with(['student', 'examSchedule.schoolClass', 'answers', 'cheatLogs'])
                ->where('exam_schedule_id', $selectedSchedule->id)
                ->when($this->search !== '', function ($q): void {
                    $term = '%' . trim($this->search) . '%';
                    $q->whereHas('student', fn ($s) => $s->where('name', 'like', $term)->orWhere('nisn', 'like', $term));
                })
                ->orderByDesc('started_at')
                ->get();

            $inProgressCount = $attempts->where('status', 'in_progress')->count();
            $submittedCount = $attempts->whereIn('status', ['submitted', 'force_submitted'])->count();
            $problematicCount = $attempts->filter(fn ($a) => $a->violation_count >= 1 || $a->status === 'force_submitted')->count();
        }

        $cheatModalAttempt = $this->cheatModalAttemptId
            ? ExamAttempt::query()->with(['student', 'cheatLogs'])->find($this->cheatModalAttemptId)
            : null;

        $detailModalAttempt = null;
        $detailItems = collect();
        $detailScoreSummary = null;
        if ($this->detailModalAttemptId) {
            $detailModalAttempt = ExamAttempt::query()
                ->with(['student', 'examSchedule.subject', 'examSchedule.schoolClass', 'answers.question', 'answers.grader'])
                ->find($this->detailModalAttemptId);

            if ($detailModalAttempt) {
                $gradingService = app(GradingService::class);
                $detailItems = $gradingService->buildAttemptDetailItems($detailModalAttempt);
                $detailScoreSummary = $gradingService->getAttemptScoreSummary($detailModalAttempt);
            }
        }

        return view('livewire.shared.exam-monitoring', [
            'schedules' => $schedules,
            'selectedSchedule' => $selectedSchedule,
            'attempts' => $attempts,
            'enrolledStudents' => $enrolledStudents,
            'totalExpected' => max($totalExpected, $attempts->count()),
            'inProgressCount' => $inProgressCount,
            'submittedCount' => $submittedCount,
            'problematicCount' => $problematicCount,
            'cheatModalAttempt' => $cheatModalAttempt,
            'detailModalAttempt' => $detailModalAttempt,
            'detailItems' => $detailItems,
            'detailScoreSummary' => $detailScoreSummary,
        ])->layoutData([
            'title' => 'Monitoring Ujian',
            'breadcrumb' => 'Monitoring Ujian',
        ]);
    }
}
