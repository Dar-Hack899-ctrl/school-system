<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8', // إن لم تُرسل، تُولَّد كلمة مرور افتراضية
            'employee_number' => 'required|string|max:50|unique:teachers,employee_number',
            'specialization' => 'nullable|string|max:255',
            'hire_date' => 'nullable|date',
            'max_weekly_periods' => 'nullable|integer|min:1|max:40',
            'subject_ids' => 'array',
            'subject_ids.*' => 'exists:subjects,id',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً',
            'employee_number.unique' => 'الرقم الوظيفي مستخدم مسبقاً',
        ];
    }
}
