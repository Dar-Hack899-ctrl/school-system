<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateTimetableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => 'required|exists:academic_years,id',
            'regenerate' => 'boolean', // true = حذف كل الحصص غير المُثبَّتة وإعادة التوليد من جديد
            'section_ids' => 'nullable|array', // لتوليد فصول محددة فقط، اتركه فارغاً لكل الفصول
            'section_ids.*' => 'exists:sections,id',
        ];
    }
}
