<?php

namespace Tests\Feature;

use App\Models\TranscriptSegment;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Scout\EngineManager;
use Tests\TestCase;

class TranscriptSegmentSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('scout.driver', 'collection');
        app(EngineManager::class)->engine('collection')->flush(TranscriptSegment::class);
    }

    public function test_it_indexes_and_searches_transcript_segment_text(): void
    {
        $video = Video::create([
            's3_key' => 'episode.mp4',
            'title' => 'Episode',
            'duration_ms' => 10_000,
        ]);

        $matchingSegment = TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => 0,
            'end_ms' => 1_000,
            'text' => 'Hello curious George',
        ]);

        $otherSegment = TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => 1_000,
            'end_ms' => 2_000,
            'text' => 'Goodbye everyone',
        ]);

        $results = TranscriptSegment::search('curious')->get();

        $this->assertTrue($results->contains($matchingSegment));
        $this->assertFalse($results->contains($otherSegment));
    }

    public function test_to_searchable_array_only_includes_id_and_text(): void
    {
        $video = Video::create([
            's3_key' => 'episode.mp4',
            'title' => 'Episode',
            'duration_ms' => 10_000,
        ]);

        $segment = TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => 0,
            'end_ms' => 1_000,
            'text' => 'Hello curious George',
        ]);

        $this->assertSame([
            'id' => (string) $segment->id,
            'text' => 'Hello curious George',
        ], $segment->toSearchableArray());
    }
}
