<?php

namespace App\Services\Comments;

use App\Enums\PostStatus;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CommentService
{
    /**
     * Get paginated comments for post with filters
     */
    public function getPostComments(int $post_id, array $data = []): LengthAwarePaginator
    {
        $post = Post::find($post_id);
        if (!$post) {
            throw new ModelNotFoundException('Post not found');
        }

        $query = Comment::with('user', 'replies')
            ->where('commentable_type', Post::class)
            ->where('commentable_id', $post_id)
            ->orderBy('created_at', 'desc');

        $per_page = $data['per_page'] ?? config('posts.posts_per_page', 15);

        if (isset($data['search'])) {
            $search_phrase = $data['search'];
            $query->where(function ($search_query) use ($search_phrase) {
                $search_query->where('body', 'LIKE', '%' . $search_phrase . '%');
            });
        }
        return $query->paginate($per_page);
    }

    /**
     * Get single comment by id (only current user's comments)
     */
    public function getComment(int $comment_id): Comment
    {
        $comment = Comment::with('user', 'commentable', 'replies')->find($comment_id);

        if (!$comment) {
            throw new ModelNotFoundException('Comment not found');
        }

        if ($comment->user_id !== auth()->id()) {
            throw new AccessDeniedHttpException('Access denied to this comment');
        }

        return $comment;
    }

    /**
     * Create new comment for a post
     */
    public function createPostComment(int $post_id, array $data): Comment
    {
        $post = Post::find($post_id);
        if (!$post) {
            throw new ModelNotFoundException('Post not found');
        }
        $comment_data = [
            'body' => $data['body'],
            'user_id' => auth()->id(),
            'commentable_type' => Post::class,
            'commentable_id' => $post_id,
        ];
        return Comment::create($comment_data);
    }

    /**
     * Create reply to existing comment
     */
    public function createCommentReply(int $comment_id, array $data): Comment
    {
        $comment = Comment::find($comment_id);
        if (!$comment) {
            throw new ModelNotFoundException('Comment not found');
        }
        $comment_data = [
            'body' => $data['body'],
            'user_id' => auth()->id(),
            'commentable_type' => Comment::class,
            'commentable_id' => $comment_id,
        ];
        return Comment::create($comment_data);
    }

    /**
     * Update existing comment
     */
    public function updateComment(int $comment_id, array $data): Comment
    {
        $comment = $this->getComment($comment_id);
        $comment->update($data);
        return $comment;
    }

    /**
     * Delete comment
     */
    public function deleteComment(int $comment_id): bool
    {
        $comment = $this->getComment($comment_id);
        return $comment->delete();
    }

    /**
     * Get all comments by user id to active posts (public)
     */
    public function getUserCommentsToActivePosts(int $user_id, array $data = []): LengthAwarePaginator
    {
        $user = User::find($user_id);
        if (!$user) {
            throw new ModelNotFoundException('User not found');
        }
        $per_page = $data['per_page'] ?? config('posts.posts_per_page', 15);

        $query = Comment::with('user', 'commentable')
            ->join('posts', 'comments.commentable_id', '=', 'posts.id')
            ->where('comments.user_id', $user_id)
            ->where('comments.commentable_type', Post::class)
            ->where('posts.status', 'active')
            ->select('comments.*')
            ->orderBy('comments.created_at', 'desc');

        if (isset($data['search'])) {
            $search_phrase = $data['search'];
            $query->where(function ($search_query) use ($search_phrase) {
                $search_query->where('comments.body', 'LIKE', '%' . $search_phrase . '%');
            });
        }
        return $query->paginate($per_page);
    }
    /**
     * Get all replies comment (public)
     */
    public function getCommentReplies(int $comment_id, array $data = []): LengthAwarePaginator
    {
        $comment = Comment::find($comment_id);
        if (!$comment) {
            throw new ModelNotFoundException('Comment not found');
        }
        $per_page = $data['per_page'] ?? config('posts.posts_per_page', 15);

        $query = Comment::with('user', 'replies')
            ->where('commentable_type', Comment::class)
            ->where('commentable_id', $comment_id)
            ->orderBy('created_at', 'asc');

        if (isset($data['search'])) {
            $search_phrase = $data['search'];
            $query->where(function ($search_query) use ($search_phrase) {
                $search_query->where('body', 'LIKE', '%' . $search_phrase . '%');
            });
        }
        return $query->paginate($per_page);
    }

    /**
     * Get all comments created by current user
     */
    public function getMyComments(array $data = []): LengthAwarePaginator
    {
        $per_page = $data['per_page'] ?? config('posts.posts_per_page', 15);

        $query = Comment::with('user', 'commentable')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc');

        if (isset($data['search'])) {
            $search_phrase = $data['search'];
            $query->where(function ($search_query) use ($search_phrase) {
                $search_query->where('body', 'LIKE', '%' . $search_phrase . '%');
            });
        }
        return $query->paginate($per_page);
    }

}
