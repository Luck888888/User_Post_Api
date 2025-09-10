<?php

namespace Tests\Feature\Api\v1;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Testing\Fluent\AssertableJson;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommentControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $user;
    protected Post $post;
    protected Comment $comment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->post = Post::factory()->active()->create(['user_id' => $this->user->id]);
        $this->comment = Comment::factory()->create([
            'user_id' => $this->user->id,
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);
    }

    /**
     * Test listing comments for a post (authenticated user)
     */
    public function test_can_list_post_comments_when_authenticated(): void
    {
        Sanctum::actingAs($this->user);

        Comment::factory()->count(3)->create([
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);
        $response = $this->getJson("/api/v1/posts/{$this->post->id}/comments");

        $response->assertStatus(200)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data.data', 4)
                    ->has('data.meta.current_page')
                    ->has('data.meta.total')
                    ->has('data.data.0', fn(AssertableJson $json) =>
                        $json->has('id')
                            ->has('body')
                            ->has('user')
                            ->has('is_reply')
                            ->has('created_at')
                            ->has('updated_at')
                            ->etc()
                    )
                    ->etc()
            );
    }

    /**
     * Test listing comments for a post requires authentication
     */
    public function test_listing_post_comments_requires_authentication(): void
    {
        $response = $this->getJson("/api/v1/posts/{$this->post->id}/comments");

        $response->assertStatus(401);
    }

    /**
     * Test listing comments for non-existent post returns 404
     */
    public function test_listing_comments_for_non_existent_post_returns_404(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/v1/posts/999/comments");

        $response->assertStatus(404);
    }

    /**
     * Test listing comments with search functionality
     */
    public function test_can_search_comments(): void
    {
        Sanctum::actingAs($this->user);

        Comment::factory()->create([
            'body' => 'This is a unique comment',
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);

        $response = $this->getJson("/api/v1/posts/{$this->post->id}/comments?search=unique");

        $response->assertStatus(200)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data.data', 1)
                    ->where('data.data.0.body', 'This is a unique comment')
                    ->etc()
            );
    }

    /**
     * Test showing a comment (own comment)
     */
    public function test_can_show_own_comment(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/v1/comments/{$this->comment->id}");

        $response->assertStatus(200)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data')
                    ->where('data.id', $this->comment->id)
                    ->where('data.body', $this->comment->body)
                    ->where('data.user.id', $this->user->id)
                    ->etc()
            );
    }

    /**
     * Test showing comment requires authentication
     */
    public function test_showing_comment_requires_authentication(): void
    {
        $response = $this->getJson("/api/v1/comments/{$this->comment->id}");

        $response->assertStatus(401);
    }

    /**
     * Test cannot show other user's comment
     */
    public function test_cannot_show_other_user_comment(): void
    {
        $otherUser = User::factory()->create();
        $otherComment = Comment::factory()->create([
            'user_id' => $otherUser->id,
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);

        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/v1/comments/{$otherComment->id}");

        $response->assertStatus(403);
    }

    /**
     * Test showing non-existent comment returns 404
     */
    public function test_showing_non_existent_comment_returns_404(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/v1/comments/999");

        $response->assertStatus(404);
    }

    /**
     * Test creating a comment successfully
     */
    public function test_can_create_comment(): void
    {
        Sanctum::actingAs($this->user);

        $commentData = [
            'body' => 'This is a new comment'
        ];

        $response = $this->postJson("/api/v1/posts/{$this->post->id}/comments", $commentData);

        $response->assertStatus(201)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data')
                    ->where('data.body', $commentData['body'])
                    ->etc()
            );
        $this->assertDatabaseHas('comments', [
            'body' => $commentData['body'],
            'user_id' => $this->user->id,
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);
    }

    /**
     * Test creating comment requires authentication
     */
    public function test_creating_comment_requires_authentication(): void
    {
        $commentData = [
            'body' => 'This is a new comment'
        ];
        $response = $this->postJson("/api/v1/posts/{$this->post->id}/comments", $commentData);

        $response->assertStatus(401);
    }

    /**
     * Test creating comment with invalid data fails validation
     */
    public function test_creating_comment_with_invalid_data_fails_validation(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/v1/posts/{$this->post->id}/comments", [
            'body' => ''
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['body']);

        $response = $this->postJson("/api/v1/posts/{$this->post->id}/comments", [
            'body' => str_repeat('a', 1001)
        ]);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['body']);
    }

    /**
     * Test creating comment for non-existent post returns 404
     */
    public function test_creating_comment_for_non_existent_post_returns_404(): void
    {
        Sanctum::actingAs($this->user);

        $commentData = [
            'body' => 'This is a new comment'
        ];
        $response = $this->postJson("/api/v1/posts/999/comments", $commentData);

        $response->assertStatus(404);
    }

    /**
     * Test updating own comment successfully
     */
    public function test_can_update_own_comment(): void
    {
        Sanctum::actingAs($this->user);

        $updateData = [
            'body' => 'Updated comment content'
        ];
        $response = $this->putJson("/api/v1/comments/{$this->comment->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data')
                    ->where('data.id', $this->comment->id)
                    ->where('data.body', $updateData['body'])
                    ->where('data.user.id', $this->user->id)
                    ->etc()
            );
        $this->assertDatabaseHas('comments', [
            'id' => $this->comment->id,
            'body' => $updateData['body']
        ]);
    }

    /**
     * Test updating comment requires authentication
     */
    public function test_updating_comment_requires_authentication(): void
    {
        $updateData = [
            'body' => 'Updated comment content'
        ];
        $response = $this->putJson("/api/v1/comments/{$this->comment->id}", $updateData);

        $response->assertStatus(401);
    }

    /**
     * Test cannot update other user's comment
     */
    public function test_cannot_update_other_user_comment(): void
    {
        $otherUser = User::factory()->create();
        $otherComment = Comment::factory()->create([
            'user_id' => $otherUser->id,
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);
        Sanctum::actingAs($this->user);
        $updateData = [
            'body' => 'Updated comment content'
        ];
        $response = $this->putJson("/api/v1/comments/{$otherComment->id}", $updateData);

        $response->assertStatus(403);
    }

    /**
     * Test updating comment with invalid data fails validation
     */
    public function test_updating_comment_with_invalid_data_fails_validation(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/v1/comments/{$this->comment->id}", [
            'body' => ''
        ]);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['body']);
    }

    /**
     * Test updating non-existent comment returns 404
     */
    public function test_updating_non_existent_comment_returns_404(): void
    {
        Sanctum::actingAs($this->user);

        $updateData = [
            'body' => 'Updated comment content'
        ];
        $response = $this->putJson("/api/v1/comments/999", $updateData);

        $response->assertStatus(404);
    }

    /**
     * Test deleting own comment successfully
     */
    public function test_can_delete_own_comment(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/v1/comments/{$this->comment->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('comments', [
            'id' => $this->comment->id
        ]);
    }

    /**
     * Test deleting comment requires authentication
     */
    public function test_deleting_comment_requires_authentication(): void
    {
        $response = $this->deleteJson("/api/v1/comments/{$this->comment->id}");

        $response->assertStatus(401);
    }

    /**
     * Test cannot delete other user's comment
     */
    public function test_cannot_delete_other_user_comment(): void
    {
        $otherUser = User::factory()->create();
        $otherComment = Comment::factory()->create([
            'user_id' => $otherUser->id,
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);

        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/v1/comments/{$otherComment->id}");

        $response->assertStatus(403);
    }

    /**
     * Test deleting non-existent comment returns 404
     */
    public function test_deleting_non_existent_comment_returns_404(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/v1/comments/999");

        $response->assertStatus(404);
    }

    /**
     * Test creating a reply to a comment
     */
    public function test_can_create_reply_to_comment(): void
    {
        Sanctum::actingAs($this->user);

        $replyData = [
            'body' => 'This is a reply to the comment'
        ];

        $response = $this->postJson("/api/v1/comments/{$this->comment->id}/replies", $replyData);

        $response->assertStatus(201)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data')
                    ->where('data.body', $replyData['body'])
                    ->etc()
            );

        $this->assertDatabaseHas('comments', [
            'body' => $replyData['body'],
            'user_id' => $this->user->id,
            'commentable_id' => $this->comment->id,
            'commentable_type' => Comment::class
        ]);
    }

    /**
     * Test creating reply requires authentication
     */
    public function test_creating_reply_requires_authentication(): void
    {
        $replyData = [
            'body' => 'This is a reply to the comment'
        ];

        $response = $this->postJson("/api/v1/comments/{$this->comment->id}/replies", $replyData);

        $response->assertStatus(401);
    }

    /**
     * Test creating reply for non-existent comment returns 404
     */
    public function test_creating_reply_for_non_existent_comment_returns_404(): void
    {
        Sanctum::actingAs($this->user);

        $replyData = [
            'body' => 'This is a reply to the comment'
        ];

        $response = $this->postJson("/api/v1/comments/999/replies", $replyData);

        $response->assertStatus(404);
    }

    /**
     * Test listing replies for a comment (public endpoint)
     */
    public function test_can_list_comment_replies_without_authentication(): void
    {
        Comment::factory()->count(3)->create([
            'commentable_id' => $this->comment->id,
            'commentable_type' => Comment::class
        ]);

        $response = $this->getJson("/api/v1/comments/{$this->comment->id}/replies");

        $response->assertStatus(200)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data.data', 3)
                    ->has('data.meta.current_page')
                    ->has('data.meta.total')
                    ->has('data.data.0', fn(AssertableJson $json) =>
                        $json->has('id')
                            ->has('body')
                            ->has('user')
                            ->has('is_reply')
                            ->has('created_at')
                            ->has('updated_at')
                            ->etc()
                    )
                    ->etc()
            );
    }

    /**
     * Test listing replies for non-existent comment returns 404
     */
    public function test_listing_replies_for_non_existent_comment_returns_404(): void
    {
        $response = $this->getJson("/api/v1/comments/999/replies");

        $response->assertStatus(404);
    }

    /**
     * Test listing current user's comments
     */
    public function test_can_list_current_user_comments(): void
    {
        Sanctum::actingAs($this->user);

        Comment::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);

        $otherUser = User::factory()->create();
        Comment::factory()->create([
            'user_id' => $otherUser->id,
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);

        $response = $this->getJson("/api/v1/my-comments");

        $response->assertStatus(200)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data.data', 3)
                    ->has('data.meta.current_page')
                    ->has('data.meta.total')
                    ->where('data.data.0.user.id', $this->user->id)
                    ->where('data.data.1.user.id', $this->user->id)
                    ->where('data.data.2.user.id', $this->user->id)
                    ->etc()
            );
    }

    /**
     * Test listing current user's comments requires authentication
     */
    public function test_listing_current_user_comments_requires_authentication(): void
    {
        $response = $this->getJson("/api/v1/my-comments");

        $response->assertStatus(401);
    }

    /**
     * Test listing any user's comments to active posts (public endpoint)
     */
    public function test_can_list_user_comments_to_active_posts_without_authentication(): void
    {
        $targetUser = User::factory()->create();

        $activePost = Post::factory()->active()->create();

        Comment::factory()->count(2)->create([
            'user_id' => $targetUser->id,
            'commentable_id' => $activePost->id,
            'commentable_type' => Post::class
        ]);
        $inactivePost = Post::factory()->inactive()->create();
        Comment::factory()->create([
            'user_id' => $targetUser->id,
            'commentable_id' => $inactivePost->id,
            'commentable_type' => Post::class
        ]);

        $response = $this->getJson("/api/v1/users/{$targetUser->id}/comments");

        $response->assertStatus(200)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data.data', 2)
                    ->has('data.meta.current_page')
                    ->has('data.meta.total')
                    ->where('data.data.0.user.id', $targetUser->id)
                    ->where('data.data.1.user.id', $targetUser->id)
                    ->etc()
            );
    }

    /**
     * Test listing user comments to active posts for non-existent user returns 404
     */
    public function test_listing_comments_for_non_existent_user_returns_404(): void
    {
        $response = $this->getJson("/api/v1/users/999/comments");

        $response->assertStatus(404);
    }

    /**
     * Test pagination works correctly for all endpoints
     */
    public function test_pagination_works_for_post_comments(): void
    {
        Sanctum::actingAs($this->user);

        Comment::factory()->count(25)->create([
            'commentable_id' => $this->post->id,
            'commentable_type' => Post::class
        ]);

        $response = $this->getJson("/api/v1/posts/{$this->post->id}/comments?per_page=10");

        $response->assertStatus(200)
            ->assertJson(fn(AssertableJson $json) =>
                $json->has('data.data', 10)
                    ->where('data.meta.current_page', 1)
                    ->where('data.meta.per_page', 10)
                    ->has('data.meta.total')
                    ->etc()
            );
    }
}
