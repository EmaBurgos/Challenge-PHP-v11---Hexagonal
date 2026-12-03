<?php

namespace App\Http\Requests;

use App\Rules\ValidGifId;
use Illuminate\Foundation\Http\FormRequest;

class GetGifByIdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        // El id viene en la URL (/api/gifs/{id}), no en el body: se pasa acá para validarlo como un campo más.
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
