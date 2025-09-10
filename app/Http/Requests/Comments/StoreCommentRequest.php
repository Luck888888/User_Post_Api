<?php

namespace App\Http\Requests\Comments;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @OA\RequestBody(
 *     request="StoreCommentRequest",
 *     description="Store comment request body",
 *     required=true,
 *     @OA\MediaType(
 *         mediaType="application/x-www-form-urlencoded",
 *         @OA\Schema(
 *             type="object",
 *             required={"body"},
 *             @OA\Property(
 *                 property="body",
 *                 type="string",
 *                 description="Comment content",
 *                 example="This is a great post!"
 *             )
 *         )
 *     )
 * )
 */
class StoreCommentRequest extends FormRequest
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
            'body' => 'required|string|min:1|max:1000',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'body.required' => 'Comment content is required',
            'body.min' => 'Comment must contain at least 1 character',
            'body.max' => 'Comment cannot exceed 1000 characters',
        ];
    }
}
