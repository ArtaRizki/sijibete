<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamAttempt extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_schedule_id',
        'student_id',
        'attempt_number',
        'question_order_json',
        'device_fingerprint',
        'active_session_token',
        'started_at',
        'expires_at',
        'submitted_at',
        'status',
        'violation_count',
        'is_locked',
        'total_score',
        'is_passed',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'question_order_json' => 'array',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'violation_count' => 'integer',
            'is_locked' => 'boolean',
            'total_score' => 'decimal:2',
            'is_passed' => 'boolean',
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

    public function answers(): HasMany
    {
        return $this->hasMany(StudentAnswer::class);
    }

    public function cheatLogs(): HasMany
    {
        return $this->hasMany(CheatLog::class);
    }
}
