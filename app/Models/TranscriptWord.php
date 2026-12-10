<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TranscriptWord extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'video_id',
        'segment_id',
        'word',
        'normalized_word',
        'start_ms',
        'end_ms',
    ];

    protected function casts(): array
    {
        return [
            'video_id' => 'integer',
            'segment_id' => 'integer',
            'start_ms' => 'integer',
            'end_ms' => 'integer',
        ];
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function segment(): BelongsTo
    {
        return $this->belongsTo(TranscriptSegment::class, 'segment_id');
    }
}
