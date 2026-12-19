<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

/** Downloads the free DB-IP "IP to City Lite" database (CC BY 4.0) to storage/app/geoip. Lookups stay local; no IP leaves the server. */
class GeoipUpdate extends Command
{
    protected $signature = 'geoip:update';

    protected $description = 'Download/refresh the DB-IP City Lite GeoIP database (monthly)';

    public function handle(): int
    {
        $dir = storage_path('app/geoip');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $dest = $dir . DIRECTORY_SEPARATOR . 'dbip-city-lite.mmdb';

        foreach ([now(), now()->subMonthNoOverflow()] as $month) {
            $url = 'https://download.db-ip.com/free/dbip-city-lite-' . $month->format('Y-m') . '.mmdb.gz';
            $gz = $dir . DIRECTORY_SEPARATOR . 'download.tmp.gz';
            $this->info("Downloading $url");
            // System curl: uses the OS trust store (PHP on Windows often has no CA bundle configured).
            $r = Process::timeout(900)->run(['curl', '-fsSL', '-o', $gz, $url]);
            if (!$r->successful()) { @unlink($gz); continue; }

            $in = gzopen($gz, 'rb'); $tmp = $dest . '.tmp'; $out = fopen($tmp, 'wb');
            while (!gzeof($in)) fwrite($out, gzread($in, 1 << 20));
            gzclose($in); fclose($out); @unlink($gz);
            rename($tmp, $dest);
            $this->info('GeoIP database updated: ' . round(filesize($dest) / 1048576, 1) . ' MB');

            return self::SUCCESS;
        }
        $this->error('Could not download the DB-IP database.');

        return self::FAILURE;
    }
}
