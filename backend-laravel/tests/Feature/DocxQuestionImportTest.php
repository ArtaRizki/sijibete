<?php

namespace Tests\Feature;

use App\Livewire\Teacher\QuestionEditor;
use App\Models\AcademicYear;
use App\Models\ExamPeriod;
use App\Models\Question;
use App\Models\QuestionAssignment;
use App\Models\QuestionBank;
use App\Models\QuestionBlueprint;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Services\DocxQuestionImporterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class DocxQuestionImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_import_pg_questions_from_docx_into_question_editor(): void
    {
        $school = School::query()->create(['name' => 'SD Test', 'npsn' => '11223344', 'address' => 'Jl. A']);
        $year = AcademicYear::query()->create(['school_id' => $school->id, 'name' => '2026/2027', 'semester' => 'ganjil', 'is_active' => true]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'is_active' => true]);
        $period = ExamPeriod::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'PSAS', 'exam_type' => 'pas', 'start_date' => today(), 'end_date' => today()->addDay()]);
        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'BIN', 'name' => 'Bahasa Indonesia']);
        $class = SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '4', 'name' => null]);
        $bank = QuestionBank::query()->create(['school_id' => $school->id, 'subject_id' => $subject->id, 'grade_level' => '4', 'title' => 'Bank BIN', 'created_by' => $teacher->id]);

        $assignment = QuestionAssignment::query()->create([
            'exam_period_id' => $period->id,
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'question_bank_id' => $bank->id,
        ]);

        $blueprint = QuestionBlueprint::query()->create([
            'assignment_id' => $assignment->id,
            'question_type' => 'pg',
            'target_count' => 2,
            'weight_score' => 20,
            'scoring_mode' => 'exact',
        ]);

        $samplePath = app(DocxQuestionImporterService::class)->generateSampleDocx('pg');
        $uploadedDocx = UploadedFile::fake()->createWithContent(
            'soal-pg.docx',
            (string) file_get_contents($samplePath)
        );

        $this->actingAs($teacher);

        Livewire::test(QuestionEditor::class, ['assignment' => $assignment, 'blueprint' => $blueprint])
            ->call('toggleDocxImport')
            ->set('docxFile', $uploadedDocx)
            ->call('previewDocx')
            ->assertHasNoErrors()
            ->assertCount('parsedDocxQuestions', 2)
            ->call('importParsedDocxQuestions')
            ->assertHasNoErrors();

        @unlink($samplePath);

        $questions = Question::query()->where('blueprint_id', $blueprint->id)->orderBy('id')->get();
        $this->assertCount(2, $questions);
        $this->assertStringContainsString('Ibu kota negara Indonesia', $questions[0]->question_text);
        $this->assertSame(['correct' => 'C'], $questions[0]->answer_key_json);
        $this->assertSame(['correct' => 'B'], $questions[1]->answer_key_json);
    }

    public function test_docx_import_extracts_embedded_images_and_supports_editing_in_preview(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $school = School::query()->create(['name' => 'SD Gambar', 'npsn' => '55667788', 'address' => 'Jl. B']);
        $year = AcademicYear::query()->create(['school_id' => $school->id, 'name' => '2026/2027', 'semester' => 'ganjil', 'is_active' => true]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'is_active' => true]);
        $period = ExamPeriod::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'PSAS', 'exam_type' => 'pas', 'start_date' => today(), 'end_date' => today()->addDay()]);
        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'SBK', 'name' => 'Seni Budaya']);
        $class = SchoolClass::query()->create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'grade_level' => '4', 'name' => null]);
        $bank = QuestionBank::query()->create(['school_id' => $school->id, 'subject_id' => $subject->id, 'grade_level' => '4', 'title' => 'Bank SBK', 'created_by' => $teacher->id]);

        $assignment = QuestionAssignment::query()->create([
            'exam_period_id' => $period->id,
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'question_bank_id' => $bank->id,
        ]);

        $blueprint = QuestionBlueprint::query()->create([
            'assignment_id' => $assignment->id,
            'question_type' => 'pg',
            'target_count' => 1,
            'weight_score' => 10,
            'scoring_mode' => 'exact',
        ]);

        // Buat gambar PNG 10x10 valid & masukkan ke file .docx
        $img = imagecreatetruecolor(10, 10);
        ob_start();
        imagepng($img);
        $pngBinary = (string) ob_get_clean();
        imagedestroy($img);

        $docxPath = tempnam(sys_get_temp_dir(), 'cbt_img_docx_') . '.docx';
        $zip = new \ZipArchive();
        $zip->open($docxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rIdImg1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image1.png"/></Relationships>');
        $zip->addFromString('word/media/image1.png', $pngBinary);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><w:body><w:p><w:r><w:t>1. Perhatikan gambar berikut!</w:t></w:r></w:p><w:p><w:r><w:drawing><a:blip r:embed="rIdImg1"/></w:drawing></w:r></w:p><w:p><w:r><w:t>A. Lingkaran</w:t></w:r></w:p><w:p><w:r><w:t>B. Persegi</w:t></w:r></w:p><w:p><w:r><w:t>Kunci: B</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        $uploadedDocx = UploadedFile::fake()->createWithContent('soal-gambar.docx', (string) file_get_contents($docxPath));
        @unlink($docxPath);

        $this->actingAs($teacher);

        Livewire::test(QuestionEditor::class, ['assignment' => $assignment, 'blueprint' => $blueprint])
            ->call('toggleDocxImport')
            ->set('docxFile', $uploadedDocx)
            ->call('previewDocx')
            ->assertHasNoErrors()
            ->set('parsedDocxQuestions.0.question_text', 'Perhatikan gambar alat musik berikut!')
            ->set('parsedDocxQuestions.0.options.0.text', 'Angklung')
            ->call('importParsedDocxQuestions')
            ->assertHasNoErrors();

        $saved = Question::query()->where('blueprint_id', $blueprint->id)->firstOrFail();
        $this->assertStringContainsString('Perhatikan gambar alat musik berikut!', $saved->question_text);
        $this->assertStringContainsString('/storage/questions/', $saved->question_text);
        $this->assertSame('Angklung', $saved->options_json[0]['text']);
        $this->assertSame(['correct' => 'B'], $saved->answer_key_json);
    }
}
