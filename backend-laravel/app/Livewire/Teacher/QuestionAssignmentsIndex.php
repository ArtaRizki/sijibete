<?php

namespace App\Livewire\Teacher;

use App\Models\QuestionAssignment;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.panel')]
class QuestionAssignmentsIndex extends Component
{
    public function render()
    {
        $assignments = QuestionAssignment::query()
            ->with(['examPeriod', 'subject', 'schoolClass', 'questionBank'])
            ->withCount('blueprints')
            ->where('teacher_id', auth()->id())
            ->whereHas('examPeriod', fn ($q) => $q->whereDate('end_date', '>=', today()))
            ->latest()
            ->get();

        return view('livewire.teacher.question-assignments-index', [
            'assignments' => $assignments,
        ])->layoutData([
            'title' => 'Buat Soal — Penugasan Saya',
            'breadcrumb' => 'Buat Soal',
        ]);
    }
}
