<?php

namespace App\Models;

use Database\Factories\VideoSegmentPlaylistFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VideoSegmentPlaylist extends Model
{
    /** @use HasFactory<VideoSegmentPlaylistFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'notes',
    ];

    public function segments(): HasMany
    {
        return $this->hasMany(VideoSegment::class)->orderBy('sort_order');
    }
}
