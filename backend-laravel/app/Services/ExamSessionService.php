<?php

namespace App\Services;

use App\Models\CheatLog;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\ExamScheduleOverride;
use App\Models\Question;
use App\Models\Student;
use App\Models\StudentAnswer;
use App\Models\StudentClassEnrollment;
use App\Notifications\ExamViolationForceSubmittedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExamSessionService
{
    public function __construct(
        protected GradingService $gradingService,
    ) {}

    /**
     * Validasi NISN + Token + Jadwal + Single-Device Lock dalam transaksi terkunci.
     */
    public function joinExam(string $nisn, string $token, string $deviceFingerprint): ExamAttempt
    {
        $cleanNisn = trim($nisn);
        $cleanToken = strtoupper(trim($token));
        $cleanDevice = trim($deviceFingerprint) ?: 'unknown-device';

        return DB::transaction(function () use ($cleanNisn, $cleanToken, $cleanDevice): ExamAttempt {
            $schedule = ExamSchedule::query()
                ->with(['examPeriod', 'subject', 'schoolClass'])
                ->where('token', $cleanToken)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $schedule) {
                throw ValidationException::withMessages([
                    'token' => ['Token ujian tidak valid atau jadwal ujian belum aktif.'],
                ]);
            }

            if ($schedule->token_expires_at && $schedule->token_expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'token' => ['Token ujian sudah kedaluwarsa. Minta pengawas membuat token baru.'],
                ]);
            }

            $schoolId = $schedule->examPeriod?->school_id;

            $matchingStudents = Student::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('nisn', $cleanNisn)
                ->where('is_active', true)
                ->get();

            if ($matchingStudents->isEmpty()) {
                throw ValidationException::withMessages([
                    'nisn' => ['Nomor Absen tidak ditemukan pada sekolah penyelenggara ujian ini.'],
                ]);
            }

            // Pilih murid berdasarkan kelas pada jadwal token, atau yang memiliki override susulan/remedial pada jadwal ini
            $enrolledStudentIds = StudentClassEnrollment::query()
                ->where('class_id', $schedule->class_id)
                ->whereIn('student_id', $matchingStudents->pluck('id'))
                ->pluck('student_id')
                ->all();

            $student = $matchingStudents->first(fn (Student $s) => in_array($s->id, $enrolledStudentIds, true));

            if (! $student) {
                $overrideStudentIds = ExamScheduleOverride::query()
                    ->where('exam_schedule_id', $schedule->id)
                    ->whereIn('student_id', $matchingStudents->pluck('id'))
                    ->whereIn('override_type', ['susulan', 'remedial'])
                    ->pluck('student_id')
                    ->all();

                $student = $matchingStudents->first(fn (Student $s) => in_array($s->id, $overrideStudentIds, true));
            }

            if (! $student) {
                throw ValidationException::withMessages([
                    'nisn' => ['Anda tidak terdaftar pada kelas peserta untuk jadwal ujian ini.'],
                ]);
            }

            // Cek override susulan/remedial/extra_time milik murid terpilih
            $overrides = ExamScheduleOverride::query()
                ->where('exam_schedule_id', $schedule->id)
                ->where('student_id', $student->id)
                ->latest()
                ->get();

            $specialOverride = $overrides->firstWhere(fn ($ov) => in_array($ov->override_type, ['susulan', 'remedial'], true));
            $extraMinutes = (int) $overrides->sum('extra_minutes');

            // Cek rentang waktu jadwal (atau rentang override susulan/remedial)
            $now = now();
            if ($specialOverride && $specialOverride->custom_start_at && $specialOverride->custom_end_at) {
                if ($now->lt($specialOverride->custom_start_at) || $now->gt($specialOverride->custom_end_at)) {
                    throw ValidationException::withMessages([
                        'token' => ['Waktu ujian khusus (susulan/remedial) belum dimulai atau sudah berakhir.'],
                    ]);
                }
            } else {
                $windowStart = Carbon::parse($schedule->exam_date->toDateString() . ' ' . $schedule->start_time);
                $windowEnd = Carbon::parse($schedule->exam_date->toDateString() . ' ' . $schedule->end_time);

                if ($now->lt($windowStart) || $now->gt($windowEnd)) {
                    throw ValidationException::withMessages([
                        'token' => ['Ujian hanya dapat diakses pada rentang waktu ' . $windowStart->format('d M Y H:i') . ' - ' . $windowEnd->format('H:i') . '.'],
                    ]);
                }
            }

            // Cek sesi attempt yang sudah ada (dengan lockForUpdate)
            $latestAttempt = ExamAttempt::query()
                ->where('exam_schedule_id', $schedule->id)
                ->where('student_id', $student->id)
                ->orderByDesc('attempt_number')
                ->lockForUpdate()
                ->first();

            if ($latestAttempt) {
                if ($latestAttempt->status === 'in_progress') {
                    // Cek apakah sesi sudah habis waktunya
                    if ($latestAttempt->expires_at->isPast()) {
                        $this->submitExam($latestAttempt, true);

                        throw ValidationException::withMessages([
                            'token' => ['Waktu pengerjaan ujian Anda telah berakhir dan jawaban telah dikumpulkan otomatis.'],
                        ]);
                    }

                    // Single-Device Lock check
                    if ($latestAttempt->is_locked && $latestAttempt->device_fingerprint && $latestAttempt->device_fingerprint !== $cleanDevice) {
                        throw ValidationException::withMessages([
                            'nisn' => ['Akun sedang aktif di perangkat lain. Minta pengawas untuk Reset Login.'],
                        ]);
                    }

                    $deviceChanged = $latestAttempt->device_fingerprint !== $cleanDevice;
                    $sessionToken = $deviceChanged || ! $latestAttempt->active_session_token
                        ? Str::random(64)
                        : $latestAttempt->active_session_token;

                    if ($deviceChanged) {
                        // Cabut token Sanctum sesi sebelumnya agar perangkat lama langsung invalid
                        $student->tokens()
                            ->where('name', 'cbt-attempt-' . $latestAttempt->id)
                            ->delete();
                    }

                    $latestAttempt->update([
                        'device_fingerprint' => $cleanDevice,
                        'is_locked' => true,
                        'active_session_token' => $sessionToken,
                    ]);

                    return $latestAttempt->fresh(['examSchedule.subject', 'examSchedule.schoolClass', 'student']);
                }

                // Jika sudah submitted/force_submitted, cek apakah ada remedial override terbaru
                $remedialOverride = $overrides->first(function (ExamScheduleOverride $ov) use ($latestAttempt): bool {
                    return $ov->override_type === 'remedial'
                        && $latestAttempt->submitted_at
                        && $ov->created_at->gt($latestAttempt->submitted_at);
                });

                if (! $remedialOverride) {
                    throw ValidationException::withMessages([
                        'nisn' => ['Anda sudah menyelesaikan ujian ini.'],
                    ]);
                }

                $attemptNumber = $latestAttempt->attempt_number + 1;
            } else {
                $attemptNumber = 1;
            }

            // Ambil daftar soal aktif dari Bank Soal
            $questionIds = Question::query()
                ->where('question_bank_id', $schedule->question_bank_id)
                ->where('is_active', true)
                ->orderBy('id')
                ->pluck('id')
                ->toArray();

            if (empty($questionIds)) {
                throw ValidationException::withMessages([
                    'token' => ['Bank soal untuk jadwal ujian ini belum memiliki butir soal aktif.'],
                ]);
            }

            if ($schedule->randomize_questions) {
                shuffle($questionIds);
            }

            $startedAt = now();
            $expiresAt = $startedAt->copy()->addMinutes($schedule->duration_minutes + $extraMinutes);

            $effectiveWindowEnd = ($specialOverride && $specialOverride->custom_end_at)
                ? $specialOverride->custom_end_at->copy()->addMinutes($extraMinutes)
                : Carbon::parse($schedule->exam_date->toDateString() . ' ' . $schedule->end_time)->addMinutes($extraMinutes);

            if ($expiresAt->gt($effectiveWindowEnd)) {
                $expiresAt = $effectiveWindowEnd;
            }

            $attempt = ExamAttempt::query()->create([
                'exam_schedule_id' => $schedule->id,
                'student_id' => $student->id,
                'attempt_number' => $attemptNumber,
                'question_order_json' => array_values($questionIds),
                'device_fingerprint' => $cleanDevice,
                'active_session_token' => Str::random(64),
                'started_at' => $startedAt,
                'expires_at' => $expiresAt,
                'status' => 'in_progress',
                'violation_count' => 0,
                'is_locked' => true,
                'total_score' => 0,
                'is_passed' => null,
            ]);

            return $attempt->fresh(['examSchedule.subject', 'examSchedule.schoolClass', 'student']);
        });
    }

    /**
     * Ambil daftar soal terurut sesuai question_order_json (di-cache 30 menit, TANPA answer_key_json,
     * dengan URL gambar dinamis & acak opsi deterministik per attempt+question).
     */
    public function getAttemptQuestions(ExamAttempt $attempt, ?string $baseHost = null): array
    {
        $attempt->loadMissing('examSchedule');
        $schedule = $attempt->examSchedule;
        $bankId = $schedule->question_bank_id;

        $cachedBankQuestions = Cache::remember(
            "exam_bank_{$bankId}_questions",
            now()->addMinutes(30),
            function () use ($bankId): array {
                return Question::query()
                    ->where('question_bank_id', $bankId)
                    ->where('is_active', true)
                    ->get([
                        'id',
                        'question_bank_id',
                        'blueprint_id',
                        'question_type',
                        'question_text',
                        'options_json',
                        'points',
                    ])
                    ->keyBy('id')
                    ->map(fn (Question $q): array => [
                        'id' => $q->id,
                        'question_type' => $q->question_type,
                        'question_text' => $q->question_text,
                        'options_json' => $q->options_json,
                        'points' => (float) $q->points,
                    ])
                    ->toArray();
            }
        );

        $orderedIds = (array) ($attempt->question_order_json ?? array_keys($cachedBankQuestions));
        $host = $baseHost ?: request()->getSchemeAndHttpHost();
        $result = [];

        foreach ($orderedIds as $index => $qId) {
            if (! isset($cachedBankQuestions[$qId])) {
                continue;
            }

            $q = $cachedBankQuestions[$qId];
            $q['number'] = $index + 1;
            $q['question_text'] = $this->rewriteHtmlImageUrls($q['question_text'], $host);
            $q['options_json'] = $this->prepareOptions(
                $q['question_type'],
                $q['options_json'],
                (bool) $schedule->randomize_options,
                crc32($attempt->id . '-' . $q['id']),
                $host
            );

            // Pastikan kunci jawaban tidak pernah bocor
            unset($q['answer_key_json']);
            $result[] = $q;
        }

        return $result;
    }

    /**
     * Simpan jawaban satuan atau batch (mendukung offline queue Flutter & autosave Web).
     */
    public function saveAnswersBatch(ExamAttempt $attempt, array $answers): int
    {
        if ($attempt->status !== 'in_progress') {
            throw ValidationException::withMessages([
                'attempt' => ['Sesi ujian sudah ditutup sehingga jawaban tidak dapat diubah.'],
            ]);
        }

        if ($attempt->expires_at->isPast()) {
            $this->submitExam($attempt, true);

            throw ValidationException::withMessages([
                'attempt' => ['Waktu ujian telah habis. Jawaban sudah dikumpulkan otomatis.'],
            ]);
        }

        $allowedIds = array_map('intval', (array) $attempt->question_order_json);
        $saved = 0;

        DB::transaction(function () use ($attempt, $answers, $allowedIds, &$saved): void {
            foreach ($answers as $item) {
                $questionId = (int) ($item['question_id'] ?? 0);
                if (! in_array($questionId, $allowedIds, true)) {
                    continue;
                }

                $answerJson = $item['answer_json'] ?? null;
                $clientSyncedAt = isset($item['client_timestamp'])
                    ? Carbon::parse($item['client_timestamp'])
                    : now();

                StudentAnswer::query()->updateOrCreate(
                    [
                        'exam_attempt_id' => $attempt->id,
                        'question_id' => $questionId,
                    ],
                    [
                        'answer_json' => $answerJson,
                        'answered_at' => now(),
                        'client_synced_at' => $clientSyncedAt,
                    ]
                );

                $saved++;
            }
        });

        return $saved;
    }

    /**
     * Catat pelanggaran anti-contek & auto-submit jika mencapai max_violations.
     */
    public function recordViolation(ExamAttempt $attempt, string $violationType, int $durationSeconds = 0): array
    {
        return DB::transaction(function () use ($attempt, $violationType, $durationSeconds): array {
            $lockedAttempt = ExamAttempt::query()
                ->with(['examSchedule.proctor', 'student'])
                ->lockForUpdate()
                ->findOrFail($attempt->id);

            $maxViolations = (int) ($lockedAttempt->examSchedule?->max_violations ?? 3);

            if ($lockedAttempt->status !== 'in_progress') {
                return [
                    'violation_count' => (int) $lockedAttempt->violation_count,
                    'max_violations' => $maxViolations,
                    'is_force_submitted' => $lockedAttempt->status === 'force_submitted',
                ];
            }

            CheatLog::query()->create([
                'exam_attempt_id' => $lockedAttempt->id,
                'violation_type' => $violationType,
                'duration_seconds' => max(0, $durationSeconds),
                'is_forgiven' => false,
                'occurred_at' => now(),
            ]);

            $newCount = (int) $lockedAttempt->violation_count + 1;
            $lockedAttempt->update(['violation_count' => $newCount]);

            $isForceSubmitted = false;
            if ($newCount >= $maxViolations) {
                $this->submitExam($lockedAttempt, true);
                $isForceSubmitted = true;

                if ($lockedAttempt->examSchedule?->proctor) {
                    $lockedAttempt->examSchedule->proctor->notify(
                        new ExamViolationForceSubmittedNotification($lockedAttempt->fresh())
                    );
                }
            }

            return [
                'violation_count' => $newCount,
                'max_violations' => $maxViolations,
                'is_force_submitted' => $isForceSubmitted,
            ];
        });
    }

    /**
     * Kumpulkan ujian (idempotent & race-condition safe dengan DB::transaction + lockForUpdate).
     */
    public function submitExam(ExamAttempt $attempt, bool $forced = false): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $forced): ExamAttempt {
            $locked = ExamAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if ($locked->status !== 'in_progress') {
                return $locked->fresh();
            }

            $locked->update([
                'status' => $forced ? 'force_submitted' : 'submitted',
                'submitted_at' => now(),
            ]);

            return $this->gradingService->recalculateAttempt($locked);
        });
    }

    /**
     * Tutup otomatis seluruh sesi ujian kedaluwarsa (expires_at <= now()->subMinute()).
     */
    public function closeExpiredAttempts(): int
    {
        $expired = ExamAttempt::query()
            ->where('status', 'in_progress')
            ->where('expires_at', '<=', now()->subMinute())
            ->get();

        $closed = 0;
        foreach ($expired as $attempt) {
            $this->submitExam($attempt, true);
            $closed++;
        }

        return $closed;
    }

    protected function prepareOptions(
        string $type,
        ?array $options,
        bool $randomize,
        int $seed,
        string $host
    ): ?array {
        if ($options === null) {
            return null;
        }

        if (in_array($type, ['pg', 'pg_kompleks', 'benar_salah'], true)) {
            $items = array_map(function (array $opt) use ($host): array {
                $opt['image_url'] = ImageUploadService::toDynamicUrl($opt['image_url'] ?? null, $host);

                return $opt;
            }, $options);

            if ($randomize && $type !== 'benar_salah') {
                $items = $this->deterministicShuffle($items, $seed);
            }

            return $items;
        }

        if ($type === 'menjodohkan') {
            $left = array_map(function (array $item) use ($host): array {
                $item['image_url'] = ImageUploadService::toDynamicUrl($item['image_url'] ?? null, $host);

                return $item;
            }, $options['left'] ?? []);

            $right = array_map(function (array $item) use ($host): array {
                $item['image_url'] = ImageUploadService::toDynamicUrl($item['image_url'] ?? null, $host);

                return $item;
            }, $options['right'] ?? []);

            if ($randomize) {
                $right = $this->deterministicShuffle($right, $seed);
            }

            return [
                'left' => $left,
                'right' => $right,
            ];
        }

        return $options;
    }

    protected function deterministicShuffle(array $items, int $seed): array
    {
        $indexed = [];
        foreach (array_values($items) as $i => $item) {
            $sortHash = crc32($seed . ':' . $i . ':' . ($item['id'] ?? $i));
            $indexed[] = ['hash' => $sortHash, 'item' => $item];
        }

        usort($indexed, fn (array $a, array $b) => $a['hash'] <=> $b['hash']);

        return array_map(fn (array $row) => $row['item'], $indexed);
    }

    protected function rewriteHtmlImageUrls(string $html, string $host): string
    {
        $base = rtrim($host, '/');

        return preg_replace(
            '/src="\/storage\/([^"]+)"/i',
            'src="' . $base . '/storage/$1"',
            $html
        ) ?? $html;
    }
}
