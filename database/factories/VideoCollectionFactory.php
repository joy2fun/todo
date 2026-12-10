<?php

namespace Database\Factories;

use App\Models\VideoCollection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoCollection>
 */
class VideoCollectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->words(2, true),
            'path' => fake()->unique()->slug(),
        ];
    }
}
