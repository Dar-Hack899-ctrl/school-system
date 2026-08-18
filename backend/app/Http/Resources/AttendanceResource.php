<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    private const STATUS_LABELS = [
        'present' => 'حاضر',
        'absent' => 'غائب',
        'late' => 'متأخر',
        'excused' => 'غياب بعذر',
    ];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'student_name' => $this->whenLoaded('student', fn () => $this->student->user->name),
            'student_number' => $this->whenLoaded('student', fn () => $this->student->student_number),
            'section_id' => $this->section_id,
            'date' => $this->date?->format('Y-m-d'),
            'status' => $this->status,
            'status_label' => self::STATUS_LABELS[$this->status] ?? $this->status,
            'notes' => $this->notes,
        ];
    }
}
