<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\StudentAnswer;

class GradingService
{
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
            // Essay dinilai manual oleh guru; pertahankan jika sudah dikoreksi
            if ($answer->graded_by === null) {
                $answer->is_correct = null;
                $answer->score_awarded = 0;
                $answer->save();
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

        $questionIds = array_values(array_filter((array) $attempt->question_order_json));
        if (! empty($questionIds)) {
            $maxScore = (float) Question::query()->whereIn('id', $questionIds)->sum('points');
        } else {
            $maxScore = (float) $attempt->answers->sum(fn ($a) => (float) ($a->question?->points ?? 0));
        }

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
