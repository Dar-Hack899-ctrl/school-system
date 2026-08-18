<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // بيانات الحساب
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string|max:20',

            // بيانات الطالب
            'student_number' => 'required|string|max:50|unique:students,student_number',
            'section_id' => 'nullable|exists:sections,id',
            'gender' => 'required|in:male,female',
            'birth_date' => 'nullable|date',
            'national_id' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'enrollment_date' => 'nullable|date',
            'status' => 'nullable|in:active,transferred,graduated,suspended',

            // ولي الأمر (اختياري عند الإضافة)
            'guardian' => 'nullable|array',
            'guardian.name' => 'required_with:guardian|string|max:255',
            'guardian.phone' => 'required_with:guardian|string|max:20',
            'guardian.relation' => 'nullable|string|max:50',
            'guardian.job' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً',
            'student_number.unique' => 'رقم الطالب مستخدم مسبقاً',
            'gender.required' => 'الجنس مطلوب',
        ];
    }
}
