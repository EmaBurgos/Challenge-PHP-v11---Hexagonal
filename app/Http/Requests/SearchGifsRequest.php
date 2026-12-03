<?php

namespace App\Http\Requests;

use Domain\Shared\ValueObject\Pagination;
use Illuminate\Foundation\Http\FormRequest;

class SearchGifsRequest extends FormRequest
{
    // Límites de GIPHY: más de 50 caracteres da 414, y después del offset 4999 no hay resultados.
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
