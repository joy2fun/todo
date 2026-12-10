<?php

namespace App\Filament\Pages;

use App\Services\VideoClipSearchService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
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

    public function search(VideoClipSearchService $searchService): void
    {
        $keyword = trim($this->form->getState()['keyword'] ?? '');

        $this->params = $searchService->search($keyword);

        $this->dispatch('clip-params-updated', params: $this->params);
    }
}
