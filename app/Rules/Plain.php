<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Allow-list for a text field: only the characters that kind of field can really hold, so markup and scripts are rejected at the door.
 * name = a person's name · title = a business / store / place / label · address = street-style text · text = free sentences (no < or >, no control characters).
 */
class Plain implements ValidationRule
{
    private const PATTERNS = [
        'name' => '/^[\p{L}\p{M}][\p{L}\p{M} .\'’-]*$/u',
        'title' => '/^[\p{L}\p{N}\p{M}][\p{L}\p{N}\p{M} .,\'’&()\/:+@#!?-]*$/u',
        'address' => '/^[\p{L}\p{N}\p{M}][\p{L}\p{N}\p{M}\s.,\'’&()\/#:-]*$/u',
        'text' => '/^[^<>\x00-\x08\x0B\x0C\x0E-\x1F\x7F]*$/u',
    ];

    public function __construct(private string $kind = 'title')
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || !preg_match(self::PATTERNS[$this->kind], $value)) {
            $fail(match ($this->kind) {
                'name' => 'The :attribute may only contain letters, spaces and . \' -',
                'text' => 'The :attribute must be plain text: no < or > and no control characters.',
                default => 'The :attribute contains characters that are not allowed here (no < > { } ; or markup).',
            });
        }
    }
}
