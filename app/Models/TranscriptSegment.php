<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TranscriptSegment extends Model
{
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

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function words(): HasMany
    {
        return $this->hasMany(TranscriptWord::class, 'segment_id');
    }
}
