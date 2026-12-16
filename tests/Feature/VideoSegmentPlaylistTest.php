<?php

namespace Tests\Feature;

use App\Filament\Resources\Playlists\PlaylistResource;
use App\Filament\Resources\VideoSegmentPlaylists\Pages\CreateVideoSegmentPlaylist;
use App\Filament\Resources\VideoSegmentPlaylists\Pages\EditVideoSegmentPlaylist;
use App\Filament\Resources\VideoSegmentPlaylists\Pages\ListVideoSegmentPlaylists;
use App\Filament\Resources\VideoSegmentPlaylists\VideoSegmentPlaylistResource;
use App\Models\TranscriptSegment;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCollection;
use App\Models\VideoSegment;
use App\Models\VideoSegmentPlaylist;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VideoSegmentPlaylistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_playlist_can_be_created_with_ordered_segments_from_the_panel(): void
    {
        Livewire::test(CreateVideoSegmentPlaylist::class)
            ->fillForm([
                'title' => 'Saved segments',
                'notes' => 'My playlist notes',
                'segments' => [
                    [
                        'url' => 'https://example.test/first.mp4',
                        'video_id' => 123,
                        'segment_id' => 10,
                        'video_collection_id' => 20,
                        'title' => 'First segment',
                        'start' => 10,
                        'end' => 20,
                        'description' => 'First description',
                    ],
                    [
                        'url' => 'https://example.test/second.mp4',
                        'video_id' => 456,
                        'segment_id' => 11,
                        'video_collection_id' => 20,
                        'title' => 'Second segment',
                        'start' => 30,
                        'end' => 60,
                        'description' => 'Second description',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $playlist = VideoSegmentPlaylist::query()->where('title', 'Saved segments')->firstOrFail();

        $this->assertDatabaseHas('video_segment_playlists', [
            'id' => $playlist->id,
            'notes' => 'My playlist notes',
        ]);
        $this->assertDatabaseHas('video_segments', [
            'video_segment_playlist_id' => $playlist->id,
            'video_id' => 123,
            'segment_id' => 10,
            'video_collection_id' => 20,
            'url' => 'https://example.test/first.mp4',
            'start' => 10,
            'end' => 20,
            'sort_order' => 1,
        ]);
        $this->assertSame(
            ['First segment', 'Second segment'],
            $playlist->segments->pluck('title')->all(),
        );
    }

    public function test_playlist_can_be_edited_and_deleted_from_the_panel(): void
    {
        $playlist = VideoSegmentPlaylist::factory()->create(['title' => 'Old title']);

        Livewire::test(EditVideoSegmentPlaylist::class, ['record' => $playlist->getKey()])
            ->fillForm(['title' => 'New title'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('video_segment_playlists', [
            'id' => $playlist->id,
            'title' => 'New title',
        ]);

        Livewire::test(ListVideoSegmentPlaylists::class)
            ->callAction(TestAction::make('delete')->table($playlist))
            ->assertNotified();

        $this->assertDatabaseMissing('video_segment_playlists', ['id' => $playlist->id]);
    }

    public function test_playlist_title_is_required(): void
    {
        Livewire::test(CreateVideoSegmentPlaylist::class)
            ->fillForm(['title' => null])
            ->call('create')
            ->assertHasFormErrors(['title' => 'required']);
    }

    public function test_player_reuses_the_clip_search_player_with_saved_segments(): void
    {
        $playlist = VideoSegmentPlaylist::factory()->create([
            'title' => 'My segment playlist',
            'notes' => 'Practice segments',
        ]);
        VideoSegment::factory()->create([
            'video_segment_playlist_id' => $playlist->id,
            'url' => 'https://example.test/clip.mp4',
            'video_id' => 123,
            'segment_id' => 10,
            'video_collection_id' => 20,
            'start' => 12.5,
            'end' => 22.5,
            'title' => 'Saved segment',
            'description' => 'Saved description',
            'sort_order' => 0,
        ]);

        $response = $this->get(route('video-segment-playlists.player', $playlist));

        $response->assertOk()
            ->assertSee('My segment playlist', false)
            ->assertSee('Practice segments', false)
            ->assertSee('https:\/\/example.test\/clip.mp4', false)
            ->assertSee('Saved segment', false)
            ->assertSee('Saved description', false)
            ->assertSee('"segmentId":10', false)
            ->assertSee('"collectionId":20', false)
            ->assertDontSee('id="btn-add-to-playlist"', false);
    }

    public function test_save_active_segment_appends_to_an_existing_playlist(): void
    {
        $playlist = VideoSegmentPlaylist::factory()->create(['title' => 'Existing playlist']);
        VideoSegment::factory()->create([
            'video_segment_playlist_id' => $playlist->id,
            'sort_order' => 4,
        ]);
        $segmentData = $this->createSegmentData();

        $response = $this->postJson(route('video-segment-playlists.segments.store'), [
            'playlist_id' => $playlist->id,
            'url' => 'https://example.test/clip.mp4',
            'video_id' => $segmentData['video']->id,
            'segment_id' => $segmentData['segment']->id,
            'video_collection_id' => $segmentData['collection']->id,
            'start' => 10,
            'end' => 20,
            'title' => 'Active segment',
            'description' => 'Transcript text',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Segment saved to Existing playlist.');

        $this->assertDatabaseHas('video_segments', [
            'video_segment_playlist_id' => $playlist->id,
            'video_id' => $segmentData['video']->id,
            'segment_id' => $segmentData['segment']->id,
            'video_collection_id' => $segmentData['collection']->id,
            'url' => 'https://example.test/clip.mp4',
            'start' => 10,
            'end' => 20,
            'title' => 'Active segment',
            'description' => 'Transcript text',
            'sort_order' => 5,
        ]);
    }

    public function test_save_active_segment_can_create_a_new_playlist(): void
    {
        $segmentData = $this->createSegmentData();

        $response = $this->postJson(route('video-segment-playlists.segments.store'), [
            'new_playlist_title' => 'Brand new playlist',
            'url' => 'https://example.test/clip.mp4',
            'video_id' => $segmentData['video']->id,
            'segment_id' => $segmentData['segment']->id,
            'video_collection_id' => null,
            'start' => 10,
            'end' => null,
            'title' => 'Active segment',
            'description' => null,
        ]);

        $response->assertOk();

        $playlist = VideoSegmentPlaylist::query()->where('title', 'Brand new playlist')->firstOrFail();

        $this->assertDatabaseHas('video_segments', [
            'video_segment_playlist_id' => $playlist->id,
            'segment_id' => $segmentData['segment']->id,
            'video_collection_id' => null,
            'end' => null,
            'sort_order' => 0,
        ]);
    }

    public function test_save_active_segment_validates_the_playlist_choice(): void
    {
        $segmentData = $this->createSegmentData();

        $response = $this->postJson(route('video-segment-playlists.segments.store'), [
            'url' => 'https://example.test/clip.mp4',
            'video_id' => $segmentData['video']->id,
            'segment_id' => $segmentData['segment']->id,
            'start' => 10,
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $response->assertSessionHasErrors('new_playlist_title');

        $this->assertDatabaseCount('video_segment_playlists', 0);
        $this->assertDatabaseCount('video_segments', 0);
    }

    public function test_search_player_exposes_the_add_to_playlist_dropdown(): void
    {
        $playlist = VideoSegmentPlaylist::factory()->create(['title' => 'My save playlist']);

        $this->get(route('video-player'))
            ->assertOk()
            ->assertSee('id="btn-add-to-playlist"', false)
            ->assertSee('Add to...', false)
            ->assertSee('id="add-to-playlist-menu"', false)
            ->assertSee('id="new-playlist-name"', false)
            ->assertSee('data-playlist-id="'.$playlist->id.'"', false)
            ->assertSee('My save playlist', false);
    }

    public function test_resources_use_the_corrected_labels_and_navigation_group(): void
    {
        $this->assertSame('Videos', VideoSegmentPlaylistResource::getNavigationGroup());
        $this->assertSame('Videos', PlaylistResource::getNavigationGroup());
        $this->assertSame('Video Segment Playlists', VideoSegmentPlaylistResource::getNavigationLabel());
        $this->assertSame('YouTube Clip Playlists', PlaylistResource::getNavigationLabel());

        $group = collect(Filament::getPanel('chiao')->getNavigationGroups())
            ->first(fn (NavigationGroup|string $registeredGroup): bool => $registeredGroup instanceof NavigationGroup
                && $registeredGroup->getLabel() === 'Videos');

        $this->assertInstanceOf(NavigationGroup::class, $group);

        $this->get(route('filament.chiao.pages.dashboard'))->assertOk();
    }

    public function test_deleting_a_playlist_cascades_to_its_segments(): void
    {
        $playlist = VideoSegmentPlaylist::factory()->create();
        VideoSegment::factory()->count(2)->create([
            'video_segment_playlist_id' => $playlist->id,
        ]);

        $playlist->delete();

        $this->assertDatabaseCount('video_segment_playlists', 0);
        $this->assertDatabaseCount('video_segments', 0);
    }

    /**
     * @return array{collection: VideoCollection, video: Video, segment: TranscriptSegment}
     */
    private function createSegmentData(): array
    {
        $collection = VideoCollection::factory()->create();
        $video = Video::create([
            'video_collection_id' => $collection->id,
            's3_key' => 'clip.mp4',
            'title' => 'Test clip',
            'duration_ms' => 60_000,
        ]);
        $segment = TranscriptSegment::create([
            'video_id' => $video->id,
            'start_ms' => 10_000,
            'end_ms' => 20_000,
            'text' => 'a searchable transcript segment',
        ]);

        return [
            'collection' => $collection,
            'video' => $video,
            'segment' => $segment,
        ];
    }
}
