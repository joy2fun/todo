<?php

namespace Tests\Feature;

use App\Models\FavouriteFile;
use App\Models\TranscriptSegment;
use App\Models\Video;
use App\Models\VideoCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoSegmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_loads_all_captions_for_a_file_in_timeline_order(): void
    {
        $collection = VideoCollection::factory()->create(['path' => 'shows/curious-george']);
        $video = $this->createVideo($collection, 'episode.mp4');
        $first = TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => 0,
            'end_ms' => 1_500,
            'text' => 'First caption',
        ]);
        $second = TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => 2_000,
            'end_ms' => 4_250,
            'text' => 'Second caption',
        ]);

        $this->getJson('/api/file-details?'.http_build_query([
            'path' => 'shows/curious-george/episode.mp4',
        ]))
            ->assertOk()
            ->assertJsonPath('path', 'shows/curious-george/episode.mp4')
            ->assertJsonPath('video_id', $video->id)
            ->assertJsonCount(2, 'segments')
            ->assertJsonPath('segments.0.id', $first->id)
            ->assertJsonPath('segments.0.start_ms', 0)
            ->assertJsonPath('segments.0.end_ms', 1_500)
            ->assertJsonPath('segments.0.start', 0)
            ->assertJsonPath('segments.0.end', 1.5)
            ->assertJsonPath('segments.0.text', 'First caption')
            ->assertJsonPath('segments.1.id', $second->id)
            ->assertJsonPath('segments.1.start', 2)
            ->assertJsonPath('segments.1.end', 4.25)
            ->assertJsonPath('segments.1.text', 'Second caption');
    }

    public function test_it_returns_an_empty_list_when_the_video_has_no_segments(): void
    {
        $collection = VideoCollection::factory()->create();
        $video = $this->createVideo($collection, 'silent.mp4');

        $this->getJson('/api/file-details?'.http_build_query(['path' => 'silent.mp4']))
            ->assertOk()
            ->assertExactJson([
                'path' => 'silent.mp4',
                'is_favourite' => false,
                'video_id' => $video->id,
                'opening_end_ms' => null,
                'opening_end' => null,
                'ending_start_ms' => null,
                'ending_start' => null,
                'segments' => [],
            ]);
    }

    public function test_it_returns_an_empty_list_when_no_video_matches_the_file(): void
    {
        $this->getJson('/api/file-details?'.http_build_query(['path' => 'Music/unknown.mp3']))
            ->assertOk()
            ->assertExactJson([
                'path' => 'Music/unknown.mp3',
                'is_favourite' => false,
                'video_id' => null,
                'opening_end_ms' => null,
                'opening_end' => null,
                'ending_start_ms' => null,
                'ending_start' => null,
                'segments' => [],
            ]);
    }

    public function test_it_prefers_the_video_in_the_matching_collection_folder(): void
    {
        $collection = VideoCollection::factory()->create([
            'path' => 'shows/curious-george',
            'opening_end_ms' => 10_000,
        ]);
        $otherCollection = VideoCollection::factory()->create([
            'path' => 'shows/other',
            'opening_end_ms' => 20_000,
        ]);
        $matchingVideo = $this->createVideo($collection, 'episode.mp4');
        $otherVideo = $this->createVideo($otherCollection, 'episode.mp4');

        TranscriptSegment::create([
            'video_id' => $matchingVideo->id,
            'start_ms' => 0,
            'end_ms' => 1_000,
            'text' => 'Correct caption',
        ]);
        TranscriptSegment::create([
            'video_id' => $otherVideo->id,
            'start_ms' => 0,
            'end_ms' => 1_000,
            'text' => 'Wrong caption',
        ]);

        $this->getJson('/api/file-details?'.http_build_query([
            'path' => 'shows/curious-george/episode.mp4',
        ]))
            ->assertOk()
            ->assertJsonPath('video_id', $matchingVideo->id)
            ->assertJsonPath('opening_end_ms', 10_000)
            ->assertJsonCount(1, 'segments')
            ->assertJsonPath('segments.0.text', 'Correct caption');
    }

    public function test_it_includes_opening_and_ending_time_points_for_fast_seeking(): void
    {
        $collection = VideoCollection::factory()->create([
            'path' => 'shows/curious-george',
            'opening_end_ms' => 15_250,
            'ending_start_ms' => 1_200_000,
        ]);
        $video = $this->createVideo($collection, 'episode.mp4');

        $this->getJson('/api/file-details?'.http_build_query([
            'path' => 'shows/curious-george/episode.mp4',
        ]))
            ->assertOk()
            ->assertJsonPath('video_id', $video->id)
            ->assertJsonPath('opening_end_ms', 15_250)
            ->assertJsonPath('opening_end', 15.25)
            ->assertJsonPath('ending_start_ms', 1_200_000)
            ->assertJsonPath('ending_start', 1200);
    }

    public function test_it_includes_the_favourite_state_of_the_file(): void
    {
        $path = 'shows/curious-george/episode.mp4';
        $collection = VideoCollection::factory()->create(['path' => 'shows/curious-george']);
        $this->createVideo($collection, 'episode.mp4');

        $this->getJson('/api/file-details?'.http_build_query(['path' => $path]))
            ->assertOk()
            ->assertJsonPath('is_favourite', false);

        FavouriteFile::create([
            'path' => $path,
            'path_hash' => FavouriteFile::hashPath($path),
        ]);

        $this->getJson('/api/file-details?'.http_build_query(['path' => $path]))
            ->assertOk()
            ->assertJsonPath('is_favourite', true);
    }

    public function test_it_rejects_invalid_paths(): void
    {
        $this->getJson('/api/file-details?path=')
            ->assertStatus(400)
            ->assertJsonPath('message', 'The path is invalid.');

        $this->getJson('/api/file-details?path='.rawurlencode('../secret.mp4'))
            ->assertStatus(400)
            ->assertJsonPath('message', 'The path is invalid.');

        $this->getJson('/api/file-details')
            ->assertStatus(422)
            ->assertJsonValidationErrors('path');
    }

    private function createVideo(VideoCollection $collection, string $s3Key): Video
    {
        return Video::create([
            'video_collection_id' => $collection->id,
            's3_key' => $s3Key,
            'title' => pathinfo($s3Key, PATHINFO_FILENAME),
            'duration_ms' => 60_000,
        ]);
    }
}
