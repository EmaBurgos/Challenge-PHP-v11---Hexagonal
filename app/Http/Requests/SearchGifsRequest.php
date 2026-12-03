<?php

namespace App\Http\Requests;

use Domain\Shared\ValueObject\Pagination;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación de GET /api/gifs (Buscar GIFs). Si falla, responde 422.
 *
 *  QUERY  : requerido | cadena
 *  LIMIT  : opcional  | numérico (1..50, máximo que admite GIPHY)
 *  OFFSET : opcional  | numérico (0..4999, máximo que admite GIPHY)
 */
class SearchGifsRequest extends FormRequest
{
    /**
     * GIPHY rechaza búsquedas de más de 50 caracteres (HTTP 414 "Query Too Long").
     */
    public const MAX_QUERY_LENGTH = 50;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'query' => ['required', 'string', 'max:'.self::MAX_QUERY_LENGTH],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.Pagination::MAX_LIMIT],
            'offset' => ['nullable', 'integer', 'min:0', 'max:'.Pagination::MAX_OFFSET],
        ];
    }
}
