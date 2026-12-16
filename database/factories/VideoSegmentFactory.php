<?php

namespace Database\Factories;

use App\Models\VideoSegment;
use App\Models\VideoSegmentPlaylist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoSegment>
 */
class VideoSegmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'video_segment_playlist_id' => VideoSegmentPlaylist::factory(),
            'video_collection_id' => null,
            'video_id' => fake()->numberBetween(1, 999999),
            'segment_id' => fake()->numberBetween(1, 999999),
            'url' => fake()->url(),
            'start' => fake()->numberBetween(0, 60),
            'end' => fn (array $attributes): int => (int) $attributes['start'] + fake()->numberBetween(1, 30),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->sentence(),
            'sort_order' => 0,
        ];
    }
}
