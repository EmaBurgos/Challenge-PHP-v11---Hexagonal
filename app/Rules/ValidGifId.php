<?php

namespace App\Rules;

use Closure;
use Domain\Gif\ValueObject\GifId;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

class ValidGifId implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            new GifId(is_string($value) ? $value : '');
        } catch (InvalidArgumentException) {
            $fail('The :attribute must be a valid GIPHY id (letters and numbers only).');
        }
    }
}
