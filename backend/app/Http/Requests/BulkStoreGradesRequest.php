<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkStoreGradesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'semester_id' => 'required|exists:semesters,id',
            'exam_type_id' => 'required|exists:exam_types,id',
            'max_score' => 'required|numeric|min:1|max:1000',
            'scores' => 'required|array|min:1',
            'scores.*.student_id' => 'required|exists:students,id',
            'scores.*.score' => 'required|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'scores.required' => 'يجب إدخال درجة طالب واحد على الأقل',
        ];
    }
}
