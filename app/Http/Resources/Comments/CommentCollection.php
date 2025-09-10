<?php

namespace App\Http\Resources\Comments;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * @OA\Schema(title="CommentCollection", schema="CommentCollection",
 *     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/CommentResource")),
 *     @OA\Property(property="links", ref="#/components/schemas/ResourcePaginable"),
 *     @OA\Property(property="meta", ref="#/components/schemas/ResourcePaginable")
 * )
 */
class CommentCollection extends ResourceCollection
{
    /**
     * The resource that this resource collects.
     *
     * @var string
     */
    public $collects = CommentResource::class;

    /**
     * Transform the resource collection into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection,
            'meta' => get_pagination_meta($this)
        ];
    }
}
