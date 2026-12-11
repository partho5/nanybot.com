<?php

namespace App\Services\Visits;

use MaxMind\Db\Reader;
use Throwable;

/**
 * ISO country code of an IP address, read from the local DB-IP country file
 * (downloaded by `geoip:update`). A missing file or a failed lookup is null,
 * never an error: the visit is saved anyway.
 */
class CountryLookup
{
    private ?Reader $reader = null;

    public function __construct(private string $path) {}

    public function country(string $ip): ?string
    {
        try {
            $this->reader ??= new Reader($this->path);
            $record = $this->reader->get($ip);
        } catch (Throwable) {
            return null;
        }

        $code = is_array($record) ? ($record['country']['iso_code'] ?? null) : null;

        return is_string($code) && $code !== '' ? $code : null;
    }
}
