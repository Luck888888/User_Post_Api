<?php

namespace App\Http\Resources\Posts;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * @OA\Schema(
 *     title="PostCollection", schema="PostCollection",
 *     @OA\Property(
 *      property="data", type="array",
 *      @OA\Items(ref="#/components/schemas/PostResource")
 *     ),
 *     @OA\Property(property="meta", ref="#/components/schemas/ResourcePaginable")
 * )
 */
class PostCollection extends ResourceCollection
{
    public $collects = PostResource::class;

    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection,
            'meta' => get_pagination_meta($this)
        ];
    }
}
