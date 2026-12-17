<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['path', 'path_hash'])]
class FavouriteFile extends Model
{
    public static function hashPath(string $path): string
    {
        return hash('sha256', $path);
    }
}
