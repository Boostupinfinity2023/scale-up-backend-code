<?php

namespace App\Services\Workplan;

use Illuminate\Support\Facades\Cache;

class WorkplanCache
{
    private const TTL          = 300;   // seconds individual cache entries live
    private const REGISTRY_TTL = 3600; // seconds the key registry itself lives
    private const REGISTRY_KEY = 'workplan_cache_registry';

    // ─── Read ─────────────────────────────────────────────────────────────────

    /**
     * Retrieve a cached value, or compute and store it.
     *
     * @template T
     * @param  string   $key
     * @param  callable(): T  $callback
     * @return T
     */
    public function remember(string $key, callable $callback): mixed
    {
        return Cache::remember($key, self::TTL, $callback);
    }

    // ─── Key builders ─────────────────────────────────────────────────────────

    /**
     * Build a deterministic cache key and register it so it can be
     * flushed later.
     *
     * @param  string  $prefix  e.g. 'workplan_summary' or 'workplan_agent_42'
     * @param  array   $params  any scalar values that make the key unique
     */
    public function buildKey(string $prefix, array $params): string
    {
        ksort($params);
        $key = $prefix . ':' . md5(json_encode($params));

        $this->registerKey($key);

        return $key;
    }

    /**
     * Convenience key for the grouped-summary endpoint.
     */
    public function summaryKey(array $params): string
    {
        return $this->buildKey('workplan_summary', $params);
    }

    /**
     * Convenience key for a single agent's plan list.
     */
    public function agentKey(int $userId, array $params): string
    {
        return $this->buildKey("workplan_agent_{$userId}", $params);
    }

    // ─── Invalidation ─────────────────────────────────────────────────────────

    /**
     * Flush every workplan cache entry that has been registered.
     */
    public function flush(): void
    {
        $registry = Cache::get(self::REGISTRY_KEY, []);

        foreach ($registry as $key) {
            Cache::forget($key);
        }

        Cache::forget(self::REGISTRY_KEY);
    }

    /**
     * Flush only cache entries whose key starts with a given prefix.
     * Useful when you want to invalidate a single agent without
     * nuking the whole summary cache.
     *
     * Example: $cache->flushPrefix('workplan_agent_42');
     */
    public function flushPrefix(string $prefix): void
    {
        $registry = Cache::get(self::REGISTRY_KEY, []);
        $survivors = [];

        foreach ($registry as $key) {
            if (str_starts_with($key, $prefix . ':')) {
                Cache::forget($key);
            } else {
                $survivors[] = $key;
            }
        }

        Cache::put(self::REGISTRY_KEY, $survivors, self::REGISTRY_TTL);
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function registerKey(string $key): void
    {
        $registry = Cache::get(self::REGISTRY_KEY, []);

        if (!in_array($key, $registry, true)) {
            $registry[] = $key;
            Cache::put(self::REGISTRY_KEY, $registry, self::REGISTRY_TTL);
        }
    }
}
