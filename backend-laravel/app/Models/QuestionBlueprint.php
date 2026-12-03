<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuestionBlueprint extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'assignment_id',
        'question_type',
        'target_count',
        'weight_score',
        'scoring_mode',
    ];

    protected function casts(): array
    {
        return [
            'target_count' => 'integer',
            'weight_score' => 'decimal:2',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(QuestionAssignment::class, 'assignment_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'blueprint_id');
    }
}
