<?php

namespace App\Models;

use Database\Factories\ClipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Clip extends Model
{
    /** @use HasFactory<ClipFactory> */
    use HasFactory;

    protected $fillable = [
        'playlist_id',
        'video_id',
        'start',
        'end',
        'title',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'start' => 'integer',
            'end' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }
}
