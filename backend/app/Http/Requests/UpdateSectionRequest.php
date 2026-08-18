<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:20',
            'capacity' => 'nullable|integer|min:1|max:100',
            'homeroom_teacher_id' => 'nullable|exists:teachers,id',
        ];
    }
}
