<?php

namespace Database\Factories;

use App\Models\Clip;
use App\Models\Playlist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Clip>
 */
class ClipFactory extends Factory
{
    protected $model = Clip::class;

    public function definition(): array
    {
        $start = fake()->numberBetween(0, 120);

        return [
            'playlist_id' => Playlist::factory(),
            'video_id' => fake()->regexify('[a-zA-Z0-9_-]{11}'),
            'start' => $start,
            'end' => $start + fake()->numberBetween(5, 30),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->sentence(),
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
