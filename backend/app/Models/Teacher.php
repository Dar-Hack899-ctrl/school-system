<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'employee_number', 'specialization', 'hire_date', 'max_weekly_periods',
    ];

    protected function casts(): array
    {
        return ['hire_date' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'teacher_subject')->withTimestamps();
    }

    public function homeroomSections()
    {
        return $this->hasMany(Section::class, 'homeroom_teacher_id');
    }

    public function classSchedules()
    {
        return $this->hasMany(ClassSchedule::class);
    }

    public function unavailabilities()
    {
        return $this->hasMany(TeacherUnavailability::class);
    }

    /** هل يستطيع هذا المعلم تدريس هذه المادة؟ */
    public function canTeach(int $subjectId): bool
    {
        return $this->subjects()->where('subjects.id', $subjectId)->exists();
    }

    /** عدد الحصص المُسندة لهذا المعلم أسبوعياً حالياً */
    public function currentWeeklyLoad(int $academicYearId): int
    {
        return $this->classSchedules()->where('academic_year_id', $academicYearId)->count();
    }
}
