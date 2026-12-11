<?php

namespace Tests\Feature;

use App\Filament\Pages\VideoClipSearch;
use App\Models\TranscriptSegment;
use App\Models\TranscriptWord;
use App\Models\User;
use App\Models\Video;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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
            ->assertSee('Results for', false)
            ->assertDontSee('class="hidden grid grid-cols-1', false)
            ->assertDontSee('Enter a keyword above to start searching.', false)
            ->assertDontSee('No clips found for', false);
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

    public function test_player_ui_finds_segments_through_transcript_words(): void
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
            ->assertSee('Results for', false)
            ->assertDontSee('No clips found for', false);
    }

    public function test_filament_clip_search_returns_scout_backed_clip_params(): void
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

        $this->actingAs($user);

        Livewire::test(VideoClipSearch::class)
            ->fillForm(['keyword' => 'searchable'])
            ->call('search')
            ->assertSet('params', [[
                'url' => $video->url,
                'start' => 1.0,
                'end' => 5.0,
                'title' => 'Test clip',
                'description' => 'a searchable transcript segment',
            ]]);
    }
}
