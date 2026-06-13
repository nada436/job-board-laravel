<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'work_type' => ['sometimes', 'in:remote,onsite,hybrid'],
            'location' => ['sometimes', 'string'],
            'experience_level' => ['sometimes', 'in:junior,mid,senior'],
            'requirements' => ['sometimes', 'string'],
            'responsibilities' => ['sometimes', 'string'],
            'benefits' => ['sometimes', 'string'],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'application_deadline' => ['sometimes', 'nullable', 'date', 'after:today'],
            'min_salary' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'max_salary' => ['sometimes', 'nullable', 'integer', 'min:0', 'gt:min_salary'],
            'technologies' => ['sometimes', 'array'],
            'technologies.*' => ['string', 'max:255'],
        ];
    }
}