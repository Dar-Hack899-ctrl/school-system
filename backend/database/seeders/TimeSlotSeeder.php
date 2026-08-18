<?php

namespace Database\Seeders;

use App\Models\TimeSlot;
use Illuminate\Database\Seeder;

class TimeSlotSeeder extends Seeder
{
    public function run(): void
    {
        // يوم دراسي من 8 حصص: فسحة بعد الحصة الثالثة (قابل للتعديل من الإعدادات)
        $schedule = [
            ['period_number' => 1, 'start' => '08:00', 'end' => '08:45', 'is_break' => false, 'label' => 'الحصة الأولى'],
            ['period_number' => 2, 'start' => '08:45', 'end' => '09:30', 'is_break' => false, 'label' => 'الحصة الثانية'],
            ['period_number' => 3, 'start' => '09:30', 'end' => '10:15', 'is_break' => false, 'label' => 'الحصة الثالثة'],
            ['period_number' => 4, 'start' => '10:15', 'end' => '10:35', 'is_break' => true,  'label' => 'الفسحة'],
            ['period_number' => 5, 'start' => '10:35', 'end' => '11:20', 'is_break' => false, 'label' => 'الحصة الرابعة'],
            ['period_number' => 6, 'start' => '11:20', 'end' => '12:05', 'is_break' => false, 'label' => 'الحصة الخامسة'],
            ['period_number' => 7, 'start' => '12:05', 'end' => '12:50', 'is_break' => false, 'label' => 'الحصة السادسة'],
            ['period_number' => 8, 'start' => '12:50', 'end' => '13:10', 'is_break' => true,  'label' => 'فسحة الغداء'],
            ['period_number' => 9, 'start' => '13:10', 'end' => '13:55', 'is_break' => false, 'label' => 'الحصة السابعة'],
            ['period_number' => 10, 'start' => '13:55', 'end' => '14:40', 'is_break' => false, 'label' => 'الحصة الثامنة'],
        ];

        foreach ($schedule as $slot) {
            TimeSlot::updateOrCreate(
                ['period_number' => $slot['period_number']],
                [
                    'start_time' => $slot['start'],
                    'end_time' => $slot['end'],
                    'is_break' => $slot['is_break'],
                    'label' => $slot['label'],
                ]
            );
        }
    }
}
