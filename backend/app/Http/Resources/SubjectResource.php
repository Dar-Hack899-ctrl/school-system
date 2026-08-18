<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'color' => $this->color,
            'is_active' => $this->is_active,
            // تظهر فقط عند تحميلها ضمن سياق صف معيّن (grade_level->subjects)
            'weekly_periods' => $this->whenPivotLoaded('grade_level_subject', function () {
                return $this->pivot->weekly_periods;
            }),
            'teachers_count' => $this->whenCounted('teachers'),
        ];
    }
}
