<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamPeriod extends Model
{
    use BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'name',
        'exam_type',
        'start_date',
        'end_date',
    ];

    protected $appends = [
        'computed_status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    protected function computedStatus(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $today = now()->toDateString();

                if ($this->start_date && $today < $this->start_date->toDateString()) {
                    return 'Pending';
                }

                if ($this->end_date && $today > $this->end_date->toDateString()) {
                    return 'Tidak Aktif';
                }

                return 'Aktif';
            }
        );
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function questionAssignments(): HasMany
    {
        return $this->hasMany(QuestionAssignment::class);
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }
}
