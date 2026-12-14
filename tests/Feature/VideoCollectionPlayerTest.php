<?php

namespace Tests\Feature;

use App\Models\TranscriptSegment;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class VideoCollectionPlayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_filament_login_page(): void
    {
        $collection = VideoCollection::factory()->create();

        $this->get(route('video-collection-player', $collection))
            ->assertRedirect(route('filament.chiao.auth.login'));
    }

    public function test_users_without_panel_access_cannot_view_the_collection_player(): void
    {
        $collection = VideoCollection::factory()->create();
        /** @var User $user */
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('canAccessPanel')
            ->andReturnFalse();

        $this->actingAs($user)
            ->get(route('video-collection-player', $collection))
            ->assertForbidden();
    }

    public function test_collection_player_only_loads_videos_and_segments_from_the_requested_collection(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $collection = VideoCollection::factory()->create(['title' => 'Bound Collection']);
        $otherCollection = VideoCollection::factory()->create(['title' => 'Other Collection']);

        $video = $this->createVideo($collection, 'Collection video', 'collection-video.mp4');
        $otherVideo = $this->createVideo($otherCollection, 'Other collection video', 'other-video.mp4');
        $this->createSegment($video, 1_000, 5_000, 'first caption');
        $this->createSegment($video, 5_000, 9_000, 'second caption');
        $this->createSegment($otherVideo, 1_000, 5_000, 'other caption');

        $this->actingAs($user)
            ->get(route('video-collection-player', $collection))
            ->assertOk()
            ->assertSee('Bound Collection', false)
            ->assertSee('"title":"Collection video"', false)
            ->assertDontSee('"title":"Other collection video"', false)
            ->assertSee('"text":"first caption"', false)
            ->assertSee('"text":"second caption"', false)
            ->assertDontSee('"text":"other caption"', false)
            ->assertDontSee('id="keyword-search"', false)
            ->assertSee('title="Previous segment (P)"', false)
            ->assertSee('title="Next segment (N)"', false)
            ->assertSee('title="Back 5 seconds (B)"', false)
            ->assertSee('btnBackFive.addEventListener("click", () => seekBySeconds(-5))', false)
            ->assertSee('id="active-caption"', false)
            ->assertSee('function goToNextSegment', false);
    }

    public function test_initial_video_and_segment_come_from_url_parameters(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $collection = VideoCollection::factory()->create();
        $firstVideo = $this->createVideo($collection, 'First video', 'first.mp4');
        $secondVideo = $this->createVideo($collection, 'Second video', 'second.mp4');
        $this->createSegment($firstVideo, 1_000, 5_000, 'first video caption');
        $secondSegment = $this->createSegment($secondVideo, 10_000, 15_000, 'selected caption');
        $this->createSegment($secondVideo, 15_000, 20_000, 'later caption');

        $this->actingAs($user)
            ->get(route('video-collection-player', [
                'videoCollection' => $collection,
                'video' => $secondVideo->id,
                'segment' => $secondSegment->id,
            ]))
            ->assertOk()
            ->assertSee('"title":"Second video"', false)
            ->assertSee('const initialVideoId = '.$secondVideo->id, false)
            ->assertSee('const initialSegmentId = '.$secondSegment->id, false)
            ->assertSee('"text":"selected caption"', false);
    }

    public function test_caption_follows_the_timeline_and_segments_only_move_manually(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $collection = VideoCollection::factory()->create();
        $video = $this->createVideo($collection, 'Caption video', 'caption-video.mp4');
        $this->createSegment($video, 1_000, 5_000, 'caption one');
        $this->createSegment($video, 5_000, 9_000, 'caption two');

        $this->actingAs($user)
            ->get(route('video-collection-player', $collection))
            ->assertOk()
            ->assertSee('function findActiveSegmentIndex', false)
            ->assertSee('function updateCaptionForTime', false)
            ->assertSee('const captionText = activeSegment ? (activeSegment.text || "") : "";', false)
            ->assertSee('player.on("timeupdate", () => updateCaptionForTime(player.currentTime()))', false)
            ->assertSee('player.on("seeked", () => updateCaptionForTime(player.currentTime()))', false)
            ->assertSee('function jumpToSegment', false)
            ->assertSee('function getControlSegmentIndex', false)
            ->assertSee('const targetIndex = getControlSegmentIndex(player.currentTime(), segments) + 1;', false)
            ->assertSee('const targetIndex = getControlSegmentIndex(player.currentTime(), segments) - 1;', false)
            ->assertSee('function findPreviousSegmentIndex', false)
            ->assertSee('return activeIndex > 0 ? activeIndex - 1 : null;', false)
            ->assertDontSee('if (startSec >= time - 0.05) break;', false)
            ->assertSee('const startSec = boundedSegmentIndex === null ? 0 :', false)
            ->assertDontSee('id="auto-advance-toggle"', false)
            ->assertDontSee('handleRangeBoundaryReached', false)
            ->assertDontSee('setInterval', false)
            ->assertDontSee('Between segments', false)
            ->assertDontSee('>Now playing<', false)
            ->assertDontSee('Transcript caption', false);
    }

    public function test_segment_controls_follow_last_active_segment_in_gaps(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $collection = VideoCollection::factory()->create();
        $video = $this->createVideo($collection, 'Gap video', 'gap-video.mp4');
        $this->createSegment($video, 1_000, 5_000, 'caption one');
        $this->createSegment($video, 7_000, 11_000, 'caption two');

        $this->actingAs($user)
            ->get(route('video-collection-player', $collection))
            ->assertOk()
            ->assertSee('let lastActiveSegmentIndex = null;', false)
            ->assertSee('if (activeIndex !== null) lastActiveSegmentIndex = activeIndex;', false)
            ->assertSee('if (lastActiveSegmentIndex !== null && lastActiveSegmentIndex < segments.length) return lastActiveSegmentIndex;', false)
            ->assertSee('lastActiveSegmentIndex = boundedSegmentIndex;', false)
            ->assertSee('const controlIndex = getControlSegmentIndex(time, segments);', false)
            ->assertSee('btnPrev.disabled = controlIndex <= 0;', false)
            ->assertSee('btnNext.disabled = controlIndex >= segments.length - 1;', false)
            ->assertDontSee('const activeIndex = findActiveSegmentIndex(player.currentTime());', false);
    }

    public function test_player_auto_plays_next_video_and_supports_fullscreen_and_caption_toggle(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $collection = VideoCollection::factory()->create();
        $video = $this->createVideo($collection, 'Player video', 'player-video.mp4');
        $this->createSegment($video, 1_000, 5_000, 'caption one');

        $this->actingAs($user)
            ->get(route('video-collection-player', $collection))
            ->assertOk()
            ->assertSee('loadVideoAtIndex(currentVideoIndex + 1, null, true)', false)
            ->assertSee('id="btn-fullscreen"', false)
            ->assertSee('title="Fullscreen"', false)
            ->assertSee('id="btn-caption-toggle"', false)
            ->assertSee('id="btn-caption-fullscreen"', false)
            ->assertSee('id="btn-exit-fullscreen"', false)
            ->assertSee('function toggleCaptions', false)
            ->assertSee('function setFullscreen', false)
            ->assertSee('captionPanel.classList.toggle("hidden", !captionsEnabled || !captionHasActiveSegment)', false)
            ->assertSee('let captionHasActiveSegment = false;', false)
            ->assertSee('const hasActiveSegment = activeSegment !== null;', false)
            ->assertSee('bg-slate-950/50', false)
            ->assertSee('rgba(2, 6, 23, 0.35)', false)
            ->assertSee('bottom: 3.25rem;', false)
            ->assertSee('width: 100%;', false)
            ->assertSee('height: auto;', false)
            ->assertSee('padding: 0.5rem 1rem;', false)
            ->assertSee('font-size: clamp(1.125rem, 2.1vw, 1.875rem);', false)
            ->assertDontSee('width: min(88vw, 72rem);', false)
            ->assertDontSee('backdrop-filter: blur(8px)', false)
            ->assertSee('body.collection-fullscreen #caption-panel', false)
            ->assertSee('event.key === "Escape" && isFullscreen', false);
    }

    public function test_collection_player_shows_an_empty_state_when_the_collection_has_no_videos(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $collection = VideoCollection::factory()->create();

        $this->actingAs($user)
            ->get(route('video-collection-player', $collection))
            ->assertOk()
            ->assertSee('No videos in this collection', false)
            ->assertSee('class="hidden grid grid-cols-1', false)
            ->assertSee('const videos = [];', false);
    }

    public function test_unknown_collections_return_not_found(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/video-collections/999999')
            ->assertNotFound();
    }

    private function createVideo(VideoCollection $collection, string $title, string $s3Key): Video
    {
        return Video::create([
            'video_collection_id' => $collection->id,
            's3_key' => $s3Key,
            'title' => $title,
            'duration_ms' => 60_000,
        ]);
    }

    private function createSegment(Video $video, int $startMs, int $endMs, string $text): TranscriptSegment
    {
        return TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => $startMs,
            'end_ms' => $endMs,
            'text' => $text,
        ]);
    }
}
