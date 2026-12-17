<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['path', 'path_hash', 'used_at'])]
class PlaybackHistory extends Model
{
    protected $table = 'playback_history';

    public static function hashPath(string $path): string
    {
        return hash('sha256', $path);
    }

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }
}
