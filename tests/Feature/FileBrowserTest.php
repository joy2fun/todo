<?php

namespace Tests\Feature;

use App\Models\Endpoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileBrowserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => '/files']);
    }

    public function test_it_lists_an_empty_directory(): void
    {
        $this->getJson('/api/files')
            ->assertOk()
            ->assertExactJson(['path' => '', 'parent' => null, 'entries' => []]);
    }

    public function test_it_accepts_an_empty_path_for_the_root(): void
    {
        Storage::disk('public')->put('readme.txt', 'hello');

        $this->getJson('/api/files?path=')
            ->assertOk()
            ->assertJsonPath('path', '')
            ->assertJsonCount(1, 'entries');
    }

    public function test_it_lists_directories_before_files_in_the_root(): void
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('Music');
        $disk->put('song.mp3', 'fake mp3');
        $disk->put('readme.txt', 'hello');

        $response = $this->getJson('/api/files');

        $response->assertOk()
            ->assertJsonCount(3, 'entries')
            ->assertJsonPath('path', '')
            ->assertJsonPath('parent', null)
            ->assertJsonPath('entries.0.name', 'Music')
            ->assertJsonPath('entries.0.type', 'directory')
            ->assertJsonPath('entries.0.path', 'Music')
            ->assertJsonPath('entries.0.url', null)
            ->assertJsonPath('entries.1.name', 'readme.txt')
            ->assertJsonPath('entries.1.type', 'file')
            ->assertJsonPath('entries.1.url', url('/files/readme.txt'))
            ->assertJsonPath('entries.1.size', 5)
            ->assertJsonPath('entries.1.mime_type', 'text/plain')
            ->assertJsonPath('entries.2.name', 'song.mp3');

        $this->assertIsInt($response->json('entries.1.last_modified'));
    }

    public function test_it_lists_a_nested_directory_with_its_parent_path(): void
    {
        Storage::disk('public')->put('Movies/Action/clip.mp4', 'video');

        $this->getJson('/api/files?path=Movies/Action')
            ->assertOk()
            ->assertJsonPath('path', 'Movies/Action')
            ->assertJsonPath('parent', 'Movies')
            ->assertJsonPath('entries.0.name', 'clip.mp4')
            ->assertJsonPath('entries.0.path', 'Movies/Action/clip.mp4')
            ->assertJsonPath('entries.0.url', url('/files/Movies/Action/clip.mp4'))
            ->assertJsonCount(1, 'entries');
    }

    public function test_it_encodes_file_names_in_media_urls(): void
    {
        Storage::disk('public')->put('my clip.mp4', 'video');

        $this->getJson('/api/files')
            ->assertOk()
            ->assertJsonPath('entries.0.url', url('/files/my%20clip.mp4'));
    }

    public function test_it_skips_dot_files_and_dot_directories(): void
    {
        $disk = Storage::disk('public');
        $disk->put('.DS_Store', 'junk');
        $disk->makeDirectory('.hidden');
        $disk->put('.hidden/secret.txt', 'secret');
        $disk->makeDirectory('Music');
        $disk->put('song.mp3', 'audio');

        $this->getJson('/api/files')
            ->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.name', 'Music')
            ->assertJsonPath('entries.1.name', 'song.mp3')
            ->assertHeader('X-Total-Count', '2');
    }

    public function test_it_skips_dot_files_in_nested_directories(): void
    {
        $disk = Storage::disk('public');
        $disk->put('Movies/.DS_Store', 'junk');
        $disk->put('Movies/clip.mp4', 'video');

        $this->getJson('/api/files?path=Movies')
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.name', 'clip.mp4');
    }

    public function test_it_skips_transcript_entries(): void
    {
        $disk = Storage::disk('public');
        $disk->put('episode.mp4', 'video');
        $disk->put('episode_transcript', '{}');
        $disk->put('episode_transcript.json', '{}');
        $disk->put('notes.txt', 'text');
        $disk->makeDirectory('archive_transcript');

        $this->getJson('/api/files')
            ->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.name', 'episode.mp4')
            ->assertJsonPath('entries.1.name', 'notes.txt')
            ->assertHeader('X-Total-Count', '2');
    }

    public function test_it_skips_transcript_entries_in_nested_directories(): void
    {
        $disk = Storage::disk('public');
        $disk->put('Movies/clip.mp4', 'video');
        $disk->put('Movies/clip_transcript.json', '{}');

        $this->getJson('/api/files?path=Movies')
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.name', 'clip.mp4');
    }

    public function test_it_uses_extension_based_mime_types(): void
    {
        $disk = Storage::disk('public');
        $disk->put('clip.mp4', 'plain text contents');
        $disk->put('song.mp3', 'plain text contents');

        $this->getJson('/api/files')
            ->assertOk()
            ->assertJsonPath('entries.0.mime_type', 'video/mp4')
            ->assertJsonPath('entries.1.mime_type', 'audio/mpeg');
    }

    public function test_it_paginates_entries_without_changing_the_json_shape(): void
    {
        $disk = Storage::disk('public');

        foreach (range(1, 5) as $number) {
            $disk->put("file-{$number}.txt", 'text');
        }

        $this->getJson('/api/files?limit=2&offset=1')
            ->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.name', 'file-2.txt')
            ->assertJsonPath('entries.1.name', 'file-3.txt')
            ->assertHeader('X-Total-Count', '5')
            ->assertHeader('X-Has-More', 'true');

        $this->getJson('/api/files?limit=2&offset=4')
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.name', 'file-5.txt')
            ->assertHeader('X-Has-More', 'false');
    }

    public function test_it_validates_pagination_parameters(): void
    {
        $this->getJson('/api/files?limit=0')
            ->assertStatus(422)
            ->assertJsonValidationErrors('limit');

        $this->getJson('/api/files?limit=501')
            ->assertStatus(422)
            ->assertJsonValidationErrors('limit');

        $this->getJson('/api/files?offset=-1')
            ->assertStatus(422)
            ->assertJsonValidationErrors('offset');
    }

    public function test_it_normalizes_redundant_slashes_and_dot_segments(): void
    {
        Storage::disk('public')->put('Movies/Action/clip.mp4', 'video');

        $this->getJson('/api/files?path=%2FMovies%2F%2FAction%2F.%2F')
            ->assertOk()
            ->assertJsonPath('path', 'Movies/Action');
    }

    public function test_it_rejects_paths_outside_the_files_root(): void
    {
        foreach (['..', '../secret', 'Movies/../../secret', 'Movies\\secret'] as $path) {
            $this->getJson('/api/files?path='.rawurlencode($path))
                ->assertStatus(400)
                ->assertJsonPath('message', 'The path is invalid.');
        }
    }

    public function test_it_returns_not_found_for_missing_or_file_paths(): void
    {
        Storage::disk('public')->put('report.txt', 'text');

        $this->getJson('/api/files?path=missing')->assertNotFound();
        $this->getJson('/api/files?path=report.txt')->assertNotFound();
    }

    public function test_existing_route_takes_precedence_over_configured_endpoint(): void
    {
        Endpoint::factory()->create([
            'path' => 'api/files',
            'body' => '{"served":true}',
        ]);

        Storage::disk('public')->put('readme.txt', 'hello');

        $this->getJson('/api/files')
            ->assertOk()
            ->assertJsonPath('path', '')
            ->assertDontSee('{"served":true}');
    }

    public function test_it_marks_and_unmarks_a_file_as_favourite(): void
    {
        Storage::disk('public')->put('Movies/Action/clip.mp4', 'video');

        $this->postJson('/api/files/favourite', ['path' => 'Movies/Action/clip.mp4'])
            ->assertOk()
            ->assertExactJson(['path' => 'Movies/Action/clip.mp4', 'is_favourite' => true]);

        $this->assertDatabaseHas('favourite_files', [
            'path' => 'Movies/Action/clip.mp4',
            'path_hash' => hash('sha256', 'Movies/Action/clip.mp4'),
        ]);

        $this->getJson('/api/files?path=Movies/Action')
            ->assertOk()
            ->assertJsonPath('entries.0.is_favourite', true);

        $this->postJson('/api/files/favourite', [
            'path' => 'Movies/Action/clip.mp4',
            'is_favourite' => false,
        ])
            ->assertOk()
            ->assertExactJson(['path' => 'Movies/Action/clip.mp4', 'is_favourite' => false]);

        $this->assertDatabaseMissing('favourite_files', [
            'path_hash' => hash('sha256', 'Movies/Action/clip.mp4'),
        ]);

        $this->getJson('/api/files?path=Movies/Action')
            ->assertOk()
            ->assertJsonPath('entries.0.is_favourite', false);
    }

    public function test_marking_a_favourite_is_idempotent(): void
    {
        Storage::disk('public')->put('song.mp3', 'audio');

        $this->postJson('/api/files/favourite', ['path' => 'song.mp3'])->assertOk();
        $this->postJson('/api/files/favourite', ['path' => 'song.mp3'])->assertOk();

        $this->assertDatabaseCount('favourite_files', 1);
    }

    public function test_it_normalizes_the_favourite_path(): void
    {
        Storage::disk('public')->put('Movies/clip.mp4', 'video');

        $this->postJson('/api/files/favourite', ['path' => '/Movies//clip.mp4'])
            ->assertOk()
            ->assertJsonPath('path', 'Movies/clip.mp4');

        $this->getJson('/api/files?path=Movies')
            ->assertJsonPath('entries.0.is_favourite', true);
    }

    public function test_it_rejects_invalid_favourite_paths_and_missing_files(): void
    {
        $this->postJson('/api/files/favourite', ['path' => ''])
            ->assertStatus(400)
            ->assertJsonPath('message', 'The path is invalid.');

        $this->postJson('/api/files/favourite', ['path' => '../secret'])
            ->assertStatus(400)
            ->assertJsonPath('message', 'The path is invalid.');

        $this->postJson('/api/files/favourite', ['path' => 'missing.mp4'])
            ->assertNotFound();

        $this->postJson('/api/files/favourite', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('path');
    }

    public function test_it_lists_favourites_as_two_level_folder_groups(): void
    {
        $disk = Storage::disk('public');
        $disk->put('a/b/clip.mp4', 'video');
        $disk->put('a/b/song.mp3', 'audio');
        $disk->put('a/b/c/d/deep.jpg', 'image');
        $disk->put('root.txt', 'text');
        $disk->put('not-favourite.mp4', 'video');

        foreach (['a/b/clip.mp4', 'a/b/song.mp3', 'a/b/c/d/deep.jpg', 'root.txt'] as $path) {
            $this->postJson('/api/files/favourite', ['path' => $path])->assertOk();
        }

        $this->getJson('/api/files/favourites')
            ->assertOk()
            ->assertJsonPath('path', '')
            ->assertJsonPath('parent', null)
            ->assertJsonCount(3, 'entries')
            ->assertJsonPath('entries.0.name', '')
            ->assertJsonPath('entries.0.path', '')
            ->assertJsonPath('entries.0.type', 'directory')
            ->assertJsonPath('entries.0.url', null)
            ->assertJsonCount(1, 'entries.0.entries')
            ->assertJsonPath('entries.0.entries.0.name', 'root.txt')
            ->assertJsonPath('entries.0.entries.0.type', 'file')
            ->assertJsonPath('entries.0.entries.0.is_favourite', true)
            ->assertJsonPath('entries.1.name', 'a/b')
            ->assertJsonPath('entries.1.path', 'a/b')
            ->assertJsonCount(2, 'entries.1.entries')
            ->assertJsonPath('entries.1.entries.0.name', 'clip.mp4')
            ->assertJsonPath('entries.1.entries.0.path', 'a/b/clip.mp4')
            ->assertJsonPath('entries.1.entries.0.url', url('/files/a/b/clip.mp4'))
            ->assertJsonPath('entries.1.entries.1.name', 'song.mp3')
            ->assertJsonPath('entries.2.name', 'a/b/c/d')
            ->assertJsonCount(1, 'entries.2.entries')
            ->assertJsonPath('entries.2.entries.0.name', 'deep.jpg')
            ->assertHeader('X-Total-Count', '3')
            ->assertHeader('X-Has-More', 'false');
    }

    public function test_it_skips_favourites_whose_files_no_longer_exist(): void
    {
        $disk = Storage::disk('public');
        $disk->put('keep.mp4', 'video');
        $disk->put('gone.mp4', 'video');

        $this->postJson('/api/files/favourite', ['path' => 'keep.mp4'])->assertOk();
        $this->postJson('/api/files/favourite', ['path' => 'gone.mp4'])->assertOk();

        $disk->delete('gone.mp4');

        $this->getJson('/api/files/favourites')
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonCount(1, 'entries.0.entries')
            ->assertJsonPath('entries.0.entries.0.name', 'keep.mp4');
    }

    public function test_it_paginates_favourites_by_folder(): void
    {
        $disk = Storage::disk('public');

        foreach (['a/one.mp4', 'b/two.mp4', 'c/three.mp4'] as $path) {
            $disk->put($path, 'video');
            $this->postJson('/api/files/favourite', ['path' => $path])->assertOk();
        }

        $this->getJson('/api/files/favourites?limit=1&offset=1')
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.name', 'b')
            ->assertJsonPath('entries.0.entries.0.name', 'two.mp4')
            ->assertHeader('X-Total-Count', '3')
            ->assertHeader('X-Has-More', 'true');
    }
}
