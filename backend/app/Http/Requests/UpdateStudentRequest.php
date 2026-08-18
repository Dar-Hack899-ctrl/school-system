<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $student = $this->route('student');

        return [
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($student->user_id)],
            'phone' => 'nullable|string|max:20',

            'student_number' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('students', 'student_number')->ignore($student->id)],
            'section_id' => 'nullable|exists:sections,id',
            'gender' => 'sometimes|required|in:male,female',
            'birth_date' => 'nullable|date',
            'national_id' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'enrollment_date' => 'nullable|date',
            'status' => 'nullable|in:active,transferred,graduated,suspended',
            'is_active' => 'boolean',
        ];
    }
}
