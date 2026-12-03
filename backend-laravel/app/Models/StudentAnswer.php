<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentAnswer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_attempt_id',
        'question_id',
        'answer_json',
        'is_correct',
        'score_awarded',
        'graded_by',
        'answered_at',
        'client_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'answer_json' => 'array',
            'is_correct' => 'boolean',
            'score_awarded' => 'decimal:2',
            'answered_at' => 'datetime',
            'client_synced_at' => 'datetime',
        ];
    }

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    public function isEffectivelyAnswered(): bool
    {
        $json = $this->answer_json;
        if (! is_array($json)) {
            return false;
        }

        if (isset($json['selected'])) {
            return is_array($json['selected'])
                ? count($json['selected']) > 0
                : trim((string) $json['selected']) !== '';
        }

        if (isset($json['pairs'])) {
            return is_array($json['pairs']) && count($json['pairs']) > 0;
        }

        if (isset($json['text'])) {
            return trim((string) $json['text']) !== '';
        }

        return false;
    }
}
