<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'question_bank_id',
        'blueprint_id',
        'question_type',
        'question_text',
        'options_json',
        'answer_key_json',
        'points',
        'is_active',
    ];

    protected $hidden = [
        'answer_key_json',
    ];

    protected function casts(): array
    {
        return [
            'options_json' => 'array',
            'answer_key_json' => 'array',
            'points' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
    }

    public function blueprint(): BelongsTo
    {
        return $this->belongsTo(QuestionBlueprint::class, 'blueprint_id');
    }

    public function studentAnswers(): HasMany
    {
        return $this->hasMany(StudentAnswer::class);
    }
}
