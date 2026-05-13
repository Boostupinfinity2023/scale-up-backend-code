<?php

namespace App\Services\Workplan;

use Illuminate\Support\Facades\Cache;

class Workplancache
{
    private const TTL          = 300;
    private const REGISTRY_TTL = 3600;
    private const REGISTRY_KEY = 'workplan_cache_registry';

    /*
    |--------------------------------------------------------------------------
    | Read
    |--------------------------------------------------------------------------
    */

    /**
     * @template T
     *
     * @param string $key
     * @param callable(): T $callback
     *
     * @return T
     */
    public function remember(
        string $key,
        callable $callback
    ): mixed {
        return Cache::remember(
            $key,
            self::TTL,
            $callback
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Key Builders
    |--------------------------------------------------------------------------
    */

    /**
     * Build deterministic cache key.
     */
    public function buildKey(
        string $prefix,
        array $params = []
    ): string {

        ksort($params);

        $authUserId = auth()->id() ?? 'guest';

        $key = implode(':', [

            $prefix,

            'viewer',
            $authUserId,

            md5(json_encode($params)),
        ]);

        $this->registerKey($key);

        return $key;
    }

    /**
     * Grouped summary cache key.
     */
    public function summaryKey(array $params): string
    {
        return $this->buildKey(
            'workplan_summary',
            $params
        );
    }

    /**
     * Single agent cache key.
     */
    public function agentKey(
        int $userId,
        array $params
    ): string {

        return $this->buildKey(
            "workplan_agent_{$userId}",
            $params
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Invalidation
    |--------------------------------------------------------------------------
    */

    /**
     * Flush all registered workplan caches.
     */
    public function flush(): void
    {
        $registry = Cache::get(
            self::REGISTRY_KEY,
            []
        );

        foreach ($registry as $key) {
            Cache::forget($key);
        }

        Cache::forget(self::REGISTRY_KEY);
    }

    /**
     * Flush by prefix.
     *
     * Example:
     * $cache->flushPrefix('workplan_agent_12');
     */
    public function flushPrefix(
        string $prefix
    ): void {

        $registry = Cache::get(
            self::REGISTRY_KEY,
            []
        );

        $survivors = [];

        foreach ($registry as $key) {

            if (str_starts_with($key, $prefix . ':')) {

                Cache::forget($key);
            } else {

                $survivors[] = $key;
            }
        }

        Cache::put(
            self::REGISTRY_KEY,
            $survivors,
            self::REGISTRY_TTL
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function registerKey(
        string $key
    ): void {

        $registry = Cache::get(
            self::REGISTRY_KEY,
            []
        );

        if (!in_array($key, $registry, true)) {

            $registry[] = $key;

            Cache::put(
                self::REGISTRY_KEY,
                $registry,
                self::REGISTRY_TTL
            );
        }
    }
}
