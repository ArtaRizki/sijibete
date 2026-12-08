<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\StudentExamController;
use App\Livewire\Admin\AcademicYearsIndex;
use App\Livewire\Admin\ClassesIndex;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\ExamPeriodDetail;
use App\Livewire\Admin\ExamPeriodsIndex;
use App\Livewire\Admin\QuestionOfficersIndex;
use App\Livewire\Admin\SubjectsIndex;
use App\Livewire\Admin\TeachersIndex;
use App\Livewire\Shared\ExamMonitoring;
use App\Livewire\SuperAdmin\Dashboard as SuperAdminDashboard;
use App\Livewire\SuperAdmin\ExamReportsOverview;
use App\Livewire\SuperAdmin\QuestionBanksOverview;
use App\Livewire\SuperAdmin\SchoolsIndex;
use App\Livewire\Teacher\Dashboard as TeacherDashboard;
use App\Livewire\Teacher\EssayGrading;
use App\Livewire\Teacher\HomeroomStudentsIndex;
use App\Livewire\Teacher\ProctorSchedulesIndex;
use App\Livewire\Teacher\QuestionAssignmentsIndex;
use App\Livewire\Teacher\QuestionBlueprintsIndex;
use App\Livewire\Teacher\QuestionEditor;
use App\Livewire\Teacher\StudentGradesIndex;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return app(LoginController::class)->redirectByRole(Auth::user());
    }

    return redirect()->route('login');
});

// Fallback penyajian file dari storage/app/public untuk shared hosting tanpa symlink (mis. InfinityFree)
Route::get('/storage/{path}', function (string $path) {
    $publicRoot = realpath(storage_path('app/public'));
    if ($publicRoot === false) {
        abort(404);
    }

    $normalizedPath = ltrim(str_replace('\\', '/', $path), '/');
    $fullPath = realpath($publicRoot . DIRECTORY_SEPARATOR . $normalizedPath);

    if (
        $fullPath === false
        || ! is_file($fullPath)
        || ! str_starts_with($fullPath, $publicRoot . DIRECTORY_SEPARATOR)
    ) {
        abort(404);
    }

    return response()->file($fullPath, [
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('path', '.*')->name('storage.fallback');

// Autentikasi
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Portal & Mesin Ujian Murid (Web)
Route::prefix('ujian')->name('student.exam.')->group(function (): void {
    Route::get('/masuk', [StudentExamController::class, 'showEntry'])->name('entry');
    Route::post('/masuk', [StudentExamController::class, 'join'])->name('join');
    Route::get('/kerjakan/{attempt}', [StudentExamController::class, 'showRunner'])->name('runner');
    Route::post('/kerjakan/{attempt}/save-answer', [StudentExamController::class, 'saveAnswer'])->name('save-answer');
    Route::post('/kerjakan/{attempt}/violation', [StudentExamController::class, 'recordViolation'])->name('violation');
    Route::post('/kerjakan/{attempt}/submit', [StudentExamController::class, 'submit'])->name('submit');
    Route::get('/selesai/{attempt}', [StudentExamController::class, 'showFinished'])->name('finished');
});

// Panel Super Admin (Admin CBT)
Route::prefix('super-admin')
    ->middleware(['auth', 'role:super_admin'])
    ->name('super-admin.')
    ->group(function (): void {
        Route::get('/dashboard', SuperAdminDashboard::class)->name('dashboard');
        Route::get('/schools', SchoolsIndex::class)->name('schools');
        Route::get('/soal', QuestionBanksOverview::class)->name('questions');
        Route::get('/laporan', ExamReportsOverview::class)->name('reports');
    });

// Panel Admin Sekolah
Route::prefix('admin')
    ->middleware(['auth', 'role:school_admin'])
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
        Route::get('/tahun-ajaran', AcademicYearsIndex::class)->name('academic-years');
        Route::get('/mata-pelajaran', SubjectsIndex::class)->name('subjects');
        Route::get('/data-guru', TeachersIndex::class)->name('teachers');
        Route::get('/data-kelas', ClassesIndex::class)->name('classes');
        Route::get('/data-murid', HomeroomStudentsIndex::class)->name('students');

        // Fase 3 & Fase 6 Penuh
        Route::get('/jadwal-ujian', ExamPeriodsIndex::class)->name('exam-schedules');
        Route::get('/jadwal-ujian/{period}', ExamPeriodDetail::class)->name('exam-schedules.detail');
        Route::get('/petugas-soal', QuestionOfficersIndex::class)->name('question-officers');
        Route::get('/monitoring', ExamMonitoring::class)->name('monitoring');
        Route::get('/nilai-murid', StudentGradesIndex::class)->name('grades');
    });

// Panel Guru & Wali Kelas
Route::prefix('guru')
    ->middleware(['auth', 'role:teacher'])
    ->name('guru.')
    ->group(function (): void {
        Route::get('/dashboard', TeacherDashboard::class)->name('dashboard');

        // Jadwal Mengawas, Monitoring & Koreksi Essay
        Route::get('/jadwal-ujian', ProctorSchedulesIndex::class)->name('exam-schedules');
        Route::get('/jadwal-ujian/{schedule}/detail', ExamMonitoring::class)->name('exam-schedules.detail');
        Route::get('/koreksi/{schedule}', EssayGrading::class)->name('essay-grading');
        Route::get('/koreksi/{schedule}/view', EssayGrading::class)->name('koreksi');

        // Buat Soal (5 Tipe)
        Route::get('/buat-soal', QuestionAssignmentsIndex::class)->name('questions');
        Route::get('/buat-soal/{assignment}', QuestionBlueprintsIndex::class)->name('questions.blueprints');
        Route::get('/buat-soal/{assignment}/{blueprint}', QuestionEditor::class)->name('questions.editor');

        // Wali Kelas & Manajemen Kelas/Murid
        Route::get('/walikelas/kelas', ClassesIndex::class)->name('walikelas.classes');
        Route::get('/walikelas/murid', HomeroomStudentsIndex::class)->name('walikelas.students');
        Route::get('/walikelas/nilai', StudentGradesIndex::class)->name('walikelas.grades');
    });
