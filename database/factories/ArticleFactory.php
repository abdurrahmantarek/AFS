<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ArticleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => rtrim($this->faker->sentence(6), '.'),
            'content' => $this->faker->paragraph(3),
            'status' => $this->faker->randomElement(['draft', 'published', 'archived']),
            'views' => $this->faker->numberBetween(0, 100000),
            'published_at' => $this->faker->boolean(70)
                ? $this->faker->dateTimeBetween('-3 years')
                : null,
        ];
    }

    public function published(): self
    {
        return $this->state(fn () => [
            'status' => 'published',
            'published_at' => $this->faker->dateTimeBetween('-3 years'),
        ]);
    }
}
