<?php

namespace Tests\Feature;

use App\Models\TranscriptSegment;
use App\Models\TranscriptWord;
use App\Models\Video;
use App\Models\VideoCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VideoCollectionDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_collection_cascades_to_videos_segments_and_words(): void
    {
        [$collection, $video, $segment, $word] = $this->createHierarchy();

        $collection->delete();

        $this->assertDatabaseMissing('video_collections', ['id' => $collection->id]);
        $this->assertDatabaseMissing('videos', ['id' => $video->id]);
        $this->assertDatabaseMissing('transcript_segments', ['id' => $segment->id]);
        $this->assertDatabaseMissing('transcript_words', ['id' => $word->id]);
    }

    public function test_raw_collection_deletion_cascades_to_child_rows(): void
    {
        [$collection, $video, $segment, $word] = $this->createHierarchy();

        DB::table('video_collections')->where('id', $collection->id)->delete();

        $this->assertDatabaseMissing('videos', ['id' => $video->id]);
        $this->assertDatabaseMissing('transcript_segments', ['id' => $segment->id]);
        $this->assertDatabaseMissing('transcript_words', ['id' => $word->id]);
    }

    public function test_deleting_a_collection_without_videos_succeeds(): void
    {
        $collection = VideoCollection::factory()->create();

        $collection->delete();

        $this->assertDatabaseMissing('video_collections', ['id' => $collection->id]);
    }

    /**
     * @return array{VideoCollection, Video, TranscriptSegment, TranscriptWord}
     */
    private function createHierarchy(): array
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

        $word = TranscriptWord::create([
            'video_id' => $video->id,
            'segment_id' => $segment->id,
            'word' => 'Hello',
            'normalized_word' => 'hello',
            'start_ms' => 0,
            'end_ms' => 1_000,
        ]);

        return [$collection, $video, $segment, $word];
    }
}
