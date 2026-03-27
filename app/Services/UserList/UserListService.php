<?php

namespace App\Services\UserList;

use Illuminate\Support\Facades\Cache;

class UserListService
{
    private const CACHE_TTL    = 3600;
    private const CACHE_PREFIX = 'user_list';

    private array $drivers = [
        'Employee'  => Drivers\EmployeeUserDriver::class,
        'Agent'  => Drivers\AgentUserDriver::class,
        'Dealer' => Drivers\DealerUserDriver::class,
        'Architect'  => Drivers\DealerUserDriver::class,
        'Mason'  => Drivers\DealerUserDriver::class,
        'lead'  => Drivers\LeadDriver::class,
    ];

    public function getUserTree(?string $type = null): array
    {
        if ($type !== null) {
            return $this->getForType($type);
        }

        $merged = [];
        foreach (array_keys($this->drivers) as $t) {
            $merged = array_merge($merged, $this->getForType($t));
        }

        return $merged;
    }

    public function clearCache(?string $type = null): void
    {
        if ($type !== null) {
            Cache::forget($this->cacheKey($type));
            return;
        }

        foreach (array_keys($this->drivers) as $t) {
            Cache::forget($this->cacheKey($t));
        }
    }

    // ------------------------------------------------------------------ //

    private function getForType(string $type): array
    {
        $this->assertTypeExists($type);

        return Cache::remember(
            $this->cacheKey($type),
            self::CACHE_TTL,
            fn() => $this->resolveDriver($type)->fetch()
        );
    }

    private function resolveDriver(string $type): UserDriverInterface
    {
        $class = $this->drivers[$type];

        // Pass `type` into every driver.
        // AgentUserDriver ignores it; UserTypeDriver uses it as the role filter.
        return app($class, ['type' => $type]);
    }

    private function cacheKey(string $type): string
    {
        return self::CACHE_PREFIX . ':' . $type;
    }

    private function assertTypeExists(string $type): void
    {
        if (!array_key_exists($type, $this->drivers)) {
            $valid = implode(', ', array_keys($this->drivers));
            throw new \InvalidArgumentException(
                "Unknown user type [{$type}]. Valid types: {$valid}"
            );
        }
    }
}
