<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;
use App\Traits\UserHierarchy;

class AgentUserDriver implements UserDriverInterface
{
    public function findById(int|string $id): ?array
    {
        $query = DB::table('users');
        UserHierarchy::applyUserScope($query);
        $row = $query->where('id', $id)
            ->where('status', 'active')
            ->first(['id', 'user_name as name']);

        if (!$row)
            return null;

        return [
            'id' => $row->id,
            'name' => $row->name,
            'profile_url' => null,
            'children' => [],
        ];
    }

    public function fetch(int $page, int $limit, string $search = ''): array
    {
        $query = DB::table('users')
            ->where('status', 'active')
            ->where('role_id', '1');

        UserHierarchy::applyUserScope($query);

        return $query->when($search, fn($q) => $q->where('user_name', 'like', "%{$search}%"))
            ->orderBy('user_name')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get(['id', 'user_name as name'])
            ->map(fn($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'profile_url' => null,
                'children' => [],
            ])
            ->all();
    }
}
