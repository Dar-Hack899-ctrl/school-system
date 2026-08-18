<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'student_number', 'section_id', 'birth_date', 'gender',
        'national_id', 'address', 'enrollment_date', 'status',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'enrollment_date' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function guardians()
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
            ->withPivot(['relation', 'is_primary'])
            ->withTimestamps();
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function grades()
    {
        return $this->hasMany(Grade::class);
    }

    /** نسبة الحضور خلال فترة معينة */
    public function attendanceRate(?string $from = null, ?string $to = null): float
    {
        $query = $this->attendances();
        if ($from) $query->whereDate('date', '>=', $from);
        if ($to) $query->whereDate('date', '<=', $to);

        $total = (clone $query)->count();
        if ($total === 0) return 100.0;

        $present = (clone $query)->whereIn('status', ['present', 'late'])->count();
        return round(($present / $total) * 100, 2);
    }
}
