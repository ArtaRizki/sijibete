<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\Student;
use App\Services\ExamSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamApiController extends Controller
{
    public function __construct(
        protected ExamSessionService $examSessionService,
    ) {}

    /**
     * Ping koneksi server lokal/LAN dari aplikasi Flutter.
     */
    public function ping(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'app' => config('app.name', 'CBT Sekolah'),
            'server_now' => now()->toIso8601String(),
        ]);
    }

    /**
     * Murid masuk sesi ujian menggunakan NISN, Token 6 karakter, dan Device Fingerprint.
     */
    public function join(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nisn' => ['required', 'string', 'max:30'],
            'token' => ['required', 'string', 'size:6'],
            'device_fingerprint' => ['required', 'string', 'max:120'],
        ]);

        $attempt = $this->examSessionService->joinExam(
            $validated['nisn'],
            $validated['token'],
            $validated['device_fingerprint']
        );

        $attempt->load(['student', 'examSchedule.subject', 'examSchedule.schoolClass', 'examSchedule.questionBank']);
        $student = $attempt->student;

        // Buat token Sanctum khusus sesi ujian murid
        $accessToken = $student->createToken(
            'cbt-attempt-' . $attempt->id,
            ['attempt:' . $attempt->id]
        )->plainTextToken;

        return response()->json([
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'attempt' => [
                'id' => $attempt->id,
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'expires_at' => $attempt->expires_at?->toIso8601String(),
                'server_now' => now()->toIso8601String(),
                'remaining_seconds' => max(0, (int) now()->diffInSeconds($attempt->expires_at, false)),
                'violation_count' => (int) $attempt->violation_count,
                'max_violations' => (int) ($attempt->examSchedule?->max_violations ?? 3),
            ],
            'student' => [
                'id' => $student->id,
                'nisn' => $student->nisn,
                'name' => $student->name,
            ],
            'schedule' => [
                'id' => $attempt->examSchedule?->id,
                'subject' => $attempt->examSchedule?->subject?->name,
                'class_name' => $attempt->examSchedule?->schoolClass?->full_name,
                'duration_minutes' => (int) ($attempt->examSchedule?->duration_minutes ?? 0),
                'token' => $attempt->examSchedule?->token,
                'description' => $attempt->examSchedule?->questionBank?->description,
                'instructions' => $attempt->examSchedule?->questionBank?->instructions,
            ],
        ]);
    }

    /**
     * Ambil daftar soal terurut (TANPA answer_key_json, URL media dinamis, opsi teracak deterministik) + jawaban tersimpan.
     */
    public function questions(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);

        $questions = $this->examSessionService->getAttemptQuestions(
            $attempt,
            $request->getSchemeAndHttpHost()
        );

        $savedAnswers = $attempt->answers()
            ->get(['question_id', 'answer_json', 'answered_at'])
            ->keyBy('question_id')
            ->map(fn ($ans) => [
                'question_id' => $ans->question_id,
                'answer_json' => $ans->answer_json,
                'answered_at' => $ans->answered_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'attempt_id' => $attempt->id,
            'status' => $attempt->status,
            'server_now' => now()->toIso8601String(),
            'expires_at' => $attempt->expires_at?->toIso8601String(),
            'questions' => $questions,
            'saved_answers' => $savedAnswers,
        ]);
    }

    /**
     * Simpan jawaban satuan atau batch sync untuk offline queue Flutter.
     */
    public function saveAnswers(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);

        if ($request->has('answers')) {
            $validated = $request->validate([
                'answers' => ['required', 'array', 'min:1'],
                'answers.*.question_id' => ['required', 'integer'],
                'answers.*.answer_json' => ['nullable', 'array'],
                'answers.*.client_timestamp' => ['nullable', 'date'],
            ]);
            $batch = $validated['answers'];
        } else {
            $validated = $request->validate([
                'question_id' => ['required', 'integer'],
                'answer_json' => ['nullable', 'array'],
                'client_timestamp' => ['nullable', 'date'],
            ]);
            $batch = [$validated];
        }

        $savedCount = $this->examSessionService->saveAnswersBatch($attempt, $batch);

        return response()->json([
            'saved_count' => $savedCount,
            'server_now' => now()->toIso8601String(),
        ]);
    }

    /**
     * Catat pelanggaran anti-contek dari aplikasi mobile/web.
     */
    public function recordViolation(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);

        $validated = $request->validate([
            'violation_type' => ['required', 'in:tab_switch,window_blur,app_paused,split_screen'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $result = $this->examSessionService->recordViolation(
            $attempt,
            $validated['violation_type'],
            (int) ($validated['duration_seconds'] ?? 0)
        );

        return response()->json($result);
    }

    /**
     * Kumpulkan ujian (tanpa membocorkan kunci jawaban).
     */
    public function submit(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);

        $submitted = $this->examSessionService->submitExam($attempt, false);

        return response()->json([
            'attempt_id' => $submitted->id,
            'status' => $submitted->status,
            'submitted_at' => $submitted->submitted_at?->toIso8601String(),
            'answered_count' => $submitted->answers()->get()->filter(fn ($a) => $a->isEffectivelyAnswered())->count(),
            'total_questions' => count((array) $submitted->question_order_json),
        ]);
    }

    protected function authorizeAttempt(Request $request, ExamAttempt $attempt): void
    {
        $user = $request->user();

        if (! ($user instanceof Student) || (int) $user->id !== (int) $attempt->student_id) {
            abort(403, 'Akses ditolak untuk sesi ujian ini.');
        }
    }
}
