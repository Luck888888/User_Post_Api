<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\Auth\AuthController;
use App\Http\Controllers\Api\v1\Posts\PostController;
use App\Http\Controllers\Api\v1\Comments\CommentController;

Route::group(['prefix' => 'v1'], function () {
    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);

        Route::group(['middleware' => ['auth:sanctum']], function () {
            Route::post('logout', [AuthController::class, 'logout']);
        });
    });

    Route::prefix('users')->group(function () {
        Route::get('{user_id}/posts', [PostController::class, 'userPosts']);
        Route::get('{user_id}/comments', [CommentController::class, 'userCommentsToActivePosts']);
    });
    Route::get('comments/{comment_id}/replies', [CommentController::class, 'commentReplies']);

    Route::group(['middleware' => ['auth:sanctum']], function () {
        // Posts
        Route::apiResource('posts', PostController::class);
        // Posts comments
        Route::prefix('posts')->group(function () {
            Route::get('{post_id}/comments', [CommentController::class, 'index']);
            Route::post('{post_id}/comments', [CommentController::class, 'store']);
        });
        Route::get('my-comments', [CommentController::class, 'myComments']);

        // Comments
        Route::prefix('comments')->group(function () {
            Route::get('{comment_id}', [CommentController::class, 'show']);
            Route::put('{comment_id}', [CommentController::class, 'update']);
            Route::delete('{comment_id}', [CommentController::class, 'destroy']);
            Route::post('{comment_id}/replies', [CommentController::class, 'storeReply']);
        });
    });
});

