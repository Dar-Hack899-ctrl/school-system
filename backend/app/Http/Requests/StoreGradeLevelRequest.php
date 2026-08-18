<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGradeLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'level_order' => 'required|integer|min:1|max:12|unique:grade_levels,level_order',
            'stage' => 'required|in:primary,middle,secondary',
        ];
    }
}
