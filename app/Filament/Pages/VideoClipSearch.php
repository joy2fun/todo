<?php

namespace App\Filament\Pages;

use App\Models\TranscriptSegment;
use App\Models\TranscriptWord;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

class VideoClipSearch extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static ?string $navigationLabel = 'Video Clips';

    protected static string|UnitEnum|null $navigationGroup = 'Videos';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Video Clip Search';

    protected string $view = 'filament.pages.video-clip-search';

    protected Width|string|null $maxContentWidth = Width::Full;

    public ?array $data = [];

    public array $params = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    TextInput::make('keyword')
                        ->label('Search Keyword')
                        ->placeholder('e.g. snake, Bruno, mice...')
                        ->required(),
                ])
                    ->livewireSubmitHandler('search')
                    ->footer([
                        Actions::make([
                            Action::make('search')
                                ->label('Search Clips')
                                ->icon('heroicon-o-magnifying-glass')
                                ->submit('search'),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function search(): void
    {
        $keyword = trim($this->form->getState()['keyword'] ?? '');

        if ($keyword === '') {
            $this->params = [];
            $this->dispatch('clip-params-updated', params: []);

            return;
        }

        $normalizedKeyword = $this->normalize($keyword);

        $segmentIdsFromWords = TranscriptWord::query()
            ->whereNotNull('segment_id')
            ->where(function ($query) use ($keyword, $normalizedKeyword): void {
                $query->where('word', 'like', '%'.$this->escapeLike($keyword).'%')
                    ->orWhere('normalized_word', 'like', '%'.$this->escapeLike($normalizedKeyword).'%');
            })
            ->pluck('segment_id')
            ->unique();

        $segments = TranscriptSegment::query()
            ->with('video')
            ->where(function ($query) use ($keyword, $segmentIdsFromWords): void {
                $query->where('text', 'like', '%'.$this->escapeLike($keyword).'%')
                    ->orWhereIn('id', $segmentIdsFromWords);
            })
            ->orderBy('video_id')
            ->orderBy('start_ms')
            ->get();

        $this->params = $segments
            ->map(fn (TranscriptSegment $segment): array => [
                'url' => $segment->video->url,
                'start' => round($segment->start_ms / 1000, 3),
                'end' => round($segment->end_ms / 1000, 3),
                'title' => $segment->video->title,
                'description' => $segment->text,
            ])
            ->values()
            ->all();

        $this->dispatch('clip-params-updated', params: $this->params);
    }

    private function normalize(string $value): string
    {
        return Str::lower(preg_replace('/[^\p{L}\p{N}]+/u', '', $value) ?? '');
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
