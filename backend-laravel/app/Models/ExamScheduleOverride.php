<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamScheduleOverride extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_schedule_id',
        'student_id',
        'override_type',
        'extra_minutes',
        'custom_start_at',
        'custom_end_at',
        'reason',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'extra_minutes' => 'integer',
            'custom_start_at' => 'datetime',
            'custom_end_at' => 'datetime',
        ];
    }

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
