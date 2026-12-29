<?php

namespace App\Core;

/**
 * Counts attempts per key in a fixed time window, stored in storage/ratelimit.
 *
 * Suits a single server. With several, use a shared store such as Redis.
 */
class RateLimiter
{
    /**
     * Seconds until the key may be tried again, or 0 when it is under $limit.
     */
    public static function retryAfter(string $key, int $limit): int
    {
        $entry = self::decode((string) @file_get_contents(self::path($key)));

        return $entry['count'] >= $limit ? max(0, $entry['resets_at'] - time()) : 0;
    }

    public static function hit(string $key, int $window): void
    {
        $path = self::path($key);
        if (!is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }

        $file = @fopen($path, 'c+');
        if ($file === false) {
            // Do not lock everyone out over a storage problem, but report it.
            error_log("Rate limiter cannot write to {$path}");
            return;
        }

        flock($file, LOCK_EX);
        $entry = self::decode((string) stream_get_contents($file));
        if ($entry['resets_at'] <= time()) {
            $entry = ['count' => 0, 'resets_at' => time() + $window];
        }
        $entry['count']++;
        ftruncate($file, 0);
        rewind($file);
        fwrite($file, json_encode($entry));
        fclose($file);

        if (random_int(1, 100) === 1) {
            self::removeExpired($window);
        }
    }

    public static function clear(string $key): void
    {
        @unlink(self::path($key));
    }

    private static function path(string $key): string
    {
        return base_path('storage/ratelimit/' . hash('sha256', $key) . '.json');
    }

    /** @return array{count:int,resets_at:int} */
    private static function decode(string $json): array
    {
        $entry = json_decode($json, true);

        return [
            'count' => (int) ($entry['count'] ?? 0),
            'resets_at' => (int) ($entry['resets_at'] ?? 0),
        ];
    }

    private static function removeExpired(int $window): void
    {
        foreach (glob(base_path('storage/ratelimit/*.json')) ?: [] as $path) {
            if ((int) @filemtime($path) < time() - $window) {
                @unlink($path);
            }
        }
    }
}
