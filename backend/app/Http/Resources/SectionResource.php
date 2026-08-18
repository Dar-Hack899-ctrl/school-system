<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'full_name' => $this->grade_level ? $this->grade_level->name . ' - ' . $this->name : $this->name,
            'capacity' => $this->capacity,
            'grade_level' => new GradeLevelResource($this->whenLoaded('gradeLevel')),
            'academic_year_id' => $this->academic_year_id,
            'homeroom_teacher' => new TeacherResource($this->whenLoaded('homeroomTeacher')),
            'students_count' => $this->whenCounted('students'),
        ];
    }
}
