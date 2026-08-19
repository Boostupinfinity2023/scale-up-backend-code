<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;

class DealerUserDriver implements UserDriverInterface
{
    public function __construct(private readonly string $type) {}

    public function findById(int|string $id): ?array
    {
        $row = DB::table('companies')
            ->where('id', $id)
            ->where('company_type', $this->type)
            ->where('status', 'active')
            ->first(['id', 'owner_name']);

        if (!$row) return null;

        return [
            'id'          => $row->id,
            'name'        => $row->owner_name,
            'profile_url' => null,
            'children'    => [],
        ];
    }

    public function fetch(int $page, int $limit, string $search = ''): array
    {
        return DB::table('companies')
            ->where('company_type', $this->type)
            ->where('status', 'active')
            ->when($search, fn($q) => $q->where('owner_name', 'like', "%{$search}%"))
            ->orderBy('owner_name')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get(['id', 'owner_name', 'address'])
            ->map(fn($row) => [
                'id'          => $row->id,
                'name'        => $row->owner_name,
                'address'     => $row->address,
                'profile_url' => null,
                'children'    => [],
            ])
            ->all();
    }
}
