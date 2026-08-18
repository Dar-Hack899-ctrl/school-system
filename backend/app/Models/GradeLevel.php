<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradeLevel extends Model
{
    use HasFactory;

    public const STAGE_PRIMARY = 'primary';   // ابتدائي
    public const STAGE_MIDDLE = 'middle';     // إعدادي
    public const STAGE_SECONDARY = 'secondary'; // ثانوي

    protected $fillable = ['name', 'level_order', 'stage'];

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'grade_level_subject')
            ->withPivot('weekly_periods')
            ->withTimestamps();
    }

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    /** جلب عدد الحصص الأسبوعية لمادة معينة في هذا الصف */
    public function weeklyPeriodsFor(int $subjectId): int
    {
        $subject = $this->subjects()->where('subjects.id', $subjectId)->first();
        return $subject?->pivot?->weekly_periods ?? 0;
    }
}
