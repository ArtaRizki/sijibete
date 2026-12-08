<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use App\Services\ExamSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentExamController extends Controller
{
    public function __construct(
        protected ExamSessionService $examSessionService,
    ) {}

    public function showEntry(): View
    {
        return view('student.exam-entry');
    }

    public function join(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nisn' => ['required', 'string', 'max:30'],
            'token' => ['required', 'string', 'size:6'],
            'device_fingerprint' => ['required', 'string', 'max:120'],
        ], [
            'nisn.required' => 'Nomor Absen wajib diisi.',
            'token.required' => 'Token ujian 6 karakter wajib diisi.',
            'token.size' => 'Token ujian harus terdiri dari tepat 6 karakter.',
        ]);

        try {
            $attempt = $this->examSessionService->joinExam(
                $data['nisn'],
                $data['token'],
                $data['device_fingerprint']
            );
        } catch (ValidationException $e) {
            return back()->withInput($request->only('nisn', 'token'))->withErrors($e->errors());
        }

        $sessions = $request->session()->get('student_exam_sessions', []);
        $sessions[$attempt->id] = $attempt->active_session_token;
        $request->session()->put('student_exam_sessions', $sessions);

        return redirect()->route('student.exam.runner', $attempt->id);
    }

    public function showRunner(Request $request, ExamAttempt $attempt): View|RedirectResponse
    {
        if (! $this->verifySession($request, $attempt)) {
            return redirect()->route('student.exam.entry')
                ->withErrors(['token' => 'Sesi ujian tidak valid atau telah berakhir. Silakan masuk ulang dengan Nomor Absen dan Token.']);
        }

        if ($attempt->status !== 'in_progress') {
            return redirect()->route('student.exam.finished', $attempt->id);
        }

        if ($attempt->expires_at->isPast()) {
            $this->examSessionService->submitExam($attempt, true);

            return redirect()->route('student.exam.finished', $attempt->id);
        }

        $attempt->load(['student', 'examSchedule.subject', 'examSchedule.schoolClass', 'examSchedule.questionBank', 'answers']);
        $questions = $this->examSessionService->getAttemptQuestions($attempt);

        $savedAnswers = $attempt->answers
            ->keyBy('question_id')
            ->map(fn ($ans) => $ans->answer_json)
            ->toArray();

        return view('student.exam-runner', [
            'attempt' => $attempt,
            'questions' => $questions,
            'savedAnswers' => $savedAnswers,
            'serverNowIso' => now()->toIso8601String(),
            'expiresAtIso' => $attempt->expires_at->toIso8601String(),
        ]);
    }

    public function saveAnswer(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if (! $this->verifySession($request, $attempt)) {
            return response()->json(['message' => 'Sesi tidak valid.'], 403);
        }

        $payload = $request->validate([
            'question_id' => ['required', 'integer'],
            'answer_json' => ['nullable', 'array'],
        ]);

        try {
            $this->examSessionService->saveAnswersBatch($attempt, [
                [
                    'question_id' => $payload['question_id'],
                    'answer_json' => $payload['answer_json'] ?? null,
                    'client_timestamp' => now()->toIso8601String(),
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Gagal menyimpan jawaban.',
                'force_redirect' => route('student.exam.finished', $attempt->id),
            ], 422);
        }

        return response()->json([
            'saved' => true,
            'server_now' => now()->toIso8601String(),
        ]);
    }

    public function recordViolation(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if (! $this->verifySession($request, $attempt)) {
            return response()->json(['message' => 'Sesi tidak valid.'], 403);
        }

        $payload = $request->validate([
            'violation_type' => ['required', 'in:tab_switch,window_blur,app_paused,split_screen'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $result = $this->examSessionService->recordViolation(
            $attempt,
            $payload['violation_type'],
            (int) ($payload['duration_seconds'] ?? 2)
        );

        return response()->json([
            ...$result,
            'redirect_url' => $result['is_force_submitted']
                ? route('student.exam.finished', $attempt->id)
                : null,
        ]);
    }

    public function submit(Request $request, ExamAttempt $attempt): RedirectResponse|JsonResponse
    {
        if (! $this->verifySession($request, $attempt)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi tidak valid.'], 403);
            }

            return redirect()->route('student.exam.entry');
        }

        $this->examSessionService->submitExam($attempt, false);

        if ($request->expectsJson()) {
            return response()->json([
                'submitted' => true,
                'redirect_url' => route('student.exam.finished', $attempt->id),
            ]);
        }

        return redirect()->route('student.exam.finished', $attempt->id);
    }

    public function showFinished(Request $request, ExamAttempt $attempt): View|RedirectResponse
    {
        if (! $this->verifySession($request, $attempt)) {
            return redirect()->route('student.exam.entry');
        }

        if ($attempt->status === 'in_progress' && $attempt->expires_at->isFuture()) {
            return redirect()->route('student.exam.runner', $attempt->id);
        }

        $attempt->load(['student', 'examSchedule.subject', 'examSchedule.schoolClass', 'examSchedule.questionBank', 'answers']);

        $totalQuestions = count((array) $attempt->question_order_json);
        $answeredCount = $attempt->answers->filter(fn ($ans) => $ans->isEffectivelyAnswered())->count();

        return view('student.exam-finished', [
            'attempt' => $attempt,
            'totalQuestions' => $totalQuestions,
            'answeredCount' => $answeredCount,
        ]);
    }

    protected function verifySession(Request $request, ExamAttempt $attempt): bool
    {
        $sessions = $request->session()->get('student_exam_sessions', []);

        return isset($sessions[$attempt->id])
            && hash_equals((string) $attempt->active_session_token, (string) $sessions[$attempt->id]);
    }
}
