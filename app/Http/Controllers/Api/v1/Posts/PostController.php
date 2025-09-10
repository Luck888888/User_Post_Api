<?php

namespace App\Http\Controllers\Api\v1\Posts;

use App\Http\Controllers\Controller;
use App\Http\Requests\Posts\StorePostRequest;
use App\Http\Requests\Posts\UpdatePostRequest;
use App\Http\Requests\Posts\GetPostRequest;
use App\Http\Resources\Posts\PostResource;
use App\Http\Resources\Posts\PostCollection;
use App\Services\Posts\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    protected PostService $postService;

    public function __construct(PostService $postService)
    {
        $this->postService = $postService;
    }

    /**
     * Display a listing of posts
     *
     * @OA\Get(
     *     path="/api/v1/posts",
     *     tags={"Posts"},
     *     summary="Get current user's posts",
     *     description="Get paginated list of current user's posts with optional filters",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page", in="query", required=false,
     *         @OA\Schema(type="string", default="1"),
     *         description="Page of posts list"
     *     ),
     *     @OA\Parameter(
     *         name="per_page", in="query", required=false,
     *         description="Per page of posts list.",
     *         @OA\Schema(type="string", default="15")
     *     ),
     *     @OA\Parameter(
     *         name="search", in="query", required=false,
     *         description="Search for the posts by body content. Requirements: min 3 symbols",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="filters", in="query", required=false,
     *         description="Allowed filters: status",
     *         style="deepObject",
     *         @OA\Schema(type="object", example="{'status':['active']}")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Posts retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", ref="#/components/schemas/PostCollection")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function index(GetPostRequest $request): JsonResponse
    {
        try {
            $posts = $this->postService->getPosts($request->validated());

            return response()->json([
                'status' => 'success',
                'data' => new PostCollection($posts)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve posts',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created post
     *
     * @OA\Post(
     *     path="/api/v1/posts",
     *     tags={"Posts"},
     *     summary="Create a new post",
     *     description="Create a new post for the authenticated user",
     *     security={{"bearerAuth":{}}},
     *     requestBody={"$ref": "#/components/requestBodies/StorePostRequest"},
     *     @OA\Response(
     *         response=201,
     *         description="Post created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Post created successfully"),
     *             @OA\Property(property="data", type="object", ref="#/components/schemas/PostResource")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        try {
            $post = $this->postService->createPost($request->validated());

            return response()->json([
                'status' => 'success',
                'message' => 'Post created successfully',
                'data' => new PostResource($post)
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create post',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display  post
     *
     * @OA\Get(
     *     path="/api/v1/posts/{id}",
     *     tags={"Posts"},
     *     summary="Get specific post",
     *     description="Get a specific post by ID",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Post ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Post retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object", ref="#/components/schemas/PostResource")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Post not found"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function show(int $post_id): JsonResponse
    {
        $post = $this->postService->getPost($post_id);

        return response()->json([
            'status' => 'success',
            'data' => new PostResource($post)
        ]);
    }

    /**
     * Update  post
     *
     * @OA\Put(
     *     path="/api/v1/posts/{id}",
     *     tags={"Posts"},
     *     summary="Update a post",
     *     description="Update a specific post (only by the author)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Post ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     requestBody={"$ref": "#/components/requestBodies/UpdatePostRequest"},
     *     @OA\Response(
     *         response=200,
     *         description="Post updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Post updated successfully"),
     *             @OA\Property(property="data", type="object", ref="#/components/schemas/PostResource")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Post not found"),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function update(UpdatePostRequest $request, int $post_id): JsonResponse
    {
        $post = $this->postService->updatePost($post_id, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Post updated successfully',
            'data' => new PostResource($post)
        ]);
    }

    /**
     * Remove the specified post
     *
     * @OA\Delete(
     *     path="/api/v1/posts/{id}",
     *     tags={"Posts"},
     *     summary="Delete a post",
     *     description="Delete a specific post (only by the author)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Post ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Post deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Post deleted successfully")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Post not found"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function destroy(int $post_id): JsonResponse
    {
        $this->postService->deletePost($post_id);

        return response()->json([
            'status' => 'success',
            'message' => 'Post deleted successfully'
        ]);
    }

    /**
     * Get all active posts by user ID
     *
     * @OA\Get(
     *     path="/api/v1/users/{user_id}/posts",
     *     tags={"Posts"},
     *     summary="Get active posts by user ID",
     *     description="Get all active (published) posts created by  user",
     *     @OA\Parameter(
     *         name="user_id",
     *         in="path",
     *         description="User ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="page", in="query", required=false,
     *         @OA\Schema(type="string", default="1"),
     *         description="Page number"
     *     ),
     *     @OA\Parameter(
     *         name="per_page", in="query", required=false,
     *         description="Posts per page",
     *         @OA\Schema(type="string", default="15")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User's active posts retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", ref="#/components/schemas/PostCollection")
     *         )
     *     ),
     *     @OA\Response(response=404, description="User not found")
     * )
     */
    public function userPosts(GetPostRequest $request, int $user_id): JsonResponse
    {
        $posts = $this->postService->getActivePostsByUserId($user_id, $request->validated());

        return response()->json([
            'status' => 'success',
            'data' => new PostCollection($posts)
        ]);
    }
}
