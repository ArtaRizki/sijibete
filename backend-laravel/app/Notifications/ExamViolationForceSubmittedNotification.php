<?php

namespace App\Notifications;

use App\Models\ExamAttempt;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExamViolationForceSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected ExamAttempt $attempt,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->attempt->loadMissing(['student', 'examSchedule.subject', 'examSchedule.schoolClass']);

        return [
            'type' => 'exam_violation',
            'title' => 'Peringatan: Ujian Auto-Submit (Batas Pelanggaran)',
            'message' => sprintf(
                'Murid %s (No. Absen %s) pada ujian %s Kelas %s mencapai batas pelanggaran (%d/%d) dan otomatis dikumpulkan.',
                $this->attempt->student?->name ?? '-',
                $this->attempt->student?->nisn ?? '-',
                $this->attempt->examSchedule?->subject?->name ?? '-',
                $this->attempt->examSchedule?->schoolClass?->full_name ?? '-',
                $this->attempt->violation_count,
                $this->attempt->examSchedule?->max_violations ?? 3
            ),
            'attempt_id' => $this->attempt->id,
            'schedule_id' => $this->attempt->exam_schedule_id,
            'url' => route('guru.exam-schedules.detail', $this->attempt->exam_schedule_id),
        ];
    }
}
