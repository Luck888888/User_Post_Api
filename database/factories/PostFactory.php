<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'body' => fake()->paragraph(),
            'status' => fake()->randomElement(PostStatus::cases())->value,
            'user_id' => User::factory(),
        ];
    }

    /**
     * Indicate that the post is active.
     */
    public function active(): self
    {
        return $this->state(fn () => [
            'status' => PostStatus::ACTIVE->value,
        ]);
    }

    /**
     * Indicate that the post is inactive.
     */
    public function inactive(): self
    {
        return $this->state(fn () => [
            'status' => PostStatus::INACTIVE->value,
        ]);
    }
}
