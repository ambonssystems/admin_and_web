<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

/** Refreshes the disposable-email blocklist from the maintained public list (run monthly). */
class DisposableUpdate extends Command
{
    protected $signature = 'disposable:update';

    protected $description = 'Download the maintained disposable email domain list into storage/app';

    public function handle(): int
    {
        $dest = storage_path('app/disposable-domains.txt');
        $url = 'https://raw.githubusercontent.com/disposable-email-domains/disposable-email-domains/main/disposable_email_blocklist.conf';
        $r = Process::timeout(120)->run(['curl', '-fsSL', '-o', $dest . '.tmp', $url]);
        if (!$r->successful() || !is_file($dest . '.tmp') || filesize($dest . '.tmp') < 1000) {
            @unlink($dest . '.tmp');
            $this->error('Could not download the list; the built-in list stays in use.');

            return self::FAILURE;
        }
        rename($dest . '.tmp', $dest);
        $this->info('Blocklist updated: ' . count(file($dest)) . ' domains.');

        return self::SUCCESS;
    }
}
