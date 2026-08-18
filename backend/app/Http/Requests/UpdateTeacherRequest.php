<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $teacher = $this->route('teacher');

        return [
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($teacher->user_id)],
            'phone' => 'nullable|string|max:20',
            'employee_number' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('teachers', 'employee_number')->ignore($teacher->id)],
            'specialization' => 'nullable|string|max:255',
            'hire_date' => 'nullable|date',
            'max_weekly_periods' => 'nullable|integer|min:1|max:40',
            'is_active' => 'boolean',
            'subject_ids' => 'array',
            'subject_ids.*' => 'exists:subjects,id',
        ];
    }
}
