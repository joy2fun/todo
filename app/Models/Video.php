<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

class Video extends Model
{
    protected $fillable = [
        'video_collection_id',
        's3_key',
        'title',
        'duration_ms',
    ];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return [
            'duration_ms' => 'integer',
        ];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(VideoCollection::class, 'video_collection_id');
    }

    public function segments(): HasMany
    {
        return $this->hasMany(TranscriptSegment::class);
    }

    public function words(): HasMany
    {
        return $this->hasMany(TranscriptWord::class);
    }

    public function getUrlAttribute(): string
    {
        /** @var FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');

        $path = trim($this->collection?->path ?? '', '/');

        return $publicDisk->url($path === '' ? $this->s3_key : $path.'/'.$this->s3_key);
    }
}
