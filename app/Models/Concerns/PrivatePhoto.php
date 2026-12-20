<?php

namespace App\Models\Concerns;

/** A person's photo kept on the private disk. The attribute reads as a URL behind the person.photo route; old /uploads paths and full URLs read as they are. */
trait PrivatePhoto
{
    protected function photoUrl(string $column, string $kind): ?string
    {
        $raw = $this->getRawOriginal($column);
        if (!$raw || str_starts_with($raw, '/') || str_starts_with($raw, 'http')) return $raw;

        return route('person.photo', ['kind' => $kind, 'id' => $this->getKey()], false) . '?v=' . substr(md5($raw), 0, 8);
    }
}
