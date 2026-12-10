<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\StudentAnswer;
use Illuminate\Support\Collection;

class GradingService
{
    public static function formatScore(float $value): string
    {
        $formatted = number_format(round($value, 2), 2, '.', '');
        $trimmed = rtrim(rtrim($formatted, '0'), '.');

        return $trimmed === '' ? '0' : $trimmed;
    }

    public function resolveMaxScore(ExamAttempt $attempt, ?Collection $questionsMap = null): float
    {
        $attempt->loadMissing('answers.question');
        $questionIds = array_values(array_filter((array) $attempt->question_order_json));

        if (! empty($questionIds)) {
            if ($questionsMap) {
                return (float) collect($questionIds)->sum(fn ($id) => (float) ($questionsMap->get($id)?->points ?? 0));
            }

            return (float) Question::query()->whereIn('id', $questionIds)->sum('points');
        }

        return (float) $attempt->answers->sum(fn ($a) => (float) ($a->question?->points ?? 0));
    }

    /**
     * Hitung ringkasan skor attempt:
     * - earned_score: total poin yang didapat murid
     * - max_score: total skor sempurna seluruh soal pada attempt
     * - final_score: (earned_score / max_score) * 100
     *
     * @return array{earned_score: float, max_score: float, final_score: float, earned_display: string, max_display: string, formula_display: string}
     */
    public function getAttemptScoreSummary(ExamAttempt $attempt, ?Collection $questionsMap = null): array
    {
        $attempt->loadMissing('answers.question');
        $questionIds = array_values(array_filter((array) $attempt->question_order_json));

        $earnedScore = ! empty($questionIds)
            ? (float) $attempt->answers->whereIn('question_id', $questionIds)->sum(fn ($a) => (float) $a->score_awarded)
            : (float) $attempt->answers->sum(fn ($a) => (float) $a->score_awarded);

        $maxScore = $this->resolveMaxScore($attempt, $questionsMap);
        $finalScore = $maxScore > 0
            ? round(($earnedScore / $maxScore) * 100, 2)
            : 0.0;

        $earnedDisplay = self::formatScore($earnedScore);
        $maxDisplay = self::formatScore($maxScore);

        return [
            'earned_score' => round($earnedScore, 2),
            'max_score' => round($maxScore, 2),
            'final_score' => $finalScore,
            'earned_display' => $earnedDisplay,
            'max_display' => $maxDisplay,
            'formula_display' => "{$earnedDisplay} / {$maxDisplay} × 100",
        ];
    }

    public function gradeEssayAnswer(
        ExamAttempt $attempt,
        Question $question,
        float $score,
        int $graderId,
        ?bool $isCorrect = null
    ): ExamAttempt {
        $maxPoints = (float) $question->points;
        $boundedScore = max(0.0, min($score, $maxPoints));

        StudentAnswer::query()->updateOrCreate(
            [
                'exam_attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ],
            [
                'score_awarded' => round($boundedScore, 2),
                'is_correct' => $isCorrect ?? ($boundedScore >= ($maxPoints * 0.5)),
                'graded_by' => $graderId,
            ]
        );

        return $this->recalculateAttempt($attempt);
    }

    public function toggleEssayCorrectness(ExamAttempt $attempt, Question $question, bool $markCorrect, int $graderId): ExamAttempt
    {
        $score = $markCorrect ? (float) $question->points : 0.0;

        return $this->gradeEssayAnswer($attempt, $question, $score, $graderId, $markCorrect);
    }

    public function buildAttemptDetailItems(ExamAttempt $attempt): Collection
    {
        $attempt->loadMissing(['answers.question', 'answers.grader']);

        $orderIds = array_values(array_filter((array) $attempt->question_order_json));
        if (empty($orderIds)) {
            $orderIds = $attempt->answers->pluck('question_id')->filter()->values()->all();
        }

        $questionsMap = Question::query()->whereIn('id', $orderIds)->get()->keyBy('id');
        $answersMap = $attempt->answers->keyBy('question_id');
        $items = collect();

        foreach ($orderIds as $index => $qId) {
            $question = $questionsMap->get($qId);
            if ($question) {
                $items->push([
                    'number' => $index + 1,
                    'question' => $question,
                    'answer' => $answersMap->get($qId),
                ]);
            }
        }

        return $items;
    }
    public static function normalizeEssayAnswerText(?string $text): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim((string) $text)) ?? '';

        return mb_strtolower($collapsed, 'UTF-8');
    }

    /**
     * Hitung skor otomatis untuk satu jawaban murid berdasarkan tipe soal & scoring_mode.
     */
    public function gradeAnswer(StudentAnswer $answer, Question $question): StudentAnswer
    {
        $question->loadMissing('blueprint');
        $points = (float) $question->points;
        $type = $question->question_type;
        $key = $question->answer_key_json ?? [];
        $studentData = $answer->answer_json ?? [];
        $scoringMode = $question->blueprint?->scoring_mode ?? 'partial';

        if ($type === 'essay') {
            // Jika guru sudah menilai manual (graded_by !== null), pertahankan nilai guru.
            if ($answer->graded_by === null) {
                $exactAnswer = trim((string) ($key['exact_answer'] ?? ''));
                if ($exactAnswer !== '') {
                    $studentText = (string) ($studentData['text'] ?? '');
                    $isMatch = $studentText !== ''
                        && self::normalizeEssayAnswerText($studentText) === self::normalizeEssayAnswerText($exactAnswer);

                    $answer->is_correct = $isMatch;
                    $answer->score_awarded = $isMatch ? round($points, 2) : 0.0;
                    $answer->save();
                } else {
                    $answer->is_correct = null;
                    $answer->score_awarded = 0;
                    $answer->save();
                }
            }

            return $answer;
        }

        $score = 0.0;
        $isCorrect = false;

        if (in_array($type, ['pg', 'benar_salah'], true)) {
            $expected = (string) ($key['correct'] ?? '');
            $selected = (string) ($studentData['selected'] ?? '');
            $isCorrect = $expected !== '' && $selected === $expected;
            $score = $isCorrect ? $points : 0.0;
        } elseif ($type === 'pg_kompleks') {
            $expected = array_values(array_unique(array_map('strval', (array) ($key['correct'] ?? []))));
            $selected = array_values(array_unique(array_map('strval', (array) ($studentData['selected'] ?? []))));
            sort($expected);
            sort($selected);

            if ($scoringMode === 'exact') {
                $isCorrect = ! empty($expected) && $selected === $expected;
                $score = $isCorrect ? $points : 0.0;
            } else {
                $totalKeys = max(1, count($expected));
                $correctSelected = count(array_intersect($selected, $expected));
                $wrongSelected = count(array_diff($selected, $expected));
                $ratio = max(0.0, ($correctSelected - $wrongSelected) / $totalKeys);
                $score = round($ratio * $points, 2);
                $isCorrect = ($selected === $expected) && ! empty($expected);
            }
        } elseif ($type === 'menjodohkan') {
            $expectedPairs = (array) ($key['pairs'] ?? []);
            $studentPairs = (array) ($studentData['pairs'] ?? []);
            $totalPairs = max(1, count($expectedPairs));
            $matched = 0;

            foreach ($expectedPairs as $leftId => $expectedRightId) {
                if (isset($studentPairs[$leftId]) && (string) $studentPairs[$leftId] === (string) $expectedRightId) {
                    $matched++;
                }
            }

            if ($scoringMode === 'exact') {
                $isCorrect = count($expectedPairs) > 0 && $matched === count($expectedPairs) && count($studentPairs) === count($expectedPairs);
                $score = $isCorrect ? $points : 0.0;
            } else {
                $ratio = $matched / $totalPairs;
                $score = round($ratio * $points, 2);
                $isCorrect = count($expectedPairs) > 0 && $matched === count($expectedPairs);
            }
        }

        $answer->is_correct = $isCorrect;
        $answer->score_awarded = round($score, 2);
        $answer->save();

        return $answer;
    }

    /**
     * Hitung ulang seluruh jawaban & skor total pada satu ExamAttempt
     * dengan rumus: (Skor yang Didapat / Skor Maksimum) x 100.
     */
    public function recalculateAttempt(ExamAttempt $attempt): ExamAttempt
    {
        $attempt->load(['examSchedule', 'answers.question.blueprint']);

        $earnedScore = 0.0;

        foreach ($attempt->answers as $answer) {
            if (! $answer->question) {
                continue;
            }

            $graded = $this->gradeAnswer($answer, $answer->question);
            $earnedScore += (float) $graded->score_awarded;
        }

        $maxScore = $this->resolveMaxScore($attempt);

        $passingGrade = (float) ($attempt->examSchedule?->passing_grade ?? 75);
        $totalScore = $maxScore > 0
            ? round(($earnedScore / $maxScore) * 100, 2)
            : 0.0;

        $attempt->update([
            'total_score' => $totalScore,
            'is_passed' => $totalScore >= $passingGrade,
        ]);

        return $attempt->fresh();
    }
}
