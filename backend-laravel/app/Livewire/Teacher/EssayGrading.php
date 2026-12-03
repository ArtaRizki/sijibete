<?php

namespace App\Livewire\Teacher;

use App\Models\ExamSchedule;
use App\Models\StudentAnswer;
use App\Services\GradingService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class EssayGrading extends Component
{
    public ExamSchedule $schedule;
    public array $scores = [];

    public function mount(ExamSchedule $schedule): void
    {
        $schedule->load(['examPeriod', 'subject', 'schoolClass']);
        $user = auth()->user();

        $allowed = ($user->isSchoolAdmin() && (int) $schedule->examPeriod?->school_id === (int) $user->school_id)
            || ($user->isTeacher() && (int) $user->school_id === (int) $schedule->examPeriod?->school_id);

        if (! $allowed) {
            abort(403, 'Anda tidak memiliki akses koreksi essay pada jadwal ini.');
        }

        $this->schedule = $schedule;
        $this->loadScores();
    }

    protected function loadScores(): void
    {
        $answers = $this->getEssayAnswers();
        foreach ($answers as $ans) {
            $this->scores[$ans->id] = $ans->graded_by !== null
                ? rtrim(rtrim((string) $ans->score_awarded, '0'), '.')
                : '';
        }
    }

    protected function getEssayAnswers()
    {
        return StudentAnswer::query()
            ->with(['examAttempt.student', 'question', 'grader'])
            ->whereHas('examAttempt', fn ($q) => $q->where('exam_schedule_id', $this->schedule->id))
            ->whereHas('question', fn ($q) => $q->where('question_type', 'essay'))
            ->orderByRaw('graded_by IS NOT NULL')
            ->orderBy('id')
            ->get();
    }

    public function saveScore(int $answerId, GradingService $gradingService): void
    {
        $answer = StudentAnswer::query()
            ->with(['examAttempt', 'question'])
            ->whereHas('examAttempt', fn ($q) => $q->where('exam_schedule_id', $this->schedule->id))
            ->whereHas('question', fn ($q) => $q->where('question_type', 'essay'))
            ->findOrFail($answerId);

        $maxPoints = (float) ($answer->question?->points ?? 100);
        $rawVal = $this->scores[$answerId] ?? null;

        if ($rawVal === null || $rawVal === '' || ! is_numeric($rawVal)) {
            $this->addError("scores.{$answerId}", 'Skor wajib berupa angka.');

            return;
        }

        $numericScore = (float) $rawVal;
        if ($numericScore < 0 || $numericScore > $maxPoints) {
            $this->addError("scores.{$answerId}", "Skor harus antara 0 hingga {$maxPoints}.");

            return;
        }

        $answer->update([
            'score_awarded' => round($numericScore, 2),
            'is_correct' => $numericScore >= ($maxPoints * 0.5),
            'graded_by' => auth()->id(),
        ]);

        $updatedAttempt = $gradingService->recalculateAttempt($answer->examAttempt);

        session()->flash(
            'success',
            sprintf(
                'Skor essay %s tersimpan (%s / %s). Nilai total ujian diperbarui menjadi %s (%s).',
                $answer->examAttempt?->student?->name ?? '-',
                number_format($numericScore, 1),
                number_format($maxPoints, 1),
                number_format((float) $updatedAttempt->total_score, 2),
                $updatedAttempt->is_passed ? 'Tuntas' : 'Belum Tuntas'
            )
        );
    }

    public function render()
    {
        $essayAnswers = $this->getEssayAnswers();

        return view('livewire.teacher.essay-grading', [
            'essayAnswers' => $essayAnswers,
        ])->layoutData([
            'title' => 'Koreksi Essay — ' . ($this->schedule->subject?->name ?? ''),
            'breadcrumb' => 'Jadwal Ujian / Koreksi Essay',
        ]);
    }
}
