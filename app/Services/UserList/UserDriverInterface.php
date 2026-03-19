<?php

namespace App\Services\UserList;

interface UserDriverInterface
{
    /**
     * Return a flat array of UserNode-shaped items.
     *
     * Shape matches the frontend UserNode type:
     * [
     *   'id'          => int|string,
     *   'name'        => string,
     *   'profile_url' => string|null,
     *   'children'    => [],          // always empty for leaf users
     * ]
     *
     * @return array<int, array{id: int|string, name: string, profile_url: string|null, children: array}>
     */
    public function fetch(): array;
}
