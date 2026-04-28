<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;

class DealerUserDriver implements UserDriverInterface
{
    public function __construct(private readonly string $type) {}

    public function fetch(int $page, int $limit, string $search = ''): array
    {
        return DB::table('companies')
            ->where('company_type', $this->type)
            ->when($search, fn($q) => $q->where('owner_name', 'like', "%{$search}%"))
            ->orderBy('owner_name')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get(['id', 'owner_name'])
            ->map(fn($row) => [
                'id'          => $row->id,
                'name'        => $row->owner_name,
                'profile_url' => null,
                'children'    => [],
            ])
            ->all();
    }
}
