<?php

namespace Tests\Feature;

use App\Models\TranscriptSegment;
use App\Models\TranscriptWord;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCollection;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class VideoClipPlayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_filament_login_page(): void
    {
        $this->get(route('video-player'))
            ->assertRedirect(route('filament.chiao.auth.login'));
    }

    public function test_filament_users_can_view_the_video_clips_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('video-player'))
            ->assertOk();
    }

    public function test_users_without_panel_access_cannot_view_the_video_clips_page(): void
    {
        /** @var User $user */
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('canAccessPanel')
            ->with(Mockery::type(Panel::class))
            ->andReturnFalse();

        $this->actingAs($user)
            ->get(route('video-player'))
            ->assertForbidden();
    }

    public function test_player_ui_is_hidden_when_no_keyword_is_provided(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('video-player'))
            ->assertOk()
            ->assertSee('class="hidden grid grid-cols-1', false)
            ->assertSee('Enter a keyword above to start searching.', false)
            ->assertDontSee('Results for', false)
            ->assertSee('items-center justify-start', false)
            ->assertSee('id="keyword-search"', false)
            ->assertDontSee('Timestamped Video Clip Search', false)
            ->assertSee('id="auto-advance-toggle"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertDontSee('id="range-progress-bar"', false)
            ->assertSee('title="Next clip (N)"', false)
            ->assertSee('title="Previous clip (P)"', false)
            ->assertSee('title="Play (Space)"', false)
            ->assertSee('function highlightKeyword', false)
            ->assertSee('function scrollActiveClipIntoView', false)
            ->assertSee('lg:sticky lg:top-20', false)
            ->assertSee('max-h-[min(540px,calc(100vh-13rem))]', false)
            ->assertSee('function disableAutoAdvance', false)
            ->assertSee('let hasExitedClipRange = false', false)
            ->assertSee('player.on("seeked", () => {', false)
            ->assertDontSee('Math.max(player.currentTime() + delta, startSec)', false)
            ->assertSee('id="seek-overlay"', false)
            ->assertSee('function showSeekOverlay', false)
            ->assertSee('videoWrapper.addEventListener("mouseenter"', false)
            ->assertSee('vjs.zencdn.net/8.10.0/video-js.css', false)
            ->assertSee('#video-wrapper:hover .video-js .vjs-control-bar', false)
            ->assertDontSee('id="active-index-badge"', false)
            ->assertDontSee('id="playlist-count"', false)
            ->assertDontSee('id="active-video-title"', false)
            ->assertDontSee('id="active-window-badge"', false)
            ->assertSee('id="active-video-desc" class="text-base', false);
    }

    public function test_player_ui_is_hidden_when_keyword_has_no_results(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('video-player', ['keyword' => 'missing-keyword']))
            ->assertOk()
            ->assertSee('class="hidden grid grid-cols-1', false)
            ->assertSee('No matching clips', false)
            ->assertSee('Try a different keyword or check the spelling.', false);
    }

    public function test_player_ui_is_visible_when_keyword_has_results(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $video = Video::create([
            's3_key' => 'clip.mp4',
            'title' => 'Test clip',
            'duration_ms' => 60000,
        ]);

        TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => 1000,
            'end_ms' => 5000,
            'text' => 'a searchable transcript segment',
        ]);

        $this->actingAs($user)
            ->get(route('video-player', ['keyword' => 'searchable']))
            ->assertOk()
            ->assertSee('clip(s) for', false)
            ->assertDontSee('class="hidden grid grid-cols-1', false)
            ->assertDontSee('Enter a keyword above to start searching.', false)
            ->assertDontSee('No matching clips', false);
    }

    public function test_keyword_is_passed_to_the_client_for_highlighting(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('video-player', ['keyword' => 'searchable']))
            ->assertOk()
            ->assertSee('const keyword = "searchable"', false);
    }

    public function test_keyword_is_escaped_before_reaching_the_client_script(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('video-player', ['keyword' => '</script><script>alert(1)</script>']))
            ->assertOk()
            ->assertDontSee('</script><script>alert(1)</script>', false)
            ->assertSee('const keyword = ', false);
    }

    public function test_player_ui_does_not_search_transcript_words(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $video = Video::create([
            's3_key' => 'clip.mp4',
            'title' => 'Test clip',
            'duration_ms' => 60000,
        ]);

        $segment = TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => 1000,
            'end_ms' => 5000,
            'text' => 'an unrelated transcript segment',
        ]);

        TranscriptWord::create([
            'video_id' => $video->id,
            'segment_id' => $segment->id,
            'word' => 'Bruno!',
            'normalized_word' => 'bruno',
            'start_ms' => 2000,
            'end_ms' => 2500,
        ]);

        $this->actingAs($user)
            ->get(route('video-player', ['keyword' => 'bruno']))
            ->assertOk()
            ->assertSee('No matching clips', false)
            ->assertDontSee('clip(s) for', false)
            ->assertSee('const params = [];', false);
    }

    public function test_search_covers_all_collections_by_default(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $firstCollection = VideoCollection::factory()->create(['title' => 'First Collection']);
        $secondCollection = VideoCollection::factory()->create(['title' => 'Second Collection']);

        $firstVideo = $this->createVideoInCollection($firstCollection, 'First video', 'first.mp4');
        $secondVideo = $this->createVideoInCollection($secondCollection, 'Second video', 'second.mp4');

        $this->createSegment($firstVideo, 'sharedkeyword in the first video');
        $this->createSegment($secondVideo, 'sharedkeyword in the second video');

        $this->actingAs($user)
            ->get(route('video-player', ['keyword' => 'sharedkeyword']))
            ->assertOk()
            ->assertSee('"title":"First video"', false)
            ->assertSee('"title":"Second video"', false)
            ->assertSee('name="collections[]" value="'.$firstCollection->id.'"', false)
            ->assertSee('name="collections[]" value="'.$secondCollection->id.'"', false)
            ->assertSee('Select all', false)
            ->assertSee('Clear', false)
            ->assertSee('No selection searches all collections.', false);
    }

    public function test_search_filters_by_selected_collections(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $firstCollection = VideoCollection::factory()->create(['title' => 'First Collection']);
        $secondCollection = VideoCollection::factory()->create(['title' => 'Second Collection']);
        $thirdCollection = VideoCollection::factory()->create(['title' => 'Third Collection']);

        $firstVideo = $this->createVideoInCollection($firstCollection, 'First video', 'first.mp4');
        $secondVideo = $this->createVideoInCollection($secondCollection, 'Second video', 'second.mp4');
        $thirdVideo = $this->createVideoInCollection($thirdCollection, 'Third video', 'third.mp4');

        $this->createSegment($firstVideo, 'sharedkeyword in the first video');
        $this->createSegment($secondVideo, 'sharedkeyword in the second video');
        $this->createSegment($thirdVideo, 'sharedkeyword in the third video');

        $this->actingAs($user)
            ->get(route('video-player', [
                'keyword' => 'sharedkeyword',
                'collections' => [$firstCollection->id, $secondCollection->id],
            ]))
            ->assertOk()
            ->assertSee('"title":"First video"', false)
            ->assertSee('"title":"Second video"', false)
            ->assertDontSee('"title":"Third video"', false)
            ->assertSee('name="collections[]" value="'.$firstCollection->id.'" checked', false)
            ->assertSee('name="collections[]" value="'.$secondCollection->id.'" checked', false)
            ->assertSee('name="collections[]" value="'.$thirdCollection->id.'"', false)
            ->assertDontSee('name="collections[]" value="'.$thirdCollection->id.'" checked', false);
    }

    public function test_collection_picker_renders_many_collections_in_a_responsive_grid(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $collections = VideoCollection::factory()->count(30)->create();

        $this->actingAs($user)
            ->get(route('video-player'))
            ->assertOk()
            ->assertSee('grid max-h-80 grid-cols-1 gap-2 overflow-y-auto pr-1 sm:grid-cols-2', false)
            ->assertSee('name="collections[]" value="'.$collections->first()->id.'"', false)
            ->assertSee('name="collections[]" value="'.$collections->last()->id.'"', false)
            ->assertSee('function setAllCollectionFilters', false);
    }

    public function test_controls_include_a_back_five_seconds_button(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('video-player'))
            ->assertOk()
            ->assertSee('id="btn-back-5"', false)
            ->assertSee('title="Back 5 seconds (B)"', false)
            ->assertSee('btnBackFive.addEventListener("click", () => seekBySeconds(-5))', false);
    }

    public function test_playlist_items_expose_collection_player_links(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $collection = VideoCollection::factory()->create(['title' => 'Linked Collection']);
        $video = $this->createVideoInCollection($collection, 'Linked video', 'linked.mp4');
        $segment = $this->createSegment($video, 'a linkable transcript segment');

        $this->actingAs($user)
            ->get(route('video-player', ['keyword' => 'linkable']))
            ->assertOk()
            ->assertSee('"segmentId":'.$segment->id, false)
            ->assertSee('"videoId":'.$video->id, false)
            ->assertSee('"collectionId":'.$collection->id, false)
            ->assertSee('__COLLECTION_ID__', false)
            ->assertSee('__VIDEO_ID__', false)
            ->assertSee('__SEGMENT_ID__', false)
            ->assertSee('Open this video in its collection player', false);
    }

    public function test_video_clips_navigation_item_links_to_the_player(): void
    {
        $item = collect(Filament::getPanel('chiao')->getNavigationItems())
            ->first(fn (NavigationItem $item): bool => $item->getLabel() === 'Video Clips');

        $this->assertNotNull($item);
        $this->assertSame(route('video-player'), $item->getUrl());
    }

    private function createVideoInCollection(VideoCollection $collection, string $title, string $s3Key): Video
    {
        return Video::create([
            'video_collection_id' => $collection->id,
            's3_key' => $s3Key,
            'title' => $title,
            'duration_ms' => 60_000,
        ]);
    }

    private function createSegment(Video $video, string $text): TranscriptSegment
    {
        return TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => 1_000,
            'end_ms' => 5_000,
            'text' => $text,
        ]);
    }
}
