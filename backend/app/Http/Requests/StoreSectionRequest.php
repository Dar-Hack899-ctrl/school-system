<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grade_level_id' => 'required|exists:grade_levels,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => 'required|string|max:20',
            'capacity' => 'nullable|integer|min:1|max:100',
            'homeroom_teacher_id' => 'nullable|exists:teachers,id',
        ];
    }

    public function messages(): array
    {
        return [
            'grade_level_id.required' => 'الصف الدراسي مطلوب',
            'name.required' => 'اسم الفصل (الشعبة) مطلوب',
        ];
    }
}
