<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Comment>
 */
class CommentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'body' => $this->faker->paragraph(),
            'user_id' => User::factory(),
            'commentable_type' => Post::class,
            'commentable_id' => Post::factory(),
        ];
    }

    /**
     * Create a comment that is a reply to another comment
     */
    public function reply(): static
    {
        return $this->state(fn (array $attributes) => [
            'commentable_type' => Comment::class,
            'commentable_id' => Comment::factory(),
        ]);
    }
}
