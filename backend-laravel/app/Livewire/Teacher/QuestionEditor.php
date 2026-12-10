<?php

namespace App\Livewire\Teacher;

use App\Models\Question;
use App\Models\QuestionAssignment;
use App\Models\QuestionBlueprint;
use App\Services\DocxQuestionImporterService;
use App\Services\ImageUploadService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.panel')]
class QuestionEditor extends Component
{
    use WithFileUploads;

    public QuestionAssignment $assignment;
    public QuestionBlueprint $blueprint;

    public ?int $editingQuestionId = null;
    public string $question_text = '';
    public $question_image = null;
    public ?string $existing_question_image = null;
    public string $points = '10';

    // PG, Benar-Salah, PG Kompleks
    public array $options = [];
    public array $optionImages = [];
    public string $correctSingle = 'A';
    public array $correctMultiple = [];

    // Menjodohkan
    public array $leftItems = [];
    public array $rightItems = [];
    public array $matchingPairs = [];

    // Essay
    public string $essayExactAnswer = '';
    public string $essayRubric = '';

    // Preview Modal
    public bool $showPreviewModal = false;

    // Import DOCX Instan
    public bool $showDocxImport = false;
    public $docxFile = null;
    public array $parsedDocxQuestions = [];

    public function mount(QuestionAssignment $assignment, QuestionBlueprint $blueprint): void
    {
        if ((int) $assignment->teacher_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke penugasan soal ini.');
        }

        if ((int) $blueprint->assignment_id !== (int) $assignment->id) {
            abort(404);
        }

        $this->assignment = $assignment->load(['subject', 'schoolClass', 'questionBank', 'examPeriod']);
        $this->blueprint = $blueprint;
        $this->resetEditorForm(false);
    }

    public function resetEditorForm(bool $syncClient = true): void
    {
        $this->resetValidation();
        $this->editingQuestionId = null;
        $this->question_text = '';
        $this->question_image = null;
        $this->existing_question_image = null;
        $this->optionImages = [];

        $defaultPoints = $this->blueprint->target_count > 0
            ? round((float) $this->blueprint->weight_score / $this->blueprint->target_count, 2)
            : 10;
        $this->points = rtrim(rtrim((string) $defaultPoints, '0'), '.');

        if ($this->blueprint->question_type === 'benar_salah') {
            $this->options = [
                ['id' => 'A', 'text' => 'Benar', 'image_url' => null],
                ['id' => 'B', 'text' => 'Salah', 'image_url' => null],
            ];
            $this->correctSingle = 'A';
        } elseif (in_array($this->blueprint->question_type, ['pg', 'pg_kompleks'], true)) {
            $this->options = [
                ['id' => 'A', 'text' => '', 'image_url' => null],
                ['id' => 'B', 'text' => '', 'image_url' => null],
                ['id' => 'C', 'text' => '', 'image_url' => null],
                ['id' => 'D', 'text' => '', 'image_url' => null],
            ];
            $this->correctSingle = 'A';
            $this->correctMultiple = [];
        } elseif ($this->blueprint->question_type === 'menjodohkan') {
            $this->leftItems = [
                ['id' => 'L1', 'text' => '', 'image_url' => null],
                ['id' => 'L2', 'text' => '', 'image_url' => null],
                ['id' => 'L3', 'text' => '', 'image_url' => null],
            ];
            $this->rightItems = [
                ['id' => 'R1', 'text' => '', 'image_url' => null],
                ['id' => 'R2', 'text' => '', 'image_url' => null],
                ['id' => 'R3', 'text' => '', 'image_url' => null],
            ];
            $this->matchingPairs = ['L1' => 'R1', 'L2' => 'R2', 'L3' => 'R3'];
        } else {
            $this->options = [];
            $this->essayExactAnswer = '';
            $this->essayRubric = '';
        }

        if ($syncClient) {
            $this->dispatch('question-editor-sync', html: $this->question_text);
        }
    }

    public function addOption(): void
    {
        $nextLetter = chr(65 + count($this->options));
        $this->options[] = ['id' => $nextLetter, 'text' => '', 'image_url' => null];
    }

    public function removeOption(int $index): void
    {
        if (count($this->options) <= 2) {
            return;
        }
        unset($this->options[$index]);
        $this->options = array_values($this->options);
    }

    public function clearQuestionImage(): void
    {
        $this->question_image = null;
        $this->existing_question_image = null;
    }

    public function removeOptionImage(int $index): void
    {
        unset($this->optionImages[$index]);
        if (isset($this->options[$index])) {
            $this->options[$index]['image_url'] = null;
        }
    }

    public function addMatchingRow(): void
    {
        $nextIdx = count($this->leftItems) + 1;
        $lId = 'L' . $nextIdx;
        $rId = 'R' . $nextIdx;
        $this->leftItems[] = ['id' => $lId, 'text' => '', 'image_url' => null];
        $this->rightItems[] = ['id' => $rId, 'text' => '', 'image_url' => null];
        $this->matchingPairs[$lId] = $rId;
    }

    public function removeMatchingRow(int $index): void
    {
        if (count($this->leftItems) <= 2) {
            return;
        }
        $removedLeftId = $this->leftItems[$index]['id'] ?? null;
        unset($this->leftItems[$index], $this->rightItems[$index]);
        if ($removedLeftId) {
            unset($this->matchingPairs[$removedLeftId]);
        }
        $this->leftItems = array_values($this->leftItems);
        $this->rightItems = array_values($this->rightItems);
    }

    public function openPreview(): void
    {
        $this->showPreviewModal = true;
    }

    public function closePreview(): void
    {
        $this->showPreviewModal = false;
    }

    public function toggleDocxImport(): void
    {
        $this->resetValidation();
        $this->showDocxImport = ! $this->showDocxImport;
        if (! $this->showDocxImport) {
            $this->docxFile = null;
            $this->parsedDocxQuestions = [];
        }
    }

    public function downloadSampleDocx(DocxQuestionImporterService $importer)
    {
        $path = $importer->generateSampleDocx($this->blueprint->question_type);
        $fileName = 'contoh-soal-' . $this->blueprint->question_type . '.docx';

        return response()->download($path, $fileName)->deleteFileAfterSend(true);
    }

    public function previewDocx(DocxQuestionImporterService $importer): void
    {
        $this->validate([
            'docxFile' => ['required', 'file', 'mimes:docx', 'max:10240'],
        ], [
            'docxFile.required' => 'Pilih file Word (.docx) terlebih dahulu.',
            'docxFile.mimes' => 'File harus berformat .docx (Microsoft Word).',
            'docxFile.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $defaultPoints = $this->blueprint->target_count > 0
            ? round((float) $this->blueprint->weight_score / $this->blueprint->target_count, 2)
            : 10.0;

        $parsed = $importer->parse(
            $this->docxFile->getRealPath(),
            $this->blueprint->question_type,
            $defaultPoints
        );

        if (empty($parsed)) {
            $this->addError('docxFile', 'Tidak ada soal yang terdeteksi. Pastikan soal diawali nomor (1., 2., dst) dan opsi A., B., C., D.');

            return;
        }

        $this->parsedDocxQuestions = $parsed;
    }

    public function removeParsedDocxQuestion(int $index): void
    {
        unset($this->parsedDocxQuestions[$index]);
        $this->parsedDocxQuestions = array_values($this->parsedDocxQuestions);
    }

    public function autoFitDocxPoints(): void
    {
        if (empty($this->parsedDocxQuestions)) {
            return;
        }

        $usedPoints = (float) Question::query()
            ->where('blueprint_id', $this->blueprint->id)
            ->sum('points');

        $remaining = max(0.1, (float) $this->blueprint->weight_score - $usedPoints);
        $count = count($this->parsedDocxQuestions);
        $perQuestion = round($remaining / $count, 2);

        foreach ($this->parsedDocxQuestions as $idx => $item) {
            $this->parsedDocxQuestions[$idx]['points'] = $perQuestion;
        }

        $this->resetErrorBag('docxImport');
    }

    public function importParsedDocxQuestions(): void
    {
        if (empty($this->parsedDocxQuestions)) {
            return;
        }

        $usedPoints = (float) Question::query()
            ->where('blueprint_id', $this->blueprint->id)
            ->sum('points');

        $incomingPoints = collect($this->parsedDocxQuestions)->sum(fn ($q) => (float) ($q['points'] ?? 0));
        $maxWeight = (float) $this->blueprint->weight_score;

        if (($usedPoints + $incomingPoints) > ($maxWeight + 0.01)) {
            $remaining = round(max(0, $maxWeight - $usedPoints), 2);
            $this->addError('docxImport', "Total poin ({$incomingPoints}) melebihi sisa bobot blueprint ({$remaining}). Kurangi poin per soal atau hapus sebagian soal sebelum menyimpan.");

            return;
        }

        $type = $this->blueprint->question_type;
        $bankId = $this->assignment->question_bank_id;

        DB::transaction(function () use ($type, $bankId): void {
            foreach ($this->parsedDocxQuestions as $item) {
                $optionsJson = null;
                $answerKeyJson = [];

                if (in_array($type, ['pg', 'pg_kompleks'], true)) {
                    $optionsJson = array_values(array_map(fn ($opt) => [
                        'id' => $opt['id'],
                        'text' => trim((string) ($opt['text'] ?? '')),
                        'image_url' => $opt['image_url'] ?? null,
                    ], (array) ($item['options'] ?? [])));

                    if ($type === 'pg_kompleks') {
                        $selected = array_values(array_unique(array_filter((array) ($item['correct_multiple'] ?? []))));
                        $answerKeyJson = ['correct' => ! empty($selected) ? $selected : [$optionsJson[0]['id'] ?? 'A']];
                    } else {
                        $answerKeyJson = ['correct' => (string) ($item['correct_single'] ?? ($optionsJson[0]['id'] ?? 'A'))];
                    }
                } elseif ($type === 'essay') {
                    $exact = trim((string) ($item['essay_exact_answer'] ?? ''));
                    $answerKeyJson = [
                        'rubric' => trim((string) ($item['essay_rubric'] ?? '')),
                        'exact_answer' => $exact !== '' ? $exact : null,
                    ];
                }

                $html = '';
                $plainLines = preg_split("/\r\n|\n|\r/", trim((string) ($item['question_text'] ?? ''))) ?: [];
                foreach ($plainLines as $line) {
                    $line = trim($line);
                    if ($line !== '') {
                        $html .= '<p>' . e($line) . '</p>';
                    }
                }
                foreach ((array) ($item['question_images'] ?? []) as $imgPath) {
                    $html .= '<p><img src="/storage/' . e($imgPath) . '" alt="Gambar Soal" class="mt-2 max-h-72 rounded-xl border" data-relative-path="' . e($imgPath) . '" /></p>';
                }
                if ($html === '') {
                    $html = (string) ($item['question_html'] ?? '<p>-</p>');
                }

                Question::query()->create([
                    'question_bank_id' => $bankId,
                    'blueprint_id' => $this->blueprint->id,
                    'question_type' => $type,
                    'question_text' => $html,
                    'options_json' => $optionsJson,
                    'answer_key_json' => $answerKeyJson,
                    'points' => round((float) ($item['points'] ?? 10), 2),
                    'is_active' => true,
                ]);
            }
        });

        Cache::forget("exam_bank_{$bankId}_questions");

        $count = count($this->parsedDocxQuestions);
        $this->parsedDocxQuestions = [];
        $this->docxFile = null;
        $this->showDocxImport = false;

        session()->flash('success', "{$count} butir soal dari dokumen Word (.docx) berhasil diimpor secara instan.");
    }

    public function saveQuestion(ImageUploadService $imageService): void
    {
        $this->validate([
            'question_text' => ['required', 'string', 'min:3'],
            'points' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'question_image' => ['nullable', 'image', 'max:8192'],
            'optionImages.*' => ['nullable', 'image', 'max:8192'],
        ], [
            'question_text.required' => 'Pertanyaan soal wajib diisi.',
            'question_text.min' => 'Pertanyaan soal minimal 3 karakter.',
            'points.required' => 'Poin soal wajib diisi.',
        ]);

        $plainQuestion = trim(html_entity_decode(strip_tags($this->question_text, '<img>'), ENT_QUOTES, 'UTF-8'));
        if ($plainQuestion === '') {
            $this->addError('question_text', 'Pertanyaan soal wajib diisi.');

            return;
        }

        // Validasi total poin tidak melebihi bobot blueprint
        $usedPoints = (float) Question::query()
            ->where('blueprint_id', $this->blueprint->id)
            ->when($this->editingQuestionId, fn ($q) => $q->where('id', '!=', $this->editingQuestionId))
            ->sum('points');

        $newPoints = (float) $this->points;
        if (($usedPoints + $newPoints) > ((float) $this->blueprint->weight_score + 0.01)) {
            $remaining = round(max(0, (float) $this->blueprint->weight_score - $usedPoints), 2);
            $this->addError('points', "Total poin soal melebihi bobot blueprint ({$this->blueprint->weight_score}). Sisa poin: {$remaining}.");

            return;
        }

        $type = $this->blueprint->question_type;
        $optionsJson = null;
        $answerKeyJson = [];

        if (in_array($type, ['pg', 'benar_salah', 'pg_kompleks'], true)) {
            $cleanedOptions = [];
            foreach ($this->options as $idx => $opt) {
                $text = trim((string) ($opt['text'] ?? ''));
                $imgPath = $opt['image_url'] ?? null;

                if (isset($this->optionImages[$idx]) && $this->optionImages[$idx]) {
                    $imgPath = $imageService->storeQuestionImage($this->optionImages[$idx]);
                }

                if ($text === '' && ! $imgPath) {
                    $this->addError('options', "Opsi {$opt['id']} wajib diisi teks atau gambar.");

                    return;
                }

                $cleanedOptions[] = [
                    'id' => $opt['id'],
                    'text' => $text,
                    'image_url' => $imgPath,
                ];
            }
            $optionsJson = $cleanedOptions;

            if ($type === 'pg_kompleks') {
                $selected = array_values(array_filter($this->correctMultiple));
                if (count($selected) < 1) {
                    $this->addError('correctMultiple', 'Pilih minimal 1 kunci jawaban benar untuk PG Kompleks.');

                    return;
                }
                $answerKeyJson = ['correct' => $selected];
            } else {
                $answerKeyJson = ['correct' => $this->correctSingle];
            }
        } elseif ($type === 'menjodohkan') {
            $leftClean = [];
            $rightClean = [];
            foreach ($this->leftItems as $item) {
                if (trim((string) ($item['text'] ?? '')) === '') {
                    $this->addError('leftItems', 'Semua pernyataan kolom kiri wajib diisi.');

                    return;
                }
                $leftClean[] = [
                    'id' => $item['id'],
                    'text' => trim($item['text']),
                    'image_url' => $item['image_url'] ?? null,
                ];
            }
            foreach ($this->rightItems as $item) {
                if (trim((string) ($item['text'] ?? '')) === '') {
                    $this->addError('rightItems', 'Semua pilihan kolom kanan wajib diisi.');

                    return;
                }
                $rightClean[] = [
                    'id' => $item['id'],
                    'text' => trim($item['text']),
                    'image_url' => $item['image_url'] ?? null,
                ];
            }
            $optionsJson = ['left' => $leftClean, 'right' => $rightClean];

            $pairs = [];
            foreach ($leftClean as $lItem) {
                $rTarget = $this->matchingPairs[$lItem['id']] ?? null;
                if (! $rTarget) {
                    $this->addError('matchingPairs', "Pilih pasangan kunci untuk {$lItem['id']}.");

                    return;
                }
                $pairs[$lItem['id']] = $rTarget;
            }
            $answerKeyJson = ['pairs' => $pairs];
        } elseif ($type === 'essay') {
            if (trim($this->essayExactAnswer) === '' && trim($this->essayRubric) === '') {
                $this->addError('essayExactAnswer', 'Isi minimal Jawaban Benar (Auto-Koreksi) atau Rubrik penilaian guru.');

                return;
            }
            $optionsJson = null;
            $answerKeyJson = [
                'rubric' => trim($this->essayRubric),
                'exact_answer' => trim($this->essayExactAnswer) !== '' ? trim($this->essayExactAnswer) : null,
            ];
        }

        // Embed gambar soal utama sebagai tag <img> dengan path relatif jika diunggah
        $finalQuestionText = trim($this->question_text);
        if ($this->question_image) {
            $storedPath = $imageService->storeQuestionImage($this->question_image);
            $finalQuestionText .= "\n<p><img src=\"/storage/{$storedPath}\" alt=\"Gambar Soal\" class=\"mt-2 max-h-72 rounded-xl border\" data-relative-path=\"{$storedPath}\" /></p>";
        } elseif ($this->existing_question_image && ! str_contains($finalQuestionText, $this->existing_question_image)) {
            $finalQuestionText .= "\n<p><img src=\"/storage/{$this->existing_question_image}\" alt=\"Gambar Soal\" class=\"mt-2 max-h-72 rounded-xl border\" data-relative-path=\"{$this->existing_question_image}\" /></p>";
        }

        $payload = [
            'question_bank_id' => $this->assignment->question_bank_id,
            'blueprint_id' => $this->blueprint->id,
            'question_type' => $type,
            'question_text' => $finalQuestionText,
            'options_json' => $optionsJson,
            'answer_key_json' => $answerKeyJson,
            'points' => $newPoints,
            'is_active' => true,
        ];

        if ($this->editingQuestionId) {
            Question::query()
                ->where('blueprint_id', $this->blueprint->id)
                ->findOrFail($this->editingQuestionId)
                ->update($payload);
            session()->flash('success', 'Butir soal berhasil diperbarui.');
        } else {
            Question::query()->create($payload);
            session()->flash('success', 'Butir soal baru berhasil disimpan.');
        }

        // Bersihkan cache bank soal
        Cache::forget("exam_bank_{$this->assignment->question_bank_id}_questions");

        $this->resetEditorForm();
    }

    public function editQuestion(int $id): void
    {
        $q = Question::query()
            ->where('blueprint_id', $this->blueprint->id)
            ->findOrFail($id);

        $this->resetValidation();
        $this->editingQuestionId = $q->id;
        $this->question_text = $q->question_text;
        $this->points = rtrim(rtrim((string) $q->points, '0'), '.');
        $this->question_image = null;
        $this->optionImages = [];

        if (in_array($q->question_type, ['pg', 'benar_salah', 'pg_kompleks'], true)) {
            $this->options = $q->options_json ?? [];
            if ($q->question_type === 'pg_kompleks') {
                $this->correctMultiple = $q->answer_key_json['correct'] ?? [];
            } else {
                $this->correctSingle = (string) ($q->answer_key_json['correct'] ?? 'A');
            }
        } elseif ($q->question_type === 'menjodohkan') {
            $this->leftItems = $q->options_json['left'] ?? [];
            $this->rightItems = $q->options_json['right'] ?? [];
            $this->matchingPairs = $q->answer_key_json['pairs'] ?? [];
        } elseif ($q->question_type === 'essay') {
            $this->essayExactAnswer = (string) ($q->answer_key_json['exact_answer'] ?? '');
            $this->essayRubric = (string) ($q->answer_key_json['rubric'] ?? '');
        }

        $this->dispatch('question-editor-sync', html: $this->question_text);
    }

    public function deleteQuestion(int $id): void
    {
        Question::query()
            ->where('blueprint_id', $this->blueprint->id)
            ->findOrFail($id)
            ->delete();

        Cache::forget("exam_bank_{$this->assignment->question_bank_id}_questions");
        session()->flash('success', 'Butir soal berhasil dihapus.');
    }

    public function render()
    {
        $questions = Question::query()
            ->where('blueprint_id', $this->blueprint->id)
            ->orderBy('id')
            ->get();

        $usedPoints = (float) $questions->sum('points');

        return view('livewire.teacher.question-editor', [
            'questions' => $questions,
            'usedPoints' => $usedPoints,
            'typeLabel' => QuestionBlueprintsIndex::TYPE_LABELS[$this->blueprint->question_type] ?? $this->blueprint->question_type,
            'scoringLabel' => QuestionBlueprintsIndex::scoringModeLabel($this->blueprint->question_type, (string) $this->blueprint->scoring_mode),
        ])->layoutData([
            'title' => 'Editor Butir Soal',
            'breadcrumb' => 'Buat Soal / Blueprint / Editor',
        ]);
    }
}
