<?php

namespace App\Services\UserList;

use Illuminate\Support\Facades\Cache;

class UserListService
{
    private const CACHE_TTL    = 3600;
    private const CACHE_PREFIX = 'user_list';
    private const PAGE_LIMIT   = 100;

    private array $drivers = [
        'Employee'           => Drivers\EmployeeUserDriver::class,
        'ASM'                => Drivers\EmployeeUserDriver::class,
        'BM'                 => Drivers\EmployeeUserDriver::class,
        'CallingDepartment'  => Drivers\EmployeeUserDriver::class,
        'Agent'     => Drivers\AgentUserDriver::class,
        'Dealer'    => Drivers\DealerUserDriver::class,
        'Architect' => Drivers\DealerUserDriver::class,
        'contacts'  => Drivers\contactsDriver::class,
        'Mason'     => Drivers\DealerUserDriver::class,
        'lead'      => Drivers\LeadDriver::class,
    ];

    public function findById(string $type, int|string $id): ?array
    {
        $this->assertTypeExists($type);

        return $this->resolveDriver($type)->findById($id);
    }

    public function getUserTree(
        ?string $type = null,
        int $page = 1,
        string $search = ''
    ): array {
        if ($type !== null) {
            return $this->getForType($type, $page, $search);
        }

        $merged = [];

        foreach (array_keys($this->drivers) as $t) {
            $merged = array_merge(
                $merged,
                $this->getForType($t, $page, $search)
            );
        }

        return $merged;
    }

    public function clearCache(?string $type = null): void
    {
        if ($type !== null) {
            $this->clearPagesForType($type);
            return;
        }

        foreach (array_keys($this->drivers) as $t) {
            $this->clearPagesForType($t);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Methods
    |--------------------------------------------------------------------------
    */

    private function getForType(
        string $type,
        int $page,
        string $search
    ): array {
        $this->assertTypeExists($type);

        $cacheKey = $this->cacheKey($type, $page, $search);

        return Cache::remember(
            $cacheKey,
            self::CACHE_TTL,
            fn() => $this->resolveDriver($type)
                ->fetch($page, self::PAGE_LIMIT, $search)
        );
    }

    private function clearPagesForType(string $type): void
    {
        $userId = auth()->id();

        for ($p = 1; $p <= 20; $p++) {

            Cache::forget(
                $this->cacheKey($type, $p, '')
            );
        }
    }

    private function resolveDriver(string $type): UserDriverInterface
    {
        $class = $this->drivers[$type];

        return app($class, ['type' => $type]);
    }

    private function cacheKey(
        string $type,
        int $page,
        string $search = ''
    ): string {
        $userId = auth()->id() ?? 'guest';

        return implode(':', [
            self::CACHE_PREFIX,
            'user',
            $userId,
            'type',
            strtolower($type),
            'page',
            $page,
            'search',
            md5($search),
        ]);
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
