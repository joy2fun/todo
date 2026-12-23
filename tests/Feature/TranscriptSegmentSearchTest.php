<?php

namespace Tests\Feature;

use App\Models\TranscriptSegment;
use App\Models\Video;
use App\Models\VideoCollection;
use App\Services\VideoClipSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Scout\Builder as ScoutBuilder;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\Engine;
use Mockery;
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

    public function test_to_searchable_array_includes_the_video_collection_id(): void
    {
        $collection = VideoCollection::factory()->create();
        $video = Video::create([
            'video_collection_id' => $collection->id,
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
            'video_collection_id' => $collection->id,
        ], $segment->toSearchableArray());
    }

    public function test_it_applies_collection_filters_to_typesense_searches(): void
    {
        $capturedBuilder = null;

        $engine = Mockery::mock(Engine::class);
        $engine->shouldReceive('get')
            ->once()
            ->andReturnUsing(function (ScoutBuilder $builder) use (&$capturedBuilder) {
                $capturedBuilder = $builder;

                return collect();
            });

        app(EngineManager::class)->extend('typesense', fn (): Engine => $engine);
        config()->set('scout.driver', 'typesense');

        app(VideoClipSearchService::class)->search('curious', [4, 2, 4, '3', 'invalid']);

        $this->assertNotNull($capturedBuilder);
        $this->assertSame('"curious"', $capturedBuilder->query);
        $this->assertSame([2, 3, 4], $capturedBuilder->whereIns['video_collection_id']);
    }

    public function test_typesense_text_field_enables_stemming(): void
    {
        $fields = config('scout.typesense.model-settings.'.TranscriptSegment::class.'.collection-schema.fields');
        $textField = collect($fields)->firstWhere('name', 'text');

        $this->assertSame('string', $textField['type']);
        $this->assertTrue($textField['stem']);
    }
}
