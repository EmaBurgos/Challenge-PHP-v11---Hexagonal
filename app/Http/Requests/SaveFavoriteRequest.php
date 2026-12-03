<?php

namespace App\Http\Requests;

use App\Rules\ValidGifId;
use Domain\Gif\ValueObject\Alias;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación de POST /api/favorites (Guardar GIF favorito). Si falla, responde 422.
 *
 *  GIF_ID  : requerido | ID de GIPHY (alfanumérico; ver Domain\Gif\ValueObject\GifId)
 *  ALIAS   : requerido | cadena (máx. 100)
 *  USER_ID : requerido | numérico
 */
class SaveFavoriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'gif_id' => ['required', 'string', new ValidGifId],
            'alias' => ['required', 'string', 'max:'.Alias::MAX_LENGTH],
            'user_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
