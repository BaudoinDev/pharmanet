<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\Cache;

class SchedulerHeartbeat
{
    public const KEY = 'pharmanet:scheduler:last-run';

    public function __invoke(): void
    {
        Cache::put(self::KEY, now()->timestamp, now()->addMinutes(10));
    }
}
