<?php

namespace Tests\Feature;

use App\Models\FavouriteFile;
use App\Models\PlaybackHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlaybackHistoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => '/files']);
        $this->freezeTime();
    }

    public function test_it_adds_a_file_to_history_and_updates_its_used_time(): void
    {
        Storage::disk('public')->put('Movies/clip.mp4', 'video');

        $first = $this->postJson('/api/playback-history', [
            'path' => '/Movies//clip.mp4',
        ])->assertOk();

        $this->assertDatabaseCount('playback_history', 1);
        $this->assertDatabaseHas('playback_history', [
            'path' => 'Movies/clip.mp4',
            'path_hash' => hash('sha256', 'Movies/clip.mp4'),
            'used_at' => now(),
        ]);
        $this->assertSame(now()->getTimestamp(), $first->json('used_at'));

        $this->travel(5)->minutes();

        $second = $this->postJson('/api/playback-history', [
            'path' => 'Movies/clip.mp4',
        ])->assertOk();

        $this->assertDatabaseCount('playback_history', 1);
        $this->assertSame(now()->getTimestamp(), $second->json('used_at'));
        $this->assertSame(now()->timestamp, PlaybackHistory::sole()->used_at->timestamp);
    }

    public function test_it_removes_a_file_from_history(): void
    {
        Storage::disk('public')->put('song.mp3', 'audio');
        PlaybackHistory::create([
            'path' => 'song.mp3',
            'path_hash' => hash('sha256', 'song.mp3'),
            'used_at' => now(),
        ]);

        $this->deleteJson('/api/playback-history?'.http_build_query(['path' => 'song.mp3']))
            ->assertOk()
            ->assertExactJson(['path' => 'song.mp3', 'removed' => true]);

        $this->assertDatabaseCount('playback_history', 0);
    }

    public function test_it_lists_history_entries_by_most_recently_used_first(): void
    {
        $disk = Storage::disk('public');
        $disk->put('a.mp4', 'a');
        $disk->put('b.mp4', 'b');
        $disk->put('c.mp4', 'c');

        foreach (['a.mp4', 'b.mp4', 'c.mp4'] as $path) {
            $this->postJson('/api/playback-history', ['path' => $path])->assertOk();
            $this->travel(1)->minute();
        }

        FavouriteFile::create([
            'path' => 'b.mp4',
            'path_hash' => hash('sha256', 'b.mp4'),
        ]);

        $response = $this->getJson('/api/playback-history')
            ->assertOk()
            ->assertJsonCount(3, 'entries')
            ->assertHeader('X-Total-Count', '3')
            ->assertHeader('X-Has-More', 'false');

        $this->assertSame(['c.mp4', 'b.mp4', 'a.mp4'], array_column($response->json('entries'), 'path'));
        $response->assertJsonPath('entries.0.name', 'c.mp4')
            ->assertJsonPath('entries.0.type', 'file')
            ->assertJsonPath('entries.0.url', url('/files/c.mp4'))
            ->assertJsonPath('entries.0.mime_type', 'video/mp4')
            ->assertJsonPath('entries.0.is_favourite', false)
            ->assertJsonPath('entries.1.is_favourite', true)
            ->assertJsonPath('entries.2.is_favourite', false);
    }

    public function test_it_skips_history_entries_whose_files_no_longer_exist_and_paginates(): void
    {
        $disk = Storage::disk('public');
        $disk->put('keep.mp4', 'keep');
        $disk->put('gone.mp4', 'gone');

        $this->postJson('/api/playback-history', ['path' => 'keep.mp4'])->assertOk();
        $this->travel(1)->minute();
        $this->postJson('/api/playback-history', ['path' => 'gone.mp4'])->assertOk();

        $disk->delete('gone.mp4');

        $this->getJson('/api/playback-history')
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.path', 'keep.mp4')
            ->assertHeader('X-Total-Count', '1');

        $this->getJson('/api/playback-history?limit=1&offset=1')
            ->assertOk()
            ->assertJsonCount(0, 'entries')
            ->assertHeader('X-Total-Count', '1')
            ->assertHeader('X-Has-More', 'false');
    }

    public function test_it_rejects_invalid_paths_and_missing_files(): void
    {
        $this->postJson('/api/playback-history', ['path' => ''])
            ->assertStatus(400)
            ->assertJsonPath('message', 'The path is invalid.');

        $this->postJson('/api/playback-history', ['path' => '../secret.mp4'])
            ->assertStatus(400)
            ->assertJsonPath('message', 'The path is invalid.');

        $this->postJson('/api/playback-history', ['path' => 'missing.mp4'])
            ->assertNotFound();

        $this->deleteJson('/api/playback-history')
            ->assertStatus(422)
            ->assertJsonValidationErrors('path');

        $this->getJson('/api/playback-history?limit=0')
            ->assertStatus(422)
            ->assertJsonValidationErrors('limit');
    }
}
