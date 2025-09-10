<?php

namespace App\Http\Requests\Posts;

use App\Enums\PostStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetPostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1',
            'search' => 'sometimes|string|min:3',
            'filters.status' => 'sometimes|array',
            'filters.status.*' => [
                'required',
                Rule::in(PostStatus::values())
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'page.min' => 'Page must be at least 1',
            'per_page.min' => 'Per page must be at least 1',
            'search.min' => 'Search query must be at least 3 characters',
            'filters.status.*.in' => 'Status must be one of: ' . implode(', ', PostStatus::values()),
        ];
    }

}
