<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // التحقق من الصلاحية يتم عبر ميدلوير الـ role على المسار
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:subjects,code',
            'color' => 'nullable|string|max:10',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم المادة مطلوب',
            'code.required' => 'رمز المادة مطلوب',
            'code.unique' => 'رمز المادة مستخدم مسبقاً',
        ];
    }
}
