<?php

namespace Tests\Feature;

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

    public function test_collection_can_store_opening_end_and_ending_start_time_points(): void
    {
        $collection = VideoCollection::factory()->create([
            'opening_end_ms' => 15_000,
            'ending_start_ms' => 1_200_000,
        ]);

        $this->assertDatabaseHas('video_collections', [
            'id' => $collection->id,
            'opening_end_ms' => 15_000,
            'ending_start_ms' => 1_200_000,
        ]);
        $this->assertEquals(15_000, $collection->fresh()->opening_end_ms);
        $this->assertEquals(1_200_000, $collection->fresh()->ending_start_ms);

        $withoutTimePoints = VideoCollection::factory()->create();

        $this->assertNull($withoutTimePoints->fresh()->opening_end_ms);
        $this->assertNull($withoutTimePoints->fresh()->ending_start_ms);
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

    public function test_collection_time_points_can_be_edited_inline(): void
    {
        $collection = VideoCollection::factory()->create([
            'opening_end_ms' => 10_000,
            'ending_start_ms' => 50_000,
        ]);

        Livewire::test(ListVideoCollections::class)
            ->assertSee('w-20', false)
            ->call('updateTableColumnState', 'opening_end_ms', (string) $collection->id, '15000')
            ->call('updateTableColumnState', 'ending_start_ms', (string) $collection->id, '120000')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('video_collections', [
            'id' => $collection->id,
            'opening_end_ms' => 15_000,
            'ending_start_ms' => 120_000,
        ]);
    }

    public function test_collection_time_points_reject_negative_values(): void
    {
        $collection = VideoCollection::factory()->create();

        Livewire::test(ListVideoCollections::class)
            ->call('updateTableColumnState', 'opening_end_ms', (string) $collection->id, '-1')
            ->assertReturned(fn (mixed $result): bool => is_array($result) && isset($result['error']));

        $this->assertDatabaseHas('video_collections', [
            'id' => $collection->id,
            'opening_end_ms' => null,
        ]);
    }

    public function test_collection_rows_have_a_play_link_to_the_collection_player(): void
    {
        $collection = VideoCollection::factory()->create();
        $playAction = TestAction::make('play')->table($collection);

        Livewire::test(ListVideoCollections::class)
            ->assertActionExists($playAction)
            ->assertActionVisible($playAction)
            ->assertActionHasUrl($playAction, route('video-collection-player', $collection))
            ->assertActionShouldOpenUrlInNewTab($playAction);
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

    public function test_delete_actions_are_available(): void
    {
        $collection = VideoCollection::factory()->create();

        Livewire::test(EditVideoCollection::class, ['record' => $collection->getKey()])
            ->assertActionExists('delete');

        Livewire::test(ListVideoCollections::class)
            ->assertActionExists(TestAction::make('delete')->table($collection));
    }

    public function test_collection_can_be_deleted_from_the_table(): void
    {
        $collection = VideoCollection::factory()->create();

        Livewire::test(ListVideoCollections::class)
            ->callAction(TestAction::make('delete')->table($collection))
            ->assertNotified();

        $this->assertDatabaseMissing('video_collections', ['id' => $collection->id]);
    }

    public function test_video_navigation_items_are_grouped_together(): void
    {
        $this->assertSame('Videos', VideoCollectionResource::getNavigationGroup());
        $this->assertSame('Videos', PlaylistResource::getNavigationGroup());

        $group = collect(Filament::getPanel('chiao')->getNavigationGroups())
            ->first(fn (NavigationGroup|string $registeredGroup): bool => $registeredGroup instanceof NavigationGroup
                && $registeredGroup->getLabel() === 'Videos');

        $this->assertInstanceOf(NavigationGroup::class, $group);
        $this->assertNull($group->getIcon());

        $this->get(route('filament.chiao.pages.dashboard'))->assertOk();
    }
}
