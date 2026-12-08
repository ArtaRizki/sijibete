<?php

namespace App\Livewire\Teacher;

use App\Models\AcademicYear;
use App\Models\ExamPeriod;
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

    public function createAssignment(): void
    {
        $user = auth()->user();

        $validated = $this->validate([
            'exam_period_name' => ['required', 'string', 'in:' . implode(',', self::EXAM_TYPE_OPTIONS)],
            'subject_name' => ['required', 'string', 'in:' . implode(',', self::SUBJECT_OPTIONS)],
            'class_grade' => ['required', 'string', 'in:' . implode(',', self::CLASS_OPTIONS)],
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

            $schoolClass = SchoolClass::query()
                ->where('school_id', $user->school_id)
                ->where('grade_level', $validated['class_grade'])
                ->first();

            if (! $schoolClass) {
                $schoolClass = SchoolClass::query()->create([
                    'school_id' => $user->school_id,
                    'academic_year_id' => $academicYear->id,
                    'grade_level' => $validated['class_grade'],
                    'name' => null,
                    'homeroom_teacher_id' => $user->id,
                ]);
            }

            $questionBank = QuestionBank::query()->create([
                'school_id' => $user->school_id,
                'subject_id' => $subject->id,
                'grade_level' => $validated['class_grade'],
                'title' => trim($validated['title']),
                'description' => trim((string) ($validated['description'] ?? '')) ?: null,
                'instructions' => trim((string) ($validated['instructions'] ?? '')) ?: null,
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
                    'description' => trim((string) ($validated['description'] ?? '')) ?: null,
                    'instructions' => trim((string) ($validated['instructions'] ?? '')) ?: null,
                ]);
                $questionBank->delete();
            }
        });

        $this->reset(['exam_period_name', 'subject_name', 'class_grade', 'title', 'description', 'instructions', 'showCreateForm']);
        session()->flash('success', 'Paket soal baru berhasil dibuat. Silakan kelola blueprint dan butir soalnya.');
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

        return view('livewire.teacher.question-assignments-index', [
            'assignments' => $assignments,
            'examTypeOptions' => self::EXAM_TYPE_OPTIONS,
            'subjectOptions' => self::SUBJECT_OPTIONS,
            'classOptions' => self::CLASS_OPTIONS,
        ])->layoutData([
            'title' => 'Buat Soal — Penugasan Saya',
            'breadcrumb' => 'Buat Soal',
        ]);
    }
}
