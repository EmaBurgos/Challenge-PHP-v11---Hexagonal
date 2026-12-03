<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $gif_id
 * @property string $alias
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class FavoriteGifModel extends Model
{
    protected $table = 'favorite_gifs';

    protected $fillable = [
        'user_id',
        'gif_id',
        'alias',
    ];
}
