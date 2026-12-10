<?php

namespace Tests\Feature;

use App\Filament\Pages\VideoClipSearch;
use App\Filament\Resources\Playlists\PlaylistResource;
use App\Filament\Resources\VideoCollections\Pages\CreateVideoCollection;
use App\Filament\Resources\VideoCollections\Pages\EditVideoCollection;
use App\Filament\Resources\VideoCollections\Pages\ListVideoCollections;
use App\Filament\Resources\VideoCollections\VideoCollectionResource;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCollection;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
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

    public function test_delete_actions_are_not_available(): void
    {
        $collection = VideoCollection::factory()->create();

        Livewire::test(EditVideoCollection::class, ['record' => $collection->getKey()])
            ->assertActionDoesNotExist('delete');

        Livewire::test(ListVideoCollections::class)
            ->assertActionDoesNotExist(TestAction::make('delete')->table()->bulk());
    }

    public function test_video_navigation_items_are_grouped_together(): void
    {
        $this->assertSame('Videos', VideoCollectionResource::getNavigationGroup());
        $this->assertSame('Videos', PlaylistResource::getNavigationGroup());
        $this->assertSame('Videos', VideoClipSearch::getNavigationGroup());

        $group = collect(Filament::getPanel('chiao')->getNavigationGroups())
            ->first(fn (NavigationGroup|string $registeredGroup): bool => $registeredGroup instanceof NavigationGroup
                && $registeredGroup->getLabel() === 'Videos');

        $this->assertInstanceOf(NavigationGroup::class, $group);
        $this->assertNull($group->getIcon());

        $this->get(route('filament.chiao.pages.dashboard'))->assertOk();
    }
}
