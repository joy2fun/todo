<?php

namespace Tests\Feature;

use App\Filament\Resources\Playlists\Pages\CreatePlaylist;
use App\Filament\Resources\Playlists\Pages\EditPlaylist;
use App\Filament\Resources\Playlists\Schemas\PlaylistForm;
use App\Models\Clip;
use App\Models\Playlist;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlaylistTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_page_displays_playlist_title_and_clips_data(): void
    {
        $playlist = Playlist::factory()->create([
            'title' => 'My Guitar Lessons',
            'notes' => 'Daily practice routine',
        ]);

        Clip::factory()->create([
            'playlist_id' => $playlist->id,
            'video_id' => 'aqz-KE-bpKQ',
            'start' => 135,
            'end' => 145,
            'title' => 'Big Buck Bunny',
            'description' => 'Morning Awakening',
            'sort_order' => 0,
        ]);

        Clip::factory()->create([
            'playlist_id' => $playlist->id,
            'video_id' => 'M7lc1UVf-VE',
            'start' => 120,
            'end' => 145,
            'title' => 'Player API Deep Dive',
            'description' => 'Embedded player parameters',
            'sort_order' => 1,
        ]);

        $response = $this->get(route('playlists.player', $playlist));

        $response->assertOk();
        $response->assertSee('My Guitar Lessons', false);
        $response->assertSee('Daily practice routine', false);
        $response->assertSee('aqz-KE-bpKQ', false);
        $response->assertSee('M7lc1UVf-VE', false);
        $response->assertSee('Big Buck Bunny', false);
        $response->assertSee('Player API Deep Dive', false);
    }

    public function test_player_page_works_with_empty_playlist(): void
    {
        $playlist = Playlist::factory()->create();

        $response = $this->get(route('playlists.player', $playlist));

        $response->assertOk();
        $response->assertSee('This playlist has no clips yet.', false);
    }

    public function test_playlist_clips_are_ordered_by_sort_order(): void
    {
        $playlist = Playlist::factory()->create();

        Clip::factory()->create([
            'playlist_id' => $playlist->id,
            'title' => 'Second Clip',
            'sort_order' => 1,
        ]);

        Clip::factory()->create([
            'playlist_id' => $playlist->id,
            'title' => 'First Clip',
            'sort_order' => 0,
        ]);

        $clips = $playlist->clips;

        $this->assertSame('First Clip', $clips->first()->title);
        $this->assertSame('Second Clip', $clips->last()->title);
    }

    public function test_playlist_can_be_created_from_the_panel_with_clips(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePlaylist::class)
            ->fillForm([
                'title' => 'New Playlist',
                'notes' => 'Some notes',
                'clips' => [
                    [
                        'video_id' => 'aqz-KE-bpKQ',
                        'title' => 'Clip One',
                        'start' => 10,
                        'end' => 20,
                        'description' => 'First clip',
                    ],
                    [
                        'video_id' => 'M7lc1UVf-VE',
                        'title' => 'Clip Two',
                        'start' => 30,
                        'end' => 60,
                        'description' => 'Second clip',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('playlists', [
            'title' => 'New Playlist',
            'notes' => 'Some notes',
        ]);

        $this->assertDatabaseHas('clips', [
            'video_id' => 'aqz-KE-bpKQ',
            'title' => 'Clip One',
            'start' => 10,
            'end' => 20,
        ]);

        $this->assertDatabaseHas('clips', [
            'video_id' => 'M7lc1UVf-VE',
            'title' => 'Clip Two',
            'start' => 30,
            'end' => 60,
        ]);
    }

    public function test_playlist_can_be_edited_from_the_panel(): void
    {
        $this->actingAs(User::factory()->create());

        $playlist = Playlist::factory()->create(['title' => 'Old Title']);

        Livewire::test(EditPlaylist::class, ['record' => $playlist->id])
            ->fillForm([
                'title' => 'Updated Title',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('playlists', [
            'id' => $playlist->id,
            'title' => 'Updated Title',
        ]);
    }

    public function test_playlist_form_sections_span_full_width(): void
    {
        $schema = PlaylistForm::configure(Schema::make());

        $sections = array_values(array_filter(
            $schema->getComponents(),
            fn ($component): bool => $component instanceof Section,
        ));

        $this->assertCount(2, $sections);

        foreach ($sections as $section) {
            $this->assertSame('full', $section->getColumnSpan('default'));
        }
    }

    public function test_clip_fields_are_compact(): void
    {
        $this->actingAs(User::factory()->create());

        $playlist = Playlist::factory()->create();

        $livewire = Livewire::test(EditPlaylist::class, ['record' => $playlist->id])->instance();

        $repeater = $livewire->getSchemaComponent('form.clips');

        $this->assertInstanceOf(Repeater::class, $repeater);
        $this->assertSame(12, $repeater->getColumns('lg'));

        $expectedSpans = [
            'video_id' => 2,
            'title' => 3,
            'start' => 1,
            'end' => 1,
            'description' => 5,
        ];

        foreach ($repeater->getChildComponents() as $field) {
            $this->assertTrue($field->isLabelHidden(), $field->getName());
            $this->assertSame($expectedSpans[$field->getName()], $field->getColumnSpan('lg'), $field->getName());
        }

        $description = array_values(array_filter(
            $repeater->getChildComponents(),
            fn ($field): bool => $field->getName() === 'description',
        ))[0];

        $this->assertSame(1, $description->getRows());
    }

    public function test_playlist_title_is_required(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePlaylist::class)
            ->fillForm([
                'title' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['title' => 'required']);
    }

    public function test_deleting_a_playlist_cascades_to_clips(): void
    {
        $playlist = Playlist::factory()->create();
        Clip::factory()->count(3)->create(['playlist_id' => $playlist->id]);

        $playlist->delete();

        $this->assertDatabaseCount('playlists', 0);
        $this->assertDatabaseCount('clips', 0);
    }
}
