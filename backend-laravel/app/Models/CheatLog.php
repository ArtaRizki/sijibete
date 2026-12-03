<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CheatLog extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_attempt_id',
        'violation_type',
        'duration_seconds',
        'is_forgiven',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'is_forgiven' => 'boolean',
            'occurred_at' => 'datetime',
        ];
    }

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class);
    }
}
