<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_number' => $this->employee_number,
            'specialization' => $this->specialization,
            'hire_date' => $this->hire_date?->format('Y-m-d'),
            'max_weekly_periods' => $this->max_weekly_periods,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
                'is_active' => $this->user->is_active,
            ],
            'subjects' => SubjectResource::collection($this->whenLoaded('subjects')),
            'homeroom_sections' => SectionResource::collection($this->whenLoaded('homeroomSections')),
            'current_weekly_load' => $this->when(
                $this->relationLoaded('classSchedules'),
                fn () => $this->classSchedules->count()
            ),
        ];
    }
}
