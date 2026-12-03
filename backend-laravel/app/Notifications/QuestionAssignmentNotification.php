<?php

namespace App\Notifications;

use App\Models\QuestionAssignment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class QuestionAssignmentNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected QuestionAssignment $assignment,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->assignment->loadMissing(['subject', 'schoolClass', 'examPeriod']);

        return [
            'type' => 'question_assignment',
            'title' => 'Penugasan Pembuatan Soal Baru',
            'message' => sprintf(
                'Anda ditugaskan membuat soal %s untuk Kelas %s pada periode %s.',
                $this->assignment->subject?->name ?? '-',
                $this->assignment->schoolClass?->full_name ?? '-',
                $this->assignment->examPeriod?->name ?? '-'
            ),
            'assignment_id' => $this->assignment->id,
            'url' => route('guru.questions.blueprints', $this->assignment->id),
        ];
    }
}
