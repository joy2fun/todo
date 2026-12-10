<?php

namespace Tests\Feature;

use App\Models\User;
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
}
