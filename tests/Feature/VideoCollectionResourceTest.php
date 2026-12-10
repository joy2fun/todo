<?php

namespace Tests\Feature;

use App\Filament\Resources\VideoCollections\Pages\CreateVideoCollection;
use App\Filament\Resources\VideoCollections\Pages\ListVideoCollections;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VideoCollectionResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_collection_rows_can_be_edited_inline(): void
    {
        $collection = VideoCollection::factory()->create([
            'title' => 'Old Title',
            'path' => 'old-path',
        ]);

        Video::create([
            'video_collection_id' => $collection->id,
            's3_key' => 'episode.mp4',
            'title' => 'Episode',
            'duration_ms' => 1000,
        ]);

        Livewire::test(ListVideoCollections::class)
            ->call('updateTableColumnState', 'title', (string) $collection->id, 'New Title')
            ->call('updateTableColumnState', 'path', (string) $collection->id, 'new-path')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('video_collections', [
            'id' => $collection->id,
            'title' => 'New Title',
            'path' => 'new-path',
        ]);
        $this->assertSame(
            Storage::disk('public')->url('new-path/episode.mp4'),
            Video::sole()->url,
        );
    }

    public function test_collection_path_must_be_unique(): void
    {
        VideoCollection::factory()->create(['path' => 'taken']);

        Livewire::test(CreateVideoCollection::class)
            ->fillForm([
                'title' => 'Duplicate',
                'path' => 'taken',
            ])
            ->call('create')
            ->assertHasFormErrors(['path' => 'unique']);
    }
}
