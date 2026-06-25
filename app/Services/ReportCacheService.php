<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

class ReportCacheService
{
    private const VERSION_KEY = 'reports:version';

    public function remember(string $scope, array $filters, Closure $callback, int $seconds = 60): mixed
    {
        $cacheKey = sprintf(
            'reports:%s:v%d:%s',
            $scope,
            $this->version(),
            md5(json_encode($filters, JSON_THROW_ON_ERROR)),
        );

        return Cache::remember($cacheKey, now()->addSeconds($seconds), $callback);
    }

    public function invalidate(): void
    {
        Cache::put(self::VERSION_KEY, $this->version() + 1, now()->addDay());
    }

    private function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
