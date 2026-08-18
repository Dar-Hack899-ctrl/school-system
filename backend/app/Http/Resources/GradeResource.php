<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'student_name' => $this->whenLoaded('student', fn () => $this->student->user->name),
            'student_number' => $this->whenLoaded('student', fn () => $this->student->student_number),
            'subject' => $this->whenLoaded('subject', fn () => ['id' => $this->subject->id, 'name' => $this->subject->name]),
            'exam_type' => $this->whenLoaded('examType', fn () => ['id' => $this->examType->id, 'name' => $this->examType->name, 'weight_percent' => $this->examType->weight_percent]),
            'semester_id' => $this->semester_id,
            'score' => (float) $this->score,
            'max_score' => (float) $this->max_score,
            'percentage' => $this->percentage,
        ];
    }
}
