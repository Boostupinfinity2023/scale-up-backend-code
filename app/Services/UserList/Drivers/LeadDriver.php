<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;

class LeadDriver implements UserDriverInterface
{
    public function fetch(int $page, int $limit, string $search = ''): array
    {
        return DB::table('leads')
            ->when($search, fn($q) => $q->where('customer_name', 'like', "%{$search}%"))
            ->orderBy('customer_name')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get(['id', 'customer_name as name'])
            ->map(fn($row) => [
                'id'          => $row->id,
                'name'        => $row->name,
                'profile_url' => null,
                'children'    => [],
            ])
            ->all();
    }
}
