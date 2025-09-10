<?php

namespace App\Services\Posts;

use App\Models\Post;
use App\Models\User;
use App\Enums\PostStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PostService
{
    /**
     * Get paginated posts with optional filters
     */
    public function getPosts(array $data = []): LengthAwarePaginator
    {
        $query = Post::with('user')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc');

        $posts_per_page = $data['per_page'] ?? config('posts.posts_per_page', 15);

        if (isset($data['search'])) {
            $search_phrase = $data['search'];
            $query->where(function ($search_query) use ($search_phrase) {
                $search_query->where('body', 'LIKE', '%' . $search_phrase . '%');
            });
        }
        if (isset($data['filters'])) {
            $filters = $data['filters'];
            if (isset($filters['status']) && is_array($filters['status'])) {
                $query->whereIn('status', $filters['status']);
            }
        }
        return $query->paginate($posts_per_page);
    }

    /**
     * Get single post by id (only current user's posts)
     */
    public function getPost(int $post_id): Post
    {
        return Post::with('user', 'comments')
            ->where('user_id', auth()->id())
            ->findOrFail($post_id);
    }
    /**
     * Create new post
     */
    public function createPost(array $data): Post
    {
        $post_data = [
            'body' => $data['body'],
            'status' => $data['status'] ?? PostStatus::DRAFT->value,
            'user_id' => auth()->id(),
        ];

        return Post::create($post_data);
    }

    /**
     * Update existing post
     */
    public function updatePost($post_id, array $data): Post
    {
        $post = $this->getPost($post_id);
        $post->update($data);
        return $post;
    }

    /**
     * Delete post
     */
    public function deletePost($post_id): bool
    {
        $post = $this->getPost($post_id);
        return $post->delete();
    }

    /**
     * Get all active posts by user id (public posts)
     */
    public function getActivePostsByUserId(int $user_id, array $data = []): LengthAwarePaginator
    {
        $per_page = $data['per_page'] ?? config('posts.posts_per_page', 15);

        return Post::where('user_id', $user_id)
            ->active()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->paginate($per_page);
    }

}
