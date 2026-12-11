<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use MaxMind\Db\Reader;
use Throwable;

class UpdateGeoIp extends Command
{
    protected $signature = 'geoip:update';

    protected $description = 'Download the current DB-IP "IP to Country Lite" database used to find the country of a visit';

    public function handle(): int
    {
        $target = (string) config('services.geoip.path');

        if (! $this->prepareDirectory(dirname($target))) {
            return self::FAILURE;
        }

        $gz = $target.'.gz.tmp';
        $tmp = $target.'.tmp';
        $statuses = [];

        try {
            // The new month's file may not exist yet in the first days of a month: fall back to last month's.
            foreach ([now(), now()->subMonthNoOverflow()] as $month) {
                $url = sprintf((string) config('services.geoip.url'), $month->format('Y-m'));
                $response = Http::timeout(120)->sink($gz)->get($url);
                $statuses[] = "{$url} answered HTTP {$response->status()}";

                if ($response->successful()) {
                    $this->decompress($gz, $tmp);
                    (new Reader($tmp))->close(); // a broken download must never replace a working file
                    rename($tmp, $target);
                    $this->info("GeoIP database updated from {$url}");

                    return self::SUCCESS;
                }
            }

            $this->error('GeoIP database not available for this or last month; the old file (if any) is kept. '.implode('; ', $statuses));

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error('GeoIP update failed, the old file (if any) is kept: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            File::delete([$gz, $tmp]);
        }
    }

    /** Creates the folder and checks that this user can write in it, with a message that names the folder and the user. */
    private function prepareDirectory(string $directory): bool
    {
        // Forced (silent) mkdir: a failure is reported below with the folder and the user, not as a bare PHP warning.
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0775, true, true);
        }

        if (File::isDirectory($directory) && is_writable($directory)) {
            return true;
        }

        $user = function_exists('posix_geteuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? 'unknown') : 'unknown';
        $this->error("GeoIP folder {$directory} cannot be created or written by user {$user}: fix the owner/permissions of its parent folder (storage/app must belong to the site user).");

        return false;
    }

    private function decompress(string $from, string $to): void
    {
        $in = gzopen($from, 'rb');
        $out = fopen($to, 'wb');

        while (! gzeof($in)) {
            fwrite($out, gzread($in, 1 << 20));
        }

        gzclose($in);
        fclose($out);
    }
}
