<?php

namespace App\Services;

use App\Models\ExamSchedule;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class ExamTokenService
{
    /**
     * Karakter alfanumerik kapital tanpa karakter ambigu (hindari 0, O, I, 1).
     */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function generateCode(int $length = 6): string
    {
        $alphabet = self::ALPHABET;
        $maxIndex = strlen($alphabet) - 1;
        $token = '';

        for ($i = 0; $i < $length; $i++) {
            $token .= $alphabet[random_int(0, $maxIndex)];
        }

        return $token;
    }

    public function issueToken(ExamSchedule $schedule, User $actor, int $validHours = 4): string
    {
        $schedule->loadMissing('examPeriod');

        $isAuthorized = ($actor->isSchoolAdmin() && (int) $actor->school_id === (int) $schedule->examPeriod?->school_id)
            || ($actor->isTeacher() && (int) $actor->id === (int) $schedule->proctor_id);

        if (! $isAuthorized) {
            throw new AuthorizationException('Hanya pengawas jadwal terkait atau Admin Sekolah yang dapat membuat token ujian.');
        }

        do {
            $token = $this->generateCode(6);
        } while (ExamSchedule::query()->where('token', $token)->where('id', '!=', $schedule->id)->exists());

        $schedule->update([
            'token' => $token,
            'token_expires_at' => now()->addHours($validHours),
        ]);

        return $token;
    }
}
