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
        File::ensureDirectoryExists(dirname($target));

        $gz = $target.'.gz.tmp';
        $tmp = $target.'.tmp';

        try {
            // The new month's file may not exist yet in the first days of a month: fall back to last month's.
            foreach ([now(), now()->subMonthNoOverflow()] as $month) {
                $url = sprintf((string) config('services.geoip.url'), $month->format('Y-m'));
                $response = Http::timeout(120)->sink($gz)->get($url);

                if ($response->successful()) {
                    $this->decompress($gz, $tmp);
                    (new Reader($tmp))->close(); // a broken download must never replace a working file
                    rename($tmp, $target);
                    $this->info("GeoIP database updated from {$url}");

                    return self::SUCCESS;
                }
            }

            $this->error('GeoIP database not available for this or last month; the old file (if any) is kept.');

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error('GeoIP update failed, the old file (if any) is kept: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            File::delete([$gz, $tmp]);
        }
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
