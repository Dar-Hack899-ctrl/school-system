<?php

namespace App\Http\Resources;

use App\Models\ClassSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'day_of_week' => $this->day_of_week,
            'day_name' => ClassSchedule::DAYS[$this->day_of_week] ?? '',
            'is_locked' => (bool) $this->is_locked,
            'section' => $this->whenLoaded('section', fn () => [
                'id' => $this->section->id,
                'name' => $this->section->full_name,
            ]),
            'subject' => $this->whenLoaded('subject', fn () => [
                'id' => $this->subject->id,
                'name' => $this->subject->name,
                'color' => $this->subject->color,
            ]),
            'teacher' => $this->whenLoaded('teacher', fn () => [
                'id' => $this->teacher->id,
                'name' => $this->teacher->user->name,
            ]),
            'time_slot' => $this->whenLoaded('timeSlot', fn () => [
                'id' => $this->timeSlot->id,
                'period_number' => $this->timeSlot->period_number,
                'start_time' => substr($this->timeSlot->start_time, 0, 5),
                'end_time' => substr($this->timeSlot->end_time, 0, 5),
                'label' => $this->timeSlot->label,
            ]),
        ];
    }
}
