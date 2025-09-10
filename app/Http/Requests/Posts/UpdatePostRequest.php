<?php

namespace App\Http\Requests\Posts;

use App\Enums\PostStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @OA\RequestBody(
 *     request="UpdatePostRequest",
 *     description="Update post request body",
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/x-www-form-urlencoded",
 *         @OA\Schema(
 *             type="object",
 *             @OA\Property(
 *                 property="body",
 *                 type="string",
 *                 description="Post content",
 *                 example="Обновленный текст поста"
 *             ),
 *             @OA\Property(
 *                 property="status",
 *                 type="string",
 *                 description="Post status",
 *                 enum={"draft", "pending", "active", "inactive", "rejected", "archived"},
 *                 example="active"
 *             )
 *         )
 *     )
 * )
 */
class UpdatePostRequest extends FormRequest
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
            'body' => 'sometimes|string',
            'status' => [
                'sometimes',
                'string',
                Rule::in(PostStatus::values())
            ]
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'status.in' => 'Status must be one of: ' . implode(', ', PostStatus::values())
        ];
    }
}
