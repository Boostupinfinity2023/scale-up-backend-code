<?php

namespace App\Services\UserList;

interface UserDriverInterface
{
    public function findById(int|string $id): ?array;
    /**
     * @return array<int, array{id: int|string, name: string, profile_url: string|null, children: array}>
     */
    public function fetch(int $page, int $limit, string $search = ''): array;
}
