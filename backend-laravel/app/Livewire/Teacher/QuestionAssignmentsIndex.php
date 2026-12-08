<?php

namespace App\Livewire\Teacher;

use App\Models\AcademicYear;
use App\Models\ExamPeriod;
use App\Models\ExamSchedule;
use App\Models\QuestionAssignment;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class QuestionAssignmentsIndex extends Component
{
    public bool $showCreateForm = false;
    public ?int $editingId = null;
    public ?int $confirmingDeleteId = null;
    public string $confirmingDeleteName = '';

    public string $exam_period_name = '';
    public string $subject_name = '';
    public string $class_grade = '';
    public string $title = '';
    public string $description = '';
    public string $instructions = '';

    public const EXAM_TYPE_OPTIONS = [
        'PSAS',
        'PSAT',
        'STS Ganjil',
        'STS Genap',
    ];

    public const SUBJECT_OPTIONS = [
        'Bahasa Indonesia',
        'Bahasa Jawa',
        'Bahasa Inggris',
        'Matematika',
        'IPAS',
        'Pendidikan Pancasila',
        'Seni Budaya',
        'PJOK',
        'PAI',
        'Bahasa Arab',
    ];

    public const CLASS_OPTIONS = [
        '1',
        '2',
        '3',
        '4',
        '5',
        '6',
    ];

    public function toggleForm(): void
    {
        if ($this->showCreateForm) {
            $this->resetForm();
        } else {
            $this->resetForm();
            $this->showCreateForm = true;
        }
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->exam_period_name = '';
        $this->subject_name = '';
        $this->class_grade = '';
        $this->title = '';
        $this->description = '';
        $this->instructions = '';
        $this->showCreateForm = false;
    }

    public function editAssignment(int $assignmentId): void
    {
        $assignment = QuestionAssignment::query()
            ->with(['examPeriod', 'subject', 'schoolClass', 'questionBank'])
            ->where('teacher_id', auth()->id())
            ->findOrFail($assignmentId);

        $this->resetValidation();
        $this->editingId = $assignment->id;
        $this->exam_period_name = (string) ($assignment->examPeriod?->name ?? '');
        $this->subject_name = (string) ($assignment->subject?->name ?? '');
        $this->class_grade = (string) ($assignment->schoolClass?->full_name ?: $assignment->schoolClass?->grade_level ?: '');
        $this->title = (string) ($assignment->questionBank?->title ?? '');
        $this->description = (string) ($assignment->questionBank?->description ?? '');
        $this->instructions = (string) ($assignment->questionBank?->instructions ?? '');
        $this->showCreateForm = true;
    }

    /**
     * Gabungkan opsi default dengan master data sekolah agar guru selalu melihat mapel, kelas, dan periode buatan admin.
     *
     * @return array{examTypes: array<int, string>, subjects: array<int, string>, classes: array<int, string>}
     */
    protected function getAvailableOptions(int $schoolId): array
    {
        $periodNames = ExamPeriod::query()
            ->where('school_id', $schoolId)
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $subjectNames = Subject::query()
            ->where('school_id', $schoolId)
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $classNames = SchoolClass::query()
            ->where('school_id', $schoolId)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get()
            ->map(fn (SchoolClass $c) => $c->full_name)
            ->all();

        $examTypes = array_values(array_unique(array_merge(
            self::EXAM_TYPE_OPTIONS,
            $periodNames,
            $this->editingId && $this->exam_period_name !== '' ? [$this->exam_period_name] : []
        )));

        $subjects = array_values(array_unique(array_merge(
            $subjectNames,
            self::SUBJECT_OPTIONS,
            $this->editingId && $this->subject_name !== '' ? [$this->subject_name] : []
        )));

        $classes = array_values(array_unique(array_merge(
            $classNames,
            self::CLASS_OPTIONS,
            $this->editingId && $this->class_grade !== '' ? [$this->class_grade] : []
        )));

        return [
            'examTypes' => $examTypes,
            'subjects' => $subjects,
            'classes' => $classes,
        ];
    }

    public function createAssignment(): void
    {
        $this->saveAssignment();
    }

    public function saveAssignment(): void
    {
        $user = auth()->user();
        $options = $this->getAvailableOptions((int) $user->school_id);

        $validated = $this->validate([
            'exam_period_name' => ['required', 'string', 'in:' . implode(',', $options['examTypes'])],
            'subject_name' => ['required', 'string', 'in:' . implode(',', $options['subjects'])],
            'class_grade' => ['required', 'string', 'in:' . implode(',', $options['classes'])],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ], [
            'exam_period_name.required' => 'Jenis ujian wajib dipilih.',
            'subject_name.required' => 'Mata pelajaran wajib dipilih.',
            'class_grade.required' => 'Kelas wajib dipilih.',
            'title.required' => 'Nama paket soal wajib diisi.',
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $academicYear = AcademicYear::query()
                ->where('school_id', $user->school_id)
                ->orderByDesc('is_active')
                ->first();

            if (! $academicYear) {
                $academicYear = AcademicYear::query()->create([
                    'school_id' => $user->school_id,
                    'name' => now()->year . '/' . (now()->year + 1),
                    'semester' => now()->month >= 7 ? 'ganjil' : 'genap',
                    'is_active' => true,
                ]);
            }

            $examTypeEnum = match ($validated['exam_period_name']) {
                'PSAS', 'PSAT' => 'pas',
                default => 'pts',
            };

            $examPeriod = ExamPeriod::query()->firstOrCreate(
                [
                    'school_id' => $user->school_id,
                    'name' => $validated['exam_period_name'],
                ],
                [
                    'academic_year_id' => $academicYear->id,
                    'exam_type' => $examTypeEnum,
                    'start_date' => today(),
                    'end_date' => today()->addMonths(6),
                ]
            );

            $subjectCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['subject_name']), 0, 8));
            $subject = Subject::query()->firstOrCreate(
                [
                    'school_id' => $user->school_id,
                    'name' => $validated['subject_name'],
                ],
                [
                    'code' => $subjectCode ?: 'MAPEL',
                ]
            );

            $classLabel = trim($validated['class_grade']);
            $schoolClasses = SchoolClass::query()
                ->where('school_id', $user->school_id)
                ->get();

            $schoolClass = $schoolClasses->first(
                fn (SchoolClass $c): bool => mb_strtolower($c->full_name) === mb_strtolower($classLabel)
            ) ?? $schoolClasses->first(
                fn (SchoolClass $c): bool => mb_strtolower($c->grade_level) === mb_strtolower($classLabel)
            );

            if (! $schoolClass) {
                $parts = preg_split('/\s+/', $classLabel, 2) ?: [$classLabel];
                $schoolClass = SchoolClass::query()->create([
                    'school_id' => $user->school_id,
                    'academic_year_id' => $academicYear->id,
                    'grade_level' => $parts[0],
                    'name' => $parts[1] ?? null,
                    'homeroom_teacher_id' => $user->id,
                ]);
            }

            $cleanDesc = trim((string) ($validated['description'] ?? '')) ?: null;
            $cleanInstr = trim((string) ($validated['instructions'] ?? '')) ?: null;

            if ($this->editingId) {
                $assignment = QuestionAssignment::query()
                    ->with('questionBank')
                    ->where('teacher_id', $user->id)
                    ->findOrFail($this->editingId);

                $assignment->update([
                    'exam_period_id' => $examPeriod->id,
                    'subject_id' => $subject->id,
                    'class_id' => $schoolClass->id,
                ]);

                if ($assignment->questionBank) {
                    $assignment->questionBank->update([
                        'subject_id' => $subject->id,
                        'grade_level' => $schoolClass->grade_level,
                        'title' => trim($validated['title']),
                        'description' => $cleanDesc,
                        'instructions' => $cleanInstr,
                    ]);
                }

                session()->flash('success', 'Paket soal berhasil diperbarui.');
            } else {
                $questionBank = QuestionBank::query()->create([
                    'school_id' => $user->school_id,
                    'subject_id' => $subject->id,
                    'grade_level' => $schoolClass->grade_level,
                    'title' => trim($validated['title']),
                    'description' => $cleanDesc,
                    'instructions' => $cleanInstr,
                    'created_by' => $user->id,
                ]);

                $assignment = QuestionAssignment::query()->firstOrCreate(
                    [
                        'exam_period_id' => $examPeriod->id,
                        'subject_id' => $subject->id,
                        'class_id' => $schoolClass->id,
                    ],
                    [
                        'question_bank_id' => $questionBank->id,
                        'teacher_id' => $user->id,
                    ]
                );

                if ((int) $assignment->teacher_id !== (int) $user->id) {
                    $assignment->update(['teacher_id' => $user->id]);
                }

                if ($assignment->question_bank_id !== $questionBank->id && $assignment->questionBank) {
                    $assignment->questionBank->update([
                        'title' => trim($validated['title']),
                        'description' => $cleanDesc,
                        'instructions' => $cleanInstr,
                    ]);
                    $questionBank->delete();
                }

                session()->flash('success', 'Paket soal baru berhasil dibuat. Silakan kelola blueprint dan butir soalnya.');
            }
        });

        $this->resetForm();
    }

    public function confirmDelete(int $assignmentId): void
    {
        $assignment = QuestionAssignment::query()
            ->with(['questionBank', 'subject', 'schoolClass'])
            ->where('teacher_id', auth()->id())
            ->findOrFail($assignmentId);

        $this->confirmingDeleteId = $assignment->id;
        $this->confirmingDeleteName = ($assignment->questionBank?->title ?? $assignment->subject?->name ?? 'Paket Soal')
            . ' (' . ($assignment->subject?->name ?? '-') . ' - Kelas ' . ($assignment->schoolClass?->full_name ?? '-') . ')';
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
        $this->confirmingDeleteName = '';
    }

    public function deleteAssignment(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        $user = auth()->user();

        DB::transaction(function () use ($user): void {
            $assignment = QuestionAssignment::query()
                ->where('teacher_id', $user->id)
                ->findOrFail($this->confirmingDeleteId);

            $bankId = $assignment->question_bank_id;

            if ((int) $this->editingId === (int) $assignment->id) {
                $this->resetForm();
            }

            $assignment->delete();

            if ($bankId) {
                $stillUsedByAssignment = QuestionAssignment::query()
                    ->where('question_bank_id', $bankId)
                    ->exists();
                $stillUsedBySchedule = ExamSchedule::query()
                    ->where('question_bank_id', $bankId)
                    ->exists();

                if (! $stillUsedByAssignment && ! $stillUsedBySchedule) {
                    QuestionBank::query()->whereKey($bankId)->delete();
                }
            }
        });

        $this->cancelDelete();
        session()->flash('success', 'Paket soal berhasil dihapus (Soft Delete).');
    }

    public function render()
    {
        $user = auth()->user();

        $assignments = QuestionAssignment::query()
            ->with(['examPeriod', 'subject', 'schoolClass', 'questionBank'])
            ->withCount('blueprints')
            ->where('teacher_id', $user->id)
            ->whereHas('examPeriod', fn ($q) => $q->whereDate('end_date', '>=', today()))
            ->latest()
            ->get();

        $options = $this->getAvailableOptions((int) $user->school_id);

        return view('livewire.teacher.question-assignments-index', [
            'assignments' => $assignments,
            'examTypeOptions' => $options['examTypes'],
            'subjectOptions' => $options['subjects'],
            'classOptions' => $options['classes'],
        ])->layoutData([
            'title' => 'Buat Soal — Penugasan Saya',
            'breadcrumb' => 'Buat Soal',
        ]);
    }
}
