<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Laravel\Scout\Searchable;

class TranscriptSegment extends Model
{
    use Searchable;

    public $timestamps = false;

    protected $fillable = [
        'video_id',
        'start_ms',
        'end_ms',
        'text',
    ];

    protected function casts(): array
    {
        return [
            'video_id' => 'integer',
            'start_ms' => 'integer',
            'end_ms' => 'integer',
        ];
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->getKey(),
            'text' => $this->text,
            'video_collection_id' => $this->video?->video_collection_id,
        ];
    }

    /**
     * @param  Collection<int, TranscriptSegment>  $models
     * @return Collection<int, TranscriptSegment>
     */
    public function makeSearchableUsing(Collection $models): Collection
    {
        return $models->load('video');
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function words(): HasMany
    {
        return $this->hasMany(TranscriptWord::class, 'segment_id');
    }
}
