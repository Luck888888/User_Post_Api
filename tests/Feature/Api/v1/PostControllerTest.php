<?php

namespace Tests\Feature\Api\v1;

use App\Models\User;
use App\Models\Post;
use App\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $anotherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->anotherUser = User::factory()->create();
    }

    /**
     * Test creating a post successfully
     */
    public function test_authenticated_user_can_create_post(): void
    {
        Sanctum::actingAs($this->user);

        $postData = [
            'body' => 'This is a test post content',
            'status' => PostStatus::ACTIVE->value
        ];

        $response = $this->postJson('/api/v1/posts', $postData);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'status',
                     'message',
                     'data' => [
                         'id',
                         'body',
                         'status',
                         'status_label',
                         'is_active',
                         'created_at',
                         'updated_at'
                     ]
                 ])
                 ->assertJsonFragment([
                     'status' => 'success',
                     'message' => 'Post created successfully',
                     'body' => 'This is a test post content',
                     'status' => PostStatus::ACTIVE->value
                 ]);
        $this->assertDatabaseHas('posts', [
            'body' => 'This is a test post content',
            'status' => PostStatus::ACTIVE->value,
            'user_id' => $this->user->id
        ]);
    }

    /**
     * Test unauthenticated user cannot create post
     */
    public function test_unauthenticated_user_cannot_create_post(): void
    {
        $postData = [
            'body' => 'This should fail',
            'status' => PostStatus::ACTIVE->value
        ];

        $response = $this->postJson('/api/v1/posts', $postData);

        $response->assertStatus(401);

        $this->assertDatabaseMissing('posts', [
            'body' => 'This should fail'
        ]);
    }

    /**
     * Test creating post with validation errors
     */
    public function test_create_post_validation_errors(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/v1/posts', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['body']);

        $response = $this->postJson('/api/v1/posts', [
            'body' => 'Valid content',
            'status' => 'invalid_status'
        ]);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['status']);
    }

    /**
     * Test getting user's own posts
     */
    public function test_user_can_get_own_posts(): void
    {
        Sanctum::actingAs($this->user);

        $userPosts = Post::factory(3)->create(['user_id' => $this->user->id]);
        Post::factory(2)->create(['user_id' => $this->anotherUser->id]);
        $response = $this->getJson('/api/v1/posts');
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         'data' => [
                             '*' => [
                                 'id',
                                 'body',
                                 'status',
                                 'created_at',
                                 'updated_at'
                             ]
                         ],
                         'meta'
                     ]
                 ])
                 ->assertJsonFragment(['status' => 'success']);
        $responseData = $response->json('data.data');
        $this->assertCount(3, $responseData);
        foreach ($responseData as $post) {
            $this->assertEquals($this->user->id, $post['user']['id']);
        }
    }

    /**
     * Test getting single post (own post)
     */
    public function test_user_can_get_own_post(): void
    {
        Sanctum::actingAs($this->user);

        $post = Post::factory()->create(['user_id' => $this->user->id]);

        $response = $this->getJson("/api/v1/posts/{$post->id}");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         'id',
                         'body',
                         'status',
                         'user',
                         'created_at',
                         'updated_at'
                     ]
                 ])
                 ->assertJsonFragment([
                     'status' => 'success',
                     'id' => $post->id,
                     'body' => $post->body
                 ]);
    }

    /**
     * Test cannot get another user's post
     */
    public function test_user_cannot_get_another_users_post(): void
    {
        Sanctum::actingAs($this->user);

        $anotherUserPost = Post::factory()->create(['user_id' => $this->anotherUser->id]);

        $response = $this->getJson("/api/v1/posts/{$anotherUserPost->id}");

        $response->assertStatus(404);
    }

    /**
     * Test updating own post
     */
    public function test_user_can_update_own_post(): void
    {
        Sanctum::actingAs($this->user);

        $post = Post::factory()->create(['user_id' => $this->user->id]);

        $updateData = [
            'body' => 'Updated post content',
            'status' => PostStatus::DRAFT->value
        ];
        $response = $this->putJson("/api/v1/posts/{$post->id}", $updateData);
        $response->assertStatus(200)
                 ->assertJsonFragment([
                     'status' => 'success',
                     'message' => 'Post updated successfully',
                     'body' => 'Updated post content',
                     'status' => PostStatus::DRAFT->value
                 ]);
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'body' => 'Updated post content',
            'status' => PostStatus::DRAFT->value
        ]);
    }

    /**
     * Test cannot update another user's post
     */
    public function test_user_cannot_update_another_users_post(): void
    {
        Sanctum::actingAs($this->user);

        $anotherUserPost = Post::factory()->create(['user_id' => $this->anotherUser->id]);

        $response = $this->putJson("/api/v1/posts/{$anotherUserPost->id}", [
            'body' => 'Should not update'
        ]);
        $response->assertStatus(404);
        $this->assertDatabaseMissing('posts', [
            'id' => $anotherUserPost->id,
            'body' => 'Should not update'
        ]);
    }

    /**
     * Test deleting own post
     */
    public function test_user_can_delete_own_post(): void
    {
        Sanctum::actingAs($this->user);

        $post = Post::factory()->create(['user_id' => $this->user->id]);

        $response = $this->deleteJson("/api/v1/posts/{$post->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment([
                     'status' => 'success',
                     'message' => 'Post deleted successfully'
                 ]);
        $this->assertDatabaseMissing('posts', [
            'id' => $post->id
        ]);
    }

    /**
     * Test cannot delete another user's post
     */
    public function test_user_cannot_delete_another_users_post(): void
    {
        Sanctum::actingAs($this->user);

        $anotherUserPost = Post::factory()->create(['user_id' => $this->anotherUser->id]);

        $response = $this->deleteJson("/api/v1/posts/{$anotherUserPost->id}");

        $response->assertStatus(404);

        $this->assertDatabaseHas('posts', [
            'id' => $anotherUserPost->id
        ]);
    }

    /**
     * Test public endpoint for getting user's active posts
     */
    public function test_public_can_get_user_active_posts(): void
    {
        $activePosts = Post::factory(2)->create([
            'user_id' => $this->user->id,
            'status' => PostStatus::ACTIVE
        ]);

        $draftPosts = Post::factory(1)->create([
            'user_id' => $this->user->id,
            'status' => PostStatus::DRAFT
        ]);

        $response = $this->getJson("/api/v1/users/{$this->user->id}/posts");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         'data' => [
                             '*' => [
                                 'id',
                                 'body',
                                 'status',
                                 'user',
                                 'created_at',
                                 'updated_at'
                             ]
                         ]
                     ]
                 ]);
        $responseData = $response->json('data.data');
        $this->assertCount(2, $responseData);
        foreach ($responseData as $post) {
            $this->assertEquals(PostStatus::ACTIVE->value, $post['status']);
        }
    }
}
