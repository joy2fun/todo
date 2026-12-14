<?php

namespace App\Filament\Resources\Playlists\Pages;

use App\Filament\Resources\Playlists\PlaylistResource;
use App\Models\Playlist;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;

class EditPlaylist extends EditRecord
{
    protected static string $resource = PlaylistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importClips')
                ->label('Import clips')
                ->icon('heroicon-o-arrow-up-tray')
                ->modalHeading('Import clips')
                ->modalDescription('Paste a JSON array of clips. Existing clips will be kept and the imported clips will be appended.')
                ->modalSubmitActionLabel('Import clips')
                ->schema([
                    Textarea::make('clipsJson')
                        ->label('Clips JSON')
                        ->rows(12)
                        ->required()
                        ->helperText('Each clip needs videoId and startSeconds. An optional title is also supported; formattedStart is ignored.')
                        ->rules([
                            fn (): array => [
                                function (string $attribute, mixed $value, Closure $fail): void {
                                    try {
                                        self::parseClipsJson((string) $value);
                                    } catch (InvalidArgumentException $exception) {
                                        $fail($exception->getMessage());
                                    }
                                },
                            ],
                        ]),
                ])
                ->authorize(fn (): bool => PlaylistResource::canEdit($this->getRecord()))
                ->action(function (array $data, Playlist $record): void {
                    $clips = self::parseClipsJson((string) $data['clipsJson']);

                    DB::transaction(function () use ($record, $clips): void {
                        $highestSortOrder = $record->clips()->max('sort_order');
                        $sortOrder = $highestSortOrder === null ? 0 : ((int) $highestSortOrder + 1);

                        foreach ($clips as $clip) {
                            $record->clips()->create([
                                ...$clip,
                                'sort_order' => $sortOrder++,
                            ]);
                        }
                    });

                    $this->getRecord()->unsetRelation('clips');

                    /** @var Repeater|null $repeater */
                    $repeater = $this->getSchemaComponent('form.clips');
                    $repeater?->clearCachedExistingRecords();
                    $repeater?->fillFromRelationship();

                    $count = count($clips);

                    Notification::make()
                        ->title($count === 1 ? 'Imported 1 clip' : "Imported {$count} clips")
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }

    /**
     * @return array<int, array{video_id: string, title: ?string, start: int}>
     */
    private static function parseClipsJson(string $json): array
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('The clips JSON must be valid JSON.');
        }

        if (! is_array($decoded) || ! array_is_list($decoded)) {
            throw new InvalidArgumentException('The clips JSON must be an array of clip objects.');
        }

        if ($decoded === []) {
            throw new InvalidArgumentException('The clips JSON must contain at least one clip.');
        }

        $clips = [];

        foreach ($decoded as $index => $clip) {
            $position = $index + 1;

            if (! is_array($clip) || array_is_list($clip)) {
                throw new InvalidArgumentException("Clip #{$position} must be an object.");
            }

            if (! array_key_exists('videoId', $clip) || ! is_string($clip['videoId']) || trim($clip['videoId']) === '') {
                throw new InvalidArgumentException("Clip #{$position} requires a non-empty videoId.");
            }

            $videoId = trim($clip['videoId']);

            if (mb_strlen($videoId) > 20) {
                throw new InvalidArgumentException("Clip #{$position} videoId must not exceed 20 characters.");
            }

            if (! array_key_exists('startSeconds', $clip) || ! is_int($clip['startSeconds']) || $clip['startSeconds'] < 0) {
                throw new InvalidArgumentException("Clip #{$position} requires a non-negative integer startSeconds.");
            }

            $title = null;

            if (array_key_exists('title', $clip) && $clip['title'] !== null) {
                if (! is_string($clip['title'])) {
                    throw new InvalidArgumentException("Clip #{$position} title must be a string.");
                }

                if (mb_strlen($clip['title']) > 255) {
                    throw new InvalidArgumentException("Clip #{$position} title must not exceed 255 characters.");
                }

                $title = $clip['title'];
            }

            $clips[] = [
                'video_id' => $videoId,
                'title' => $title,
                'start' => $clip['startSeconds'],
            ];
        }

        return $clips;
    }
}
