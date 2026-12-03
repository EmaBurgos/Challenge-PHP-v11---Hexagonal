<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Modelo Eloquent de la tabla "favorite_gifs".
 *
 * Es un detalle de infraestructura: fuera del repositorio nadie lo usa,
 * el resto de la aplicación trabaja con la entidad Domain\Gif\Entity\FavoriteGif.
 *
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
