<?php

namespace App\Models;

use Database\Factories\VideoSegmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoSegment extends Model
{
    /** @use HasFactory<VideoSegmentFactory> */
    use HasFactory;

    protected $fillable = [
        'video_segment_playlist_id',
        'video_collection_id',
        'video_id',
        'segment_id',
        'url',
        'start',
        'end',
        'title',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'video_collection_id' => 'integer',
            'video_id' => 'integer',
            'segment_id' => 'integer',
            'start' => 'decimal:3',
            'end' => 'decimal:3',
            'sort_order' => 'integer',
        ];
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(VideoSegmentPlaylist::class, 'video_segment_playlist_id');
    }
}
