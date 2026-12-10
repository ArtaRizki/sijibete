<?php

namespace App\Livewire\Teacher;

use App\Exports\StudentGradesExport;
use App\Models\ExamAttempt;
use App\Models\ExamPeriod;
use App\Models\Question;
use App\Models\SchoolClass;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use App\Services\GradingService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.panel')]
class StudentGradesIndex extends Component
{
    public string $periodFilter = '';
    public string $subjectFilter = '';
    public string $classFilter = '';

    // Modal Detail Jawaban & Koreksi Essay
    public ?int $detailModalAttemptId = null;
    public array $essayScores = [];

    public function mount(): void
    {
        $latestPeriod = ExamPeriod::query()->latest('start_date')->first();
        if ($latestPeriod) {
            $this->periodFilter = (string) $latestPeriod->id;
        }
    }

    protected function getAccessibleClasses(): Collection
    {
        $user = auth()->user();

        return SchoolClass::query()
            ->with('academicYear')
            ->where('school_id', $user->school_id)
            ->whereHas('academicYear', fn ($q) => $q->where('is_active', true))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();
    }

    protected function findScopedAttempt(int $attemptId): ExamAttempt
    {
        $user = auth()->user();

        return ExamAttempt::query()
            ->with(['student', 'examSchedule.subject', 'examSchedule.schoolClass', 'examSchedule.examPeriod', 'answers.question', 'answers.grader'])
            ->whereHas('examSchedule.examPeriod', fn ($q) => $q->where('school_id', $user->school_id))
            ->whereHas('student', fn ($q) => $q->where('school_id', $user->school_id))
            ->findOrFail($attemptId);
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

        $this->resetErrorBag();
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
            "Jawaban essay diubah menjadi {$label}. Skor: {$summary['earned_display']} / {$summary['max_display']} × 100 = " . number_format($summary['final_score'], 2) . '.'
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
            "Skor essay disimpan. Skor: {$summary['earned_display']} / {$summary['max_display']} × 100 = " . number_format($summary['final_score'], 2) . '.'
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

    protected function buildGradeRows(Collection $accessibleClasses): Collection
    {
        $classIds = $this->classFilter !== ''
            ? collect([(int) $this->classFilter])->intersect($accessibleClasses->pluck('id'))
            : $accessibleClasses->pluck('id');

        if ($classIds->isEmpty()) {
            return collect();
        }

        $attempts = ExamAttempt::query()
            ->with(['student', 'examSchedule.subject', 'examSchedule.examPeriod', 'examSchedule.schoolClass', 'answers.question'])
            ->whereHas('examSchedule', function ($q) use ($classIds): void {
                $q->whereIn('class_id', $classIds)
                    ->when($this->periodFilter !== '', fn ($p) => $p->where('exam_period_id', (int) $this->periodFilter))
                    ->when($this->subjectFilter !== '', fn ($s) => $s->where('subject_id', (int) $this->subjectFilter));
            })
            ->orderByDesc('attempt_number')
            ->get();

        if ($attempts->isNotEmpty()) {
            $gradingService = app(GradingService::class);
            $allQuestionIds = $attempts
                ->flatMap(fn (ExamAttempt $a) => array_filter((array) $a->question_order_json))
                ->unique()
                ->values()
                ->all();

            $questionsMap = ! empty($allQuestionIds)
                ? Question::query()->whereIn('id', $allQuestionIds)->get(['id', 'points', 'question_type'])->keyBy('id')
                : collect();

            return $attempts->map(function (ExamAttempt $attempt) use ($gradingService, $questionsMap): array {
                $summary = $gradingService->getAttemptScoreSummary($attempt, $questionsMap);
                $status = is_null($attempt->is_passed)
                    ? 'Sedang Mengerjakan'
                    : ($attempt->is_passed ? 'Tuntas' : 'Belum Tuntas');

                $orderIds = array_values(array_filter((array) $attempt->question_order_json));
                $essayQIds = ! empty($orderIds)
                    ? collect($orderIds)->filter(fn ($id) => $questionsMap->get($id)?->question_type === 'essay')
                    : $attempt->answers->filter(fn ($a) => $a->question?->question_type === 'essay')->pluck('question_id');

                $essayTotal = $essayQIds->count();
                $gradedEssayCount = $essayTotal > 0
                    ? $attempt->answers
                        ->whereIn('question_id', $essayQIds)
                        ->filter(fn ($a) => $a->graded_by !== null || $a->is_correct !== null)
                        ->count()
                    : 0;

                return [
                    'attempt_id' => $attempt->id,
                    'nisn' => $attempt->student?->nisn ?? '-',
                    'student_name' => $attempt->student?->name ?? '-',
                    'class_name' => $attempt->examSchedule?->schoolClass?->full_name ?? '-',
                    'period_name' => $attempt->examSchedule?->examPeriod?->name ?? '-',
                    'subject_name' => $attempt->examSchedule?->subject?->name ?? '-',
                    'earned_score' => $summary['earned_score'],
                    'max_score' => $summary['max_score'],
                    'earned_display' => $summary['earned_display'],
                    'max_display' => $summary['max_display'],
                    'score_fraction_display' => "{$summary['earned_display']} / {$summary['max_display']}",
                    'formula_display' => $summary['formula_display'],
                    'score' => (float) $attempt->total_score,
                    'score_display' => number_format((float) $attempt->total_score, 2),
                    'kkm_display' => number_format((float) ($attempt->examSchedule?->passing_grade ?? 75), 2),
                    'is_passed' => $attempt->is_passed,
                    'status_label' => $status,
                    'essay_total' => $essayTotal,
                    'essay_ungraded' => max(0, $essayTotal - $gradedEssayCount),
                ];
            })->sortBy('student_name')->values();
        }

        // Jika belum ada attempt, tampilkan daftar murid kelas binaan dengan status Belum Ujian
        return StudentClassEnrollment::query()
            ->with(['student', 'schoolClass'])
            ->whereIn('class_id', $classIds)
            ->get()
            ->map(fn ($enr): array => [
                'attempt_id' => null,
                'nisn' => $enr->student?->nisn ?? '-',
                'student_name' => $enr->student?->name ?? '-',
                'class_name' => $enr->schoolClass?->full_name ?? '-',
                'period_name' => '-',
                'subject_name' => '-',
                'earned_score' => 0.0,
                'max_score' => 0.0,
                'earned_display' => '-',
                'max_display' => '-',
                'score_fraction_display' => '-',
                'formula_display' => '-',
                'score' => 0.0,
                'score_display' => '-',
                'kkm_display' => '-',
                'is_passed' => null,
                'status_label' => 'Belum Ujian',
                'essay_total' => 0,
                'essay_ungraded' => 0,
            ])
            ->sortBy('student_name')
            ->values();
    }

    public function exportExcel()
    {
        $rows = $this->buildGradeRows($this->getAccessibleClasses());

        return Excel::download(
            new StudentGradesExport($rows),
            'rekap-nilai-murid-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function render()
    {
        $accessibleClasses = $this->getAccessibleClasses();
        $periods = ExamPeriod::query()->latest('start_date')->get();
        $subjects = Subject::query()->orderBy('name')->get();
        $rows = $this->buildGradeRows($accessibleClasses);

        $detailModalAttempt = null;
        $detailItems = collect();
        $detailScoreSummary = null;

        if ($this->detailModalAttemptId) {
            $detailModalAttempt = $this->findScopedAttempt($this->detailModalAttemptId);
            $gradingService = app(GradingService::class);
            $detailItems = $gradingService->buildAttemptDetailItems($detailModalAttempt);
            $detailScoreSummary = $gradingService->getAttemptScoreSummary($detailModalAttempt);
        }

        return view('livewire.teacher.student-grades-index', [
            'accessibleClasses' => $accessibleClasses,
            'periods' => $periods,
            'subjects' => $subjects,
            'rows' => $rows,
            'detailModalAttempt' => $detailModalAttempt,
            'detailItems' => $detailItems,
            'detailScoreSummary' => $detailScoreSummary,
        ])->layoutData([
            'title' => 'Rekap Nilai Murid',
            'breadcrumb' => 'Wali Kelas / Nilai Murid',
        ]);
    }
}
