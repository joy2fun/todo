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
            ->assertDontSee('Results for', false);
    }

    public function test_player_ui_is_hidden_when_keyword_has_no_results(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('video-player', ['keyword' => 'missing-keyword']))
            ->assertOk()
            ->assertSee('class="hidden grid grid-cols-1', false)
            ->assertSee('No clips found for', false)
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
