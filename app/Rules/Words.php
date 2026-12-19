<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class Words implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $expected = 2; // Set the expected number of words
        $trimmed = trim($value);
        $numWords = count(explode(' ', $trimmed));
        if ($numWords < $expected) {
            $fail("The {$attribute} must have at least {$expected} words.");
        }
    }
}
