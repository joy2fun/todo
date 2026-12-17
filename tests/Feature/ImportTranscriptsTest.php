<?php

namespace Tests\Feature;

use App\Models\Video;
use App\Models\VideoCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\Engine;
use Mockery;
use Tests\TestCase;

class ImportTranscriptsTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $folders = [];

    protected function tearDown(): void
    {
        foreach ($this->folders as $folder) {
            File::deleteDirectory($folder);
        }

        parent::tearDown();
    }

    public function test_it_does_not_sync_transcript_segments_to_the_search_index(): void
    {
        $engine = Mockery::mock(Engine::class);
        $engine->shouldNotReceive('update');

        app(EngineManager::class)->extend('scout-spy', fn (): Engine => $engine);
        config()->set('scout.driver', 'scout-spy');

        $folder = $this->makeTranscriptFolder('curious-george');

        $this->artisan('app:import-transcripts', ['folder' => $folder])
            ->expectsOutputToContain('Done. 1 imported, 0 failed.')
            ->assertSuccessful();

        $this->assertDatabaseCount('transcript_segments', 1);
    }

    public function test_it_defaults_collection_fields_from_the_folder_name_and_replaces_the_extension(): void
    {
        $folder = $this->makeTranscriptFolder('curious-george');

        $this->artisan('app:import-transcripts', ['folder' => $folder])
            ->expectsOutputToContain('Done. 1 imported, 0 failed.')
            ->assertSuccessful();

        $this->assertDatabaseHas('video_collections', [
            'title' => 'curious-george',
            'path' => 'curious-george',
        ]);

        /** @var VideoCollection $collection */
        $collection = VideoCollection::sole();
        /** @var Video $video */
        $video = Video::sole();

        $this->assertSame($collection->id, $video->video_collection_id);
        $this->assertSame('cgS01E01 Test.mp4', $video->s3_key);
        $this->assertSame('cgS01E01 Test', $video->title);
        $this->assertSame(
            Storage::disk('public')->url('curious-george/cgS01E01 Test.mp4'),
            $video->url,
        );
        $this->assertTrue($video->words->isEmpty());
        $this->assertSame('Hello', $video->segments->sole()->text);
    }

    public function test_it_imports_words_when_the_word_option_is_provided(): void
    {
        $folder = $this->makeTranscriptFolder('curious-george');

        $this->artisan('app:import-transcripts', [
            'folder' => $folder,
            '--word' => true,
        ])->expectsOutputToContain('Done. 1 imported, 0 failed.')
            ->assertSuccessful();

        $this->assertDatabaseCount('transcript_words', 1);
        $this->assertSame('Hello', Video::sole()->words->sole()->word);
    }

    public function test_it_imports_transcripts_without_word_timestamps_when_words_are_skipped(): void
    {
        $folder = $this->makeTranscriptFolder('curious-george', includeWordTimestamps: false);

        $this->artisan('app:import-transcripts', ['folder' => $folder])
            ->expectsOutputToContain('Done. 1 imported, 0 failed.')
            ->assertSuccessful();

        $this->assertDatabaseCount('transcript_segments', 1);
        $this->assertDatabaseCount('transcript_words', 0);
    }

    public function test_collection_options_override_folder_defaults_and_reuse_a_collection_by_path(): void
    {
        $folder = $this->makeTranscriptFolder('raw-folder');

        $this->artisan('app:import-transcripts', [
            'folder' => $folder,
            '--title' => 'Curious George',
            '--path' => '/shows/curious-george/',
            '--extension' => '.webm',
        ])->assertSuccessful();

        $this->assertDatabaseHas('video_collections', [
            'title' => 'Curious George',
            'path' => '/shows/curious-george/',
        ]);
        $this->assertSame('cgS01E01 Test.webm', Video::sole()->s3_key);
        $this->assertSame(
            Storage::disk('public')->url('shows/curious-george/cgS01E01 Test.webm'),
            Video::sole()->url,
        );

        $this->artisan('app:import-transcripts', [
            'folder' => $folder,
            '--title' => 'Renamed Collection',
            '--path' => '/shows/curious-george/',
        ])->assertSuccessful();

        $this->assertDatabaseCount('video_collections', 1);
        $this->assertSame('Renamed Collection', VideoCollection::sole()->title);
    }

    public function test_it_rejects_an_invalid_extension_without_importing_anything(): void
    {
        $folder = $this->makeTranscriptFolder('curious-george');

        $this->artisan('app:import-transcripts', [
            'folder' => $folder,
            '--extension' => '../evil',
        ])->expectsOutputToContain('Invalid extension: ../evil')->assertFailed();

        $this->assertDatabaseCount('video_collections', 0);
        $this->assertDatabaseCount('videos', 0);
    }

    public function test_it_does_not_create_a_collection_when_no_transcripts_are_found(): void
    {
        $folder = sys_get_temp_dir().'/transcripts-'.Str::random(10);
        File::makeDirectory($folder, 0755, true);
        $this->folders[] = $folder;

        $this->artisan('app:import-transcripts', ['folder' => $folder])
            ->expectsOutputToContain('No JSON files found')
            ->assertSuccessful();

        $this->assertDatabaseCount('video_collections', 0);
    }

    private function makeTranscriptFolder(string $name, bool $includeWordTimestamps = true): string
    {
        $folder = sys_get_temp_dir().'/transcripts-'.Str::random(10).'/'.$name;
        File::makeDirectory($folder, 0755, true);
        $this->folders[] = dirname($folder);

        $transcript = [
            'fileName' => 'cgS01E01 Test.m4a',
            'durationMs' => 1000,
            'transcriptSegments' => [[
                'startMs' => 0,
                'endMs' => 100,
                'text' => 'Hello',
                'wordRange' => ['startIndex' => 0, 'endIndexExclusive' => 1],
            ]],
        ];

        if ($includeWordTimestamps) {
            $transcript['wordTimestamps'] = [
                ['word' => 'Hello', 'startMs' => 0, 'endMs' => 100, 'confidence' => 0.95],
                ['word' => 'ignored', 'startMs' => 100, 'endMs' => 200, 'confidence' => 0.5],
            ];
        }

        File::put($folder.'/episode.json', json_encode($transcript, JSON_THROW_ON_ERROR));

        return $folder;
    }
}
