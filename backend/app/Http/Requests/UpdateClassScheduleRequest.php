<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClassScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'teacher_id' => 'sometimes|required|exists:teachers,id',
            'time_slot_id' => 'sometimes|required|exists:time_slots,id',
            'day_of_week' => 'sometimes|required|integer|min:1|max:7',
            'is_locked' => 'boolean',
        ];
    }
}
