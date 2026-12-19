<?php

namespace App\Services;

/** Rejects disposable domains and domains that cannot receive mail (no MX/A record). */
class EmailGuard
{
    private static ?array $blocked = null;

    public static function blocked(): array
    {
        if (self::$blocked === null) {
            $files = [storage_path('app/disposable-domains.txt'), resource_path('data/disposable-domains.txt')];
            $list = [];
            foreach ($files as $f) {
                if (is_file($f)) $list = array_merge($list, preg_split('/\R/', strtolower(trim((string) file_get_contents($f)))));
            }
            self::$blocked = array_flip(array_filter(array_map('trim', $list)));
        }

        return self::$blocked;
    }

    public static function isDisposable(string $email): bool
    {
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));
        $parts = explode('.', $domain);
        // match the domain itself and any parent (a.b.mailinator.com -> mailinator.com)
        for ($i = 0; $i < count($parts) - 1; $i++) {
            if (isset(self::blocked()[implode('.', array_slice($parts, $i))])) return true;
        }

        return false;
    }

    public static function hasMailServer(string $email): bool
    {
        $domain = substr(strrchr($email, '@') ?: '', 1);
        if ($domain === '' || !function_exists('checkdnsrr')) return true;

        return checkdnsrr($domain . '.', 'MX') || checkdnsrr($domain . '.', 'A');
    }

    /** Returns an error message, or null when the address looks real. */
    public static function problem(string $email, bool $skipMx = false): ?string
    {
        if (self::isDisposable($email)) return 'Temporary or disposable email addresses are not allowed. Please use your real email.';
        if (!$skipMx && !self::hasMailServer($email)) return 'This email domain cannot receive mail. Please check the address.';

        return null;
    }
}
