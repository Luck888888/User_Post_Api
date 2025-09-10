<?php

namespace App\Http\Resources\Schemas;

/**
 * @OA\Schema(
 *  title="ResourcePaginable",
 *  schema="ResourcePaginable",
 *  @OA\Property(property="current_page", type="integer", example=1),
 *  @OA\Property(property="from", type="integer", example=1),
 *  @OA\Property(property="to", type="integer", example=15),
 *  @OA\Property(property="last_page", type="integer", example=5),
 *  @OA\Property(property="path", type="string", example="http://crm-url/api/v1/<resource>"),
 *  @OA\Property(property="per_page", type="integer", example=15),
 *  @OA\Property(property="total", type="integer", example=75)
 * )
 */
class ResourcePaginable
{
    // This class is used only for Swagger documentation
}
