<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_number' => $this->student_number,
            'gender' => $this->gender,
            'gender_label' => $this->gender === 'male' ? 'ذكر' : 'أنثى',
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'national_id' => $this->national_id,
            'address' => $this->address,
            'enrollment_date' => $this->enrollment_date?->format('Y-m-d'),
            'status' => $this->status,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
                'is_active' => $this->user->is_active,
            ],
            'section' => new SectionResource($this->whenLoaded('section')),
            'guardians' => GuardianResource::collection($this->whenLoaded('guardians')),
            'attendance_rate' => $this->when(
                $request->boolean('with_stats'),
                fn () => $this->attendanceRate()
            ),
        ];
    }
}
