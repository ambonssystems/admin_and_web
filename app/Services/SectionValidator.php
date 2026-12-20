<?php

namespace App\Services;

/** Allow-list check for the website content sections the admin saves as JSON: plain text only, links that are really links, colours that are really colours. */
class SectionValidator
{
    private const MAX_DEPTH = 6;
    private const MAX_LEAVES = 3000;
    private const MAX_LEN = 5000;
    private const SAFE_URL = '#^(https?://[^\s"\'<>]+|/(?!/)[^\s"\'<>]*|\#[A-Za-z0-9_-]*|mailto:[^\s"\'<>]+|tel:[+0-9() -]+)$#i';

    /** @return string|null the first problem found, or null when the payload is clean */
    public static function error(string $section, array $payload): ?string
    {
        $leaves = 0;

        return self::walk($payload, $section, $section, 1, $leaves);
    }

    private static function walk(array $node, string $section, string $path, int $depth, int &$leaves): ?string
    {
        if ($depth > self::MAX_DEPTH) return "$path is nested too deeply.";
        foreach ($node as $key => $value) {
            $here = "$path.$key";
            if (is_string($key) && !preg_match('/^[A-Za-z0-9_-]{1,60}$/', $key)) return "$here: this field name is not allowed.";
            if (is_array($value)) {
                if ($err = self::walk($value, $section, $here, $depth + 1, $leaves)) return $err;
                continue;
            }
            if (++$leaves > self::MAX_LEAVES) return 'Too many fields in this section.';
            if ($value === null || is_bool($value) || is_int($value) || is_float($value)) continue;
            if (!is_string($value)) return "$here: this value type is not allowed.";
            if (strlen($value) > self::MAX_LEN) return "$here is too long.";
            $name = (string) $key;

            if ($section === 'theme') {
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $value)) return "$here must be a colour like #2f3fe6.";
            } elseif ($value !== '' && $name !== 'drawing_url' && preg_match('/(^|_)(url|href|src)$/i', $name)) {   // drawing_url is display text (shop.greenleaf.in), not a link
                if (!preg_match(self::SAFE_URL, $value)) return "$here must be a web link (https://…) or a site path.";
            } elseif ($value !== '' && $name === 'icon') {
                if (!preg_match('/^[a-z0-9_-]{1,40}$/i', $value)) return "$here is not a valid icon name.";
            } elseif (preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value)) {
                return "$here must be plain text: no < or > and no control characters.";
            }
        }

        return null;
    }
}
