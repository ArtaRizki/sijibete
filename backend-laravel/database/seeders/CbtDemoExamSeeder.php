<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ExamPeriod;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionAssignment;
use App\Models\QuestionBank;
use App\Models\QuestionBlueprint;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class CbtDemoExamSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('npsn', '235432423')->first();
        if (! $school) {
            return;
        }

        $academicYear = AcademicYear::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->first();

        $subject = Subject::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('code', 'MTK')
            ->first();

        $classVIIA = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('grade_level', 'VII')
            ->where('name', 'A')
            ->first();

        $teacherSari = User::query()->where('email', 'guru@cbt.local')->first();

        if (! $academicYear || ! $subject || ! $classVIIA || ! $teacherSari) {
            return;
        }

        // Buat 1 gambar diagram soal kecil di storage/app/public/questions/diagram_segitiga.webp (via GD)
        $diagramRelPath = $this->ensureDemoDiagramImage();

        // 1. Periode Ujian Aktif
        $period = ExamPeriod::withoutGlobalScopes()->updateOrCreate(
            [
                'school_id' => $school->id,
                'academic_year_id' => $academicYear->id,
                'name' => 'Simulasi PAS Genap 2026',
            ],
            [
                'exam_type' => 'pas',
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDays(7)->toDateString(),
            ]
        );

        // 2. Bank Soal (10 Soal Lengkap 5 Tipe, Total 100 Poin)
        $bank = QuestionBank::withoutGlobalScopes()->updateOrCreate(
            [
                'school_id' => $school->id,
                'subject_id' => $subject->id,
                'grade_level' => 'VII',
                'title' => 'Bank Soal Simulasi Matematika VII (10 Soal)',
            ],
            [
                'created_by' => $teacherSari->id,
            ]
        );

        // 3. Penugasan Guru Sari Anggraini
        $assignment = QuestionAssignment::query()->updateOrCreate(
            [
                'exam_period_id' => $period->id,
                'teacher_id' => $teacherSari->id,
                'subject_id' => $subject->id,
                'class_id' => $classVIIA->id,
            ],
            [
                'question_bank_id' => $bank->id,
            ]
        );

        // 4. 5 Blueprint (Total 10 Soal = 100 Poin)
        $bpPg = QuestionBlueprint::query()->updateOrCreate(
            ['assignment_id' => $assignment->id, 'question_type' => 'pg'],
            ['target_count' => 4, 'weight_score' => 40.00, 'scoring_mode' => 'exact']
        );
        $bpPgk = QuestionBlueprint::query()->updateOrCreate(
            ['assignment_id' => $assignment->id, 'question_type' => 'pg_kompleks'],
            ['target_count' => 2, 'weight_score' => 20.00, 'scoring_mode' => 'partial']
        );
        $bpBs = QuestionBlueprint::query()->updateOrCreate(
            ['assignment_id' => $assignment->id, 'question_type' => 'benar_salah'],
            ['target_count' => 2, 'weight_score' => 10.00, 'scoring_mode' => 'exact']
        );
        $bpMatch = QuestionBlueprint::query()->updateOrCreate(
            ['assignment_id' => $assignment->id, 'question_type' => 'menjodohkan'],
            ['target_count' => 1, 'weight_score' => 15.00, 'scoring_mode' => 'partial']
        );
        $bpEssay = QuestionBlueprint::query()->updateOrCreate(
            ['assignment_id' => $assignment->id, 'question_type' => 'essay'],
            ['target_count' => 1, 'weight_score' => 15.00, 'scoring_mode' => 'partial']
        );

        // Hanya isi 10 soal jika bank soal belum memiliki soal
        if (Question::query()->where('question_bank_id', $bank->id)->count() === 0) {
            $questions = [
                // 4 PG (4 x 10 = 40 poin)
                [
                    'blueprint_id' => $bpPg->id,
                    'question_type' => 'pg',
                    'question_text' => '<p>Hasil dari $\sqrt{144} + 3^2 - 5$ adalah ...</p>',
                    'options_json' => [
                        ['id' => 'A', 'text' => '14', 'image_url' => null],
                        ['id' => 'B', 'text' => '16', 'image_url' => null],
                        ['id' => 'C', 'text' => '18', 'image_url' => null],
                        ['id' => 'D', 'text' => '21', 'image_url' => null],
                    ],
                    'answer_key_json' => ['correct' => 'B'],
                    'points' => 10.00,
                ],
                [
                    'blueprint_id' => $bpPg->id,
                    'question_type' => 'pg',
                    'question_text' => '<p>Jika $3x - 7 = 14$, maka nilai $x$ yang memenuhi persamaan tersebut adalah ...</p>',
                    'options_json' => [
                        ['id' => 'A', 'text' => '$x = 5$', 'image_url' => null],
                        ['id' => 'B', 'text' => '$x = 6$', 'image_url' => null],
                        ['id' => 'C', 'text' => '$x = 7$', 'image_url' => null],
                        ['id' => 'D', 'text' => '$x = 8$', 'image_url' => null],
                    ],
                    'answer_key_json' => ['correct' => 'C'],
                    'points' => 10.00,
                ],
                [
                    'blueprint_id' => $bpPg->id,
                    'question_type' => 'pg',
                    'question_text' => '<p>Perhatikan gambar segitiga siku-siku berikut dengan alas $a = 6\text{ cm}$ dan tinggi $t = 8\text{ cm}$. Luas segitiga tersebut ($L = \frac{1}{2} \times a \times t$) adalah ...</p>'
                        . ($diagramRelPath ? "<p><img src=\"/storage/{$diagramRelPath}\" alt=\"Segitiga Siku-siku\" class=\"mt-2 max-h-48 rounded-xl border\" /></p>" : ''),
                    'options_json' => [
                        ['id' => 'A', 'text' => '$24\text{ cm}^2$', 'image_url' => null],
                        ['id' => 'B', 'text' => '$30\text{ cm}^2$', 'image_url' => null],
                        ['id' => 'C', 'text' => '$48\text{ cm}^2$', 'image_url' => null],
                        ['id' => 'D', 'text' => '$14\text{ cm}^2$', 'image_url' => null],
                    ],
                    'answer_key_json' => ['correct' => 'A'],
                    'points' => 10.00,
                ],
                [
                    'blueprint_id' => $bpPg->id,
                    'question_type' => 'pg',
                    'question_text' => '<p>Nilai dari pecahan $\frac{3}{4} + \frac{2}{8}$ adalah ...</p>',
                    'options_json' => [
                        ['id' => 'A', 'text' => '$\frac{5}{12}$', 'image_url' => null],
                        ['id' => 'B', 'text' => '$\frac{7}{8}$', 'image_url' => null],
                        ['id' => 'C', 'text' => '$1$', 'image_url' => null],
                        ['id' => 'D', 'text' => '$1\frac{1}{4}$', 'image_url' => null],
                    ],
                    'answer_key_json' => ['correct' => 'C'],
                    'points' => 10.00,
                ],
                // 2 PG Kompleks (2 x 10 = 20 poin)
                [
                    'blueprint_id' => $bpPgk->id,
                    'question_type' => 'pg_kompleks',
                    'question_text' => '<p>Pilih <strong>semua</strong> bilangan prima dari daftar berikut ini:</p>',
                    'options_json' => [
                        ['id' => 'A', 'text' => '2', 'image_url' => null],
                        ['id' => 'B', 'text' => '9', 'image_url' => null],
                        ['id' => 'C', 'text' => '13', 'image_url' => null],
                        ['id' => 'D', 'text' => '15', 'image_url' => null],
                    ],
                    'answer_key_json' => ['correct' => ['A', 'C']],
                    'points' => 10.00,
                ],
                [
                    'blueprint_id' => $bpPgk->id,
                    'question_type' => 'pg_kompleks',
                    'question_text' => '<p>Manakah bangun datar di bawah ini yang memiliki <strong>4 sisi sama panjang</strong>? (Pilih semua yang benar)</p>',
                    'options_json' => [
                        ['id' => 'A', 'text' => 'Persegi', 'image_url' => null],
                        ['id' => 'B', 'text' => 'Persegi Panjang', 'image_url' => null],
                        ['id' => 'C', 'text' => 'Belah Ketupat', 'image_url' => null],
                        ['id' => 'D', 'text' => 'Trapesium', 'image_url' => null],
                    ],
                    'answer_key_json' => ['correct' => ['A', 'C']],
                    'points' => 10.00,
                ],
                // 2 Benar-Salah (2 x 5 = 10 poin)
                [
                    'blueprint_id' => $bpBs->id,
                    'question_type' => 'benar_salah',
                    'question_text' => '<p>Jumlah besar ketiga sudut dalam pada setiap segitiga selalu sama dengan $180^\circ$.</p>',
                    'options_json' => [
                        ['id' => 'A', 'text' => 'Benar', 'image_url' => null],
                        ['id' => 'B', 'text' => 'Salah', 'image_url' => null],
                    ],
                    'answer_key_json' => ['correct' => 'A'],
                    'points' => 5.00,
                ],
                [
                    'blueprint_id' => $bpBs->id,
                    'question_type' => 'benar_salah',
                    'question_text' => '<p>Hasil perkalian dua bilangan negatif selalu menghasilkan bilangan negatif.</p>',
                    'options_json' => [
                        ['id' => 'A', 'text' => 'Benar', 'image_url' => null],
                        ['id' => 'B', 'text' => 'Salah', 'image_url' => null],
                    ],
                    'answer_key_json' => ['correct' => 'B'],
                    'points' => 5.00,
                ],
                // 1 Menjodohkan 4 Pasang (15 poin)
                [
                    'blueprint_id' => $bpMatch->id,
                    'question_type' => 'menjodohkan',
                    'question_text' => '<p>Pasangkan setiap rumus bangun datar di Kolom Kiri dengan nama bangun yang tepat di Kolom Kanan:</p>',
                    'options_json' => [
                        'left' => [
                            ['id' => 'L1', 'text' => 'Luas $= s \times s$', 'image_url' => null],
                            ['id' => 'L2', 'text' => 'Luas $= \pi r^2$', 'image_url' => null],
                            ['id' => 'L3', 'text' => 'Luas $= \frac{1}{2} \times a \times t$', 'image_url' => null],
                            ['id' => 'L4', 'text' => 'Keliling $= 2(p + l)$', 'image_url' => null],
                        ],
                        'right' => [
                            ['id' => 'R1', 'text' => 'Lingkaran', 'image_url' => null],
                            ['id' => 'R2', 'text' => 'Persegi', 'image_url' => null],
                            ['id' => 'R3', 'text' => 'Persegi Panjang', 'image_url' => null],
                            ['id' => 'R4', 'text' => 'Segitiga', 'image_url' => null],
                        ],
                    ],
                    'answer_key_json' => [
                        'pairs' => [
                            'L1' => 'R2',
                            'L2' => 'R1',
                            'L3' => 'R4',
                            'L4' => 'R3',
                        ],
                    ],
                    'points' => 15.00,
                ],
                // 1 Essay (15 poin)
                [
                    'blueprint_id' => $bpEssay->id,
                    'question_type' => 'essay',
                    'question_text' => '<p>Sebuah taman berbentuk persegi panjang memiliki panjang $15\text{ m}$ dan lebar $10\text{ m}$. Jelaskan langkah menghitung <strong>keliling</strong> dan <strong>luas</strong> taman tersebut!</p>',
                    'options_json' => null,
                    'answer_key_json' => [
                        'rubric' => 'Skor penuh (15): Menuliskan rumus dan hasil tepat Keliling = 2(15+10) = 50 m (7.5 poin) dan Luas = 15 x 10 = 150 m² (7.5 poin).',
                    ],
                    'points' => 15.00,
                ],
            ];

            foreach ($questions as $q) {
                Question::query()->create(array_merge($q, [
                    'question_bank_id' => $bank->id,
                    'is_active' => true,
                ]));
            }
        }

        // 5. Jadwal Ujian Real Durasi 10 Menit (10 Soal), Token Aktif 'CBT26X'
        ExamSchedule::query()->updateOrCreate(
            [
                'exam_period_id' => $period->id,
                'subject_id' => $subject->id,
                'class_id' => $classVIIA->id,
                'question_bank_id' => $bank->id,
            ],
            [
                'proctor_id' => $teacherSari->id,
                'exam_date' => today()->toDateString(),
                'start_time' => '00:00:00',
                'end_time' => '23:59:00',
                'duration_minutes' => 10,
                'passing_grade' => 75.00,
                'token' => 'CBT26X',
                'token_expires_at' => now()->addHours(24),
                'max_violations' => 3,
                'randomize_questions' => true,
                'randomize_options' => true,
                'status' => 'active',
            ]
        );
    }

    protected function ensureDemoDiagramImage(): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $relPath = 'questions/demo_segitiga.webp';
        if (Storage::disk('public')->exists($relPath)) {
            return $relPath;
        }

        $img = imagecreatetruecolor(420, 220);
        $bg = imagecolorallocate($img, 244, 247, 252);
        $navy = imagecolorallocate($img, 15, 41, 92);
        $blue = imagecolorallocate($img, 25, 118, 210);
        $fill = imagecolorallocate($img, 219, 234, 254);

        imagefilledrectangle($img, 0, 0, 420, 220, $bg);
        $pts = [80, 180, 320, 180, 80, 40];
        imagefilledpolygon($img, $pts, $fill);
        imagesetthickness($img, 3);
        imagepolygon($img, $pts, $navy);
        imagerectangle($img, 80, 160, 100, 180, $blue);
        imagestring($img, 4, 175, 188, 'a = 6 cm', $navy);
        imagestring($img, 4, 12, 105, 't = 8 cm', $navy);
        imagestring($img, 3, 210, 92, 'Segitiga Siku-siku', $blue);

        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($img, null, 85);
        } else {
            $relPath = 'questions/demo_segitiga.jpg';
            imagejpeg($img, null, 85);
        }
        $bytes = ob_get_clean();
        imagedestroy($img);

        Storage::disk('public')->put($relPath, (string) $bytes);

        return $relPath;
    }
}
