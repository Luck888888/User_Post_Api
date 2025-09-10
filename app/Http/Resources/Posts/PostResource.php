<?php

namespace App\Http\Resources\Posts;

use App\Http\Resources\Auth\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(title="PostResource", schema="PostResource",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="body", type="string", example="This is my post content"),
 *     @OA\Property(property="status", type="string", example="active"),
 *     @OA\Property(property="status_label", type="string", example="Published"),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="user", type="object", ref="#/components/schemas/UserResource"),
 *     @OA\Property(property="comments_count", type="integer", example=5),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'is_active' => $this->status->isActive(),
            'user' => new UserResource($this->whenLoaded('user')),
            'comments_count' => $this->when(
                $this->relationLoaded('comments'),
                fn() => $this->comments->count()
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
