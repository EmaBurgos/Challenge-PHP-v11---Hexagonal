<?php

namespace App\Http\Requests;

use App\Rules\ValidGifId;
use Domain\Gif\ValueObject\Alias;
use Illuminate\Foundation\Http\FormRequest;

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
