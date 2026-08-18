<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeSlot extends Model
{
    use HasFactory;

    protected $fillable = ['period_number', 'start_time', 'end_time', 'is_break', 'label'];

    protected function casts(): array
    {
        return ['is_break' => 'boolean'];
    }

    public function classSchedules()
    {
        return $this->hasMany(ClassSchedule::class);
    }

    /** كل الحصص التدريسية (باستثناء الفسحة) مرتبة */
    public static function teachingSlots()
    {
        return static::where('is_break', false)->orderBy('period_number')->get();
    }
}
