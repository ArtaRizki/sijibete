<?php

namespace App\Livewire\Teacher;

use App\Models\ExamSchedule;
use App\Services\ExamTokenService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class ProctorSchedulesIndex extends Component
{
    public function generateToken(int $scheduleId, ExamTokenService $tokenService): void
    {
        $schedule = ExamSchedule::query()
            ->where('proctor_id', auth()->id())
            ->findOrFail($scheduleId);

        $token = $tokenService->issueToken($schedule, auth()->user());
        session()->flash('success', "Token ujian 6 karakter berhasil dibuat: {$token}");
    }

    public function render()
    {
        $schedules = ExamSchedule::query()
            ->with(['examPeriod', 'subject', 'schoolClass', 'questionBank'])
            ->withCount('attempts')
            ->where('proctor_id', auth()->id())
            ->orderByDesc('exam_date')
            ->orderBy('start_time')
            ->get();

        return view('livewire.teacher.proctor-schedules-index', [
            'schedules' => $schedules,
        ])->layoutData([
            'title' => 'Jadwal Ujian Saya (Pengawas)',
            'breadcrumb' => 'Jadwal Ujian Saya',
        ]);
    }
}
