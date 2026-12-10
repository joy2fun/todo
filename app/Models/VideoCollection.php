<?php

namespace App\Models;

use Database\Factories\VideoCollectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VideoCollection extends Model
{
    /** @use HasFactory<VideoCollectionFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'path',
    ];

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }
}
