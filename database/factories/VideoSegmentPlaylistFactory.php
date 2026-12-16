<?php

namespace Database\Factories;

use App\Models\VideoSegmentPlaylist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoSegmentPlaylist>
 */
class VideoSegmentPlaylistFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
