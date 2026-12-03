<?php

namespace App\Http\Requests;

use App\Rules\ValidGifId;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación de GET /api/gifs/{id}. Si falla, responde 422.
 *
 *  ID : requerido | ID de GIPHY (alfanumérico; ver Domain\Gif\ValueObject\GifId)
 */
class GetGifByIdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El ID llega como parámetro de ruta, no en el body ni en el query string.
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return ['id' => $this->route('id')];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'string', new ValidGifId],
        ];
    }
}
