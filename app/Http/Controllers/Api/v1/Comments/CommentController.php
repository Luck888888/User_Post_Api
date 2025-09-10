<?php

namespace App\Http\Controllers\Api\v1\Comments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comments\StoreCommentRequest;
use App\Http\Requests\Comments\UpdateCommentRequest;
use App\Http\Requests\Comments\GetCommentRequest;
use App\Http\Resources\Comments\CommentResource;
use App\Http\Resources\Comments\CommentCollection;
use App\Services\Comments\CommentService;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    protected CommentService $commentService;

    public function __construct(CommentService $commentService)
    {
        $this->commentService = $commentService;
    }

    /**
     * Display a listing of comments for  post
     *
     * @OA\Get(
     *     path="/api/v1/posts/{post_id}/comments",
     *     tags={"Comments"},
     *     summary="Get comments for  post",
     *     description="Get paginated list of comments for  post with optional search",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="post_id",
     *         in="path",
     *         description="Post ID",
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
     *         description="Comments per page",
     *         @OA\Schema(type="string", default="15")
     *     ),
     *     @OA\Parameter(
     *         name="search", in="query", required=false,
     *         description="Search in comment content. Requirements: min 3 symbols",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Comments retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", ref="#/components/schemas/CommentCollection")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Post not found")
     * )
     */
    public function index(GetCommentRequest $request, int $post_id): JsonResponse
    {
        $comments = $this->commentService->getPostComments($post_id, $request->validated());

        return response()->json([
            'status' => 'success',
            'data' => new CommentCollection($comments)
        ]);
    }

    /**
     * Display comment
     *
     * @OA\Get(
     *     path="/api/v1/comments/{comment_id}",
     *     tags={"Comments"},
     *     summary="Get specific comment",
     *     description="Get  comment by ID (only own comments)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="comment_id",
     *         in="path",
     *         description="Comment ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Comment retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object", ref="#/components/schemas/CommentResource")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Comment not found"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function show(int $comment_id): JsonResponse
    {
        $comment = $this->commentService->getComment($comment_id);

        return response()->json([
            'status' => 'success',
            'data' => new CommentResource($comment)
        ]);
    }

    /**
     * Store new created comment for a post
     *
     * @OA\Post(
     *     path="/api/v1/posts/{post_id}/comments",
     *     tags={"Comments"},
     *     summary="Create a new comment for a post",
     *     description="Create a new comment for the specified post by authenticated user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="post_id",
     *         in="path",
     *         description="Post ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     requestBody={"$ref": "#/components/requestBodies/StoreCommentRequest"},
     *     @OA\Response(
     *         response=201,
     *         description="Comment created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Comment created successfully"),
     *             @OA\Property(property="data", type="object", ref="#/components/schemas/CommentResource")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Post not found")
     * )
     */
    public function store(StoreCommentRequest $request, int $post_id): JsonResponse
    {
        $comment = $this->commentService->createPostComment($post_id, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Comment created successfully',
            'data' => new CommentResource($comment)
        ], 201);
    }

    /**
     * Store a reply to existing comment
     *
     * @OA\Post(
     *     path="/api/v1/comments/{comment_id}/replies",
     *     tags={"Comments"},
     *     summary="Create a reply to a comment",
     *     description="Create a new reply to existing comment by auth user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="comment_id",
     *         in="path",
     *         description="Comment ID to reply to",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     requestBody={"$ref": "#/components/requestBodies/StoreCommentRequest"},
     *     @OA\Response(
     *         response=201,
     *         description="Reply created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Reply created successfully"),
     *             @OA\Property(property="data", type="object", ref="#/components/schemas/CommentResource")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=401, description="Unauthenticated"),
     *     @OA\Response(response=404, description="Comment not found")
     * )
     */
    public function storeReply(StoreCommentRequest $request, int $comment_id): JsonResponse
    {
        $reply = $this->commentService->createCommentReply($comment_id, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Reply created successfully',
            'data' => new CommentResource($reply)
        ], 201);
    }

    /**
     * Get all comments created by auth user
     *
     * @OA\Get(
     *     path="/api/v1/my-comments",
     *     tags={"Comments"},
     *     summary="Get current user's all comments",
     *     description="Get paginated list of all comments created by auth user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page", in="query", required=false,
     *         @OA\Schema(type="string", default="1"),
     *         description="Page number"
     *     ),
     *     @OA\Parameter(
     *         name="per_page", in="query", required=false,
     *         description="Comments per page",
     *         @OA\Schema(type="string", default="15")
     *     ),
     *     @OA\Parameter(
     *         name="search", in="query", required=false,
     *         description="Search in comment content. Requirements: min 3 symbols",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User's all comments retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", ref="#/components/schemas/CommentCollection")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function myComments(GetCommentRequest $request): JsonResponse
    {
        $comments = $this->commentService->getMyComments($request->validated());

        return response()->json([
            'status' => 'success',
            'data' => new CommentCollection($comments)
        ]);
    }
    /**
     * Update comment
     *
     * @OA\Put(
     *     path="/api/v1/comments/{comment_id}",
     *     tags={"Comments"},
     *     summary="Update a comment",
     *     description="Update comment (only by the author)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="comment_id",
     *         in="path",
     *         description="Comment ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     requestBody={"$ref": "#/components/requestBodies/UpdateCommentRequest"},
     *     @OA\Response(
     *         response=200,
     *         description="Comment updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Comment updated successfully"),
     *             @OA\Property(property="data", type="object", ref="#/components/schemas/CommentResource")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Comment not found"),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function update(UpdateCommentRequest $request, int $comment_id): JsonResponse
    {
        $comment = $this->commentService->updateComment($comment_id, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Comment updated successfully',
            'data' => new CommentResource($comment)
        ]);
    }

    /**
     * Remove comment
     *
     * @OA\Delete(
     *     path="/api/v1/comments/{comment_id}",
     *     tags={"Comments"},
     *     summary="Delete a comment",
     *     description="Delete  comment (only by the author)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="comment_id",
     *         in="path",
     *         description="Comment ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Comment deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Comment deleted successfully")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Comment not found"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function destroy(int $comment_id): JsonResponse
    {
        $this->commentService->deleteComment($comment_id);

        return response()->json([
            'status' => 'success',
            'message' => 'Comment deleted successfully'
        ], 204);
    }

    /**
     * Get all comments by user ID to active posts (public)
     *
     * @OA\Get(
     *     path="/api/v1/users/{user_id}/comments",
     *     tags={"Comments"},
     *     summary="Get user's comments to active posts",
     *     description="Get all comments by user to active posts only",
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
     *         description="Comments per page",
     *         @OA\Schema(type="string", default="15")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User's comments to active posts retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", ref="#/components/schemas/CommentCollection")
     *         )
     *     )
     * )
     */
    public function userCommentsToActivePosts(GetCommentRequest $request, int $user_id): JsonResponse
    {
        $comments = $this->commentService->getUserCommentsToActivePosts($user_id, $request->validated());

        return response()->json([
            'status' => 'success',
            'data' => new CommentCollection($comments)
        ]);
    }

    /**
     * Get all replies comment (public)
     *
     * @OA\Get(
     *     path="/api/v1/comments/{comment_id}/replies",
     *     tags={"Comments"},
     *     summary="Get replies to a comment",
     *     description="Get all replies to a specific comment",
     *     @OA\Parameter(
     *         name="comment_id",
     *         in="path",
     *         description="Comment ID",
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
     *         description="Replies per page",
     *         @OA\Schema(type="string", default="15")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Comment replies retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", ref="#/components/schemas/CommentCollection")
     *         )
     *     )
     * )
     */
    public function commentReplies(GetCommentRequest $request, int $comment_id): JsonResponse
    {
        $replies = $this->commentService->getCommentReplies($comment_id, $request->validated());

        return response()->json([
            'status' => 'success',
            'data' => new CommentCollection($replies)
        ]);
    }

}
