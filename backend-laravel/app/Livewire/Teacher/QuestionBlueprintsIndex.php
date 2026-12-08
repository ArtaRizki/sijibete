<?php

namespace App\Livewire\Teacher;

use App\Models\QuestionAssignment;
use App\Models\QuestionBlueprint;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class QuestionBlueprintsIndex extends Component
{
    public QuestionAssignment $assignment;

    public ?int $editingBlueprintId = null;
    public string $question_type = 'pg';
    public string $target_count = '5';
    public string $weight_score = '20';
    public string $scoring_mode = 'partial';

    public const TYPE_LABELS = [
        'pg' => 'Pilihan Ganda',
        'pg_kompleks' => 'Pilihan Ganda Kompleks',
        'benar_salah' => 'Benar / Salah',
        'menjodohkan' => 'Menjodohkan',
        'essay' => 'Essay / Uraian',
    ];

    public static function supportsScoringModeChoice(string $questionType): bool
    {
        return in_array($questionType, ['pg_kompleks', 'menjodohkan'], true);
    }

    public static function scoringModeLabel(string $questionType, string $scoringMode): string
    {
        if ($questionType === 'essay') {
            return 'Koreksi Manual Guru';
        }

        if (in_array($questionType, ['pg', 'benar_salah'], true)) {
            return 'Otomatis (Benar / Salah)';
        }

        return $scoringMode === 'exact'
            ? 'Harus Benar Semua'
            : 'Nilai Sebagian (Parsial)';
    }

    public function updatedQuestionType(string $value): void
    {
        $this->scoring_mode = in_array($value, ['pg', 'benar_salah'], true) ? 'exact' : 'partial';
    }

    public function mount(QuestionAssignment $assignment): void
    {
        if ((int) $assignment->teacher_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke penugasan soal ini.');
        }

        $this->assignment = $assignment->load(['examPeriod', 'subject', 'schoolClass', 'questionBank']);
    }

    public function editBlueprint(int $id): void
    {
        $bp = QuestionBlueprint::query()
            ->where('assignment_id', $this->assignment->id)
            ->findOrFail($id);

        $this->resetValidation();
        $this->editingBlueprintId = $bp->id;
        $this->question_type = $bp->question_type;
        $this->target_count = (string) $bp->target_count;
        $this->weight_score = rtrim(rtrim((string) $bp->weight_score, '0'), '.');
        $this->scoring_mode = (string) ($bp->scoring_mode ?: 'partial');
    }

    public function cancelEditBlueprint(): void
    {
        $this->resetValidation();
        $this->editingBlueprintId = null;
        $this->question_type = 'pg';
        $this->target_count = '5';
        $this->weight_score = '20';
        $this->scoring_mode = 'partial';
    }

    public function addBlueprint(): void
    {
        $this->validate([
            'question_type' => ['required', Rule::in(array_keys(self::TYPE_LABELS))],
            'target_count' => ['required', 'integer', 'min:1', 'max:200'],
            'weight_score' => ['required', 'numeric', 'min:1', 'max:100'],
            'scoring_mode' => ['required', Rule::in(['exact', 'partial'])],
        ], [
            'target_count.min' => 'Jumlah soal minimal 1.',
            'weight_score.min' => 'Bobot nilai minimal 1.',
            'weight_score.max' => 'Bobot nilai maksimal 100.',
        ]);

        $currentTotalWeight = (float) QuestionBlueprint::query()
            ->where('assignment_id', $this->assignment->id)
            ->when($this->editingBlueprintId, fn ($q) => $q->where('id', '!=', $this->editingBlueprintId))
            ->sum('weight_score');

        $newWeight = (float) $this->weight_score;

        if (($currentTotalWeight + $newWeight) > 100.0001) {
            $remaining = max(0, 100 - $currentTotalWeight);
            $this->addError('weight_score', "Total bobot seluruh blueprint tidak boleh melebihi 100 (sisa bobot tersedia: {$remaining}).");

            return;
        }

        if ($this->editingBlueprintId) {
            $bp = QuestionBlueprint::query()
                ->where('assignment_id', $this->assignment->id)
                ->withSum('questions', 'points')
                ->findOrFail($this->editingBlueprintId);

            $usedPoints = (float) ($bp->questions_sum_points ?? 0);
            if ($newWeight + 0.0001 < $usedPoints) {
                $this->addError('weight_score', "Bobot tidak boleh lebih kecil dari total poin soal yang sudah dibuat ({$usedPoints}).");

                return;
            }

            $bp->update([
                'question_type' => $bp->questions()->exists() ? $bp->question_type : $this->question_type,
                'target_count' => (int) $this->target_count,
                'weight_score' => $newWeight,
                'scoring_mode' => $this->scoring_mode,
            ]);

            session()->flash('success', 'Blueprint soal berhasil diperbarui.');
            $this->cancelEditBlueprint();

            return;
        }

        QuestionBlueprint::query()->create([
            'assignment_id' => $this->assignment->id,
            'question_type' => $this->question_type,
            'target_count' => (int) $this->target_count,
            'weight_score' => $newWeight,
            'scoring_mode' => $this->scoring_mode,
        ]);

        session()->flash('success', 'Blueprint jenis soal berhasil ditambahkan.');
        $this->target_count = '2';
        $this->weight_score = (string) min(20, max(1, (int) (100 - ($currentTotalWeight + $newWeight))));
    }

    public function deleteBlueprint(int $id): void
    {
        QuestionBlueprint::query()
            ->where('assignment_id', $this->assignment->id)
            ->findOrFail($id)
            ->delete();

        session()->flash('success', 'Blueprint berhasil dihapus.');
    }

    public function render()
    {
        $blueprints = QuestionBlueprint::query()
            ->where('assignment_id', $this->assignment->id)
            ->withCount('questions')
            ->withSum('questions', 'points')
            ->get();

        $totalWeight = (float) $blueprints->sum('weight_score');

        return view('livewire.teacher.question-blueprints-index', [
            'blueprints' => $blueprints,
            'totalWeight' => $totalWeight,
            'typeLabels' => self::TYPE_LABELS,
            'supportsScoringChoice' => self::supportsScoringModeChoice($this->question_type),
        ])->layoutData([
            'title' => 'Blueprint Soal — ' . ($this->assignment->subject?->name ?? ''),
            'breadcrumb' => 'Buat Soal / Blueprint',
        ]);
    }
}
