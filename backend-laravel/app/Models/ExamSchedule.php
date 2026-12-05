<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamSchedule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_period_id',
        'subject_id',
        'class_id',
        'question_bank_id',
        'proctor_id',
        'exam_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'passing_grade',
        'token',
        'token_expires_at',
        'max_violations',
        'randomize_questions',
        'randomize_options',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'duration_minutes' => 'integer',
            'passing_grade' => 'decimal:2',
            'token_expires_at' => 'datetime',
            'max_violations' => 'integer',
            'randomize_questions' => 'boolean',
            'randomize_options' => 'boolean',
        ];
    }

    public function examPeriod(): BelongsTo
    {
        return $this->belongsTo(ExamPeriod::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    public function proctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proctor_id');
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(ExamScheduleOverride::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isTokenExpired(): bool
    {
        if (! $this->token) {
            return true;
        }

        return $this->token_expires_at !== null && $this->token_expires_at->isPast();
    }
}
