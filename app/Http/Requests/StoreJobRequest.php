<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreJobRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
  public function authorize(): bool
  {
      return auth()->check() && auth()->user()->role === "employer";
  }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'work_type' => ['required', 'in:remote,onsite,hybrid'],
            'location' => ['required'],
            'experience_level' => ['required', 'in:junior,mid,senior'],
            'requirements' => ['required'],
            'description' => ['required', 'min:20'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'application_deadline' => ['nullable', 'date'],
            'min_salary' => ['nullable', 'integer', 'min:0'],
            'max_salary' => ['nullable', 'integer', 'min:0', 'gte:min_salary'],
            'technologies' => ['nullable', 'array'],
            'technologies.*' => ['string', 'max:255'],
        ];
    }
}
