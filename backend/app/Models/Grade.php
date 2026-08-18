<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id', 'subject_id', 'teacher_id', 'semester_id',
        'exam_type_id', 'score', 'max_score',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function examType()
    {
        return $this->belongsTo(ExamType::class);
    }

    public function getPercentageAttribute(): float
    {
        if ((float) $this->max_score === 0.0) return 0;
        return round(($this->score / $this->max_score) * 100, 2);
    }
}
