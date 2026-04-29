<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;

class LeadDriver implements UserDriverInterface
{
    public function findById(int|string $id): ?array
    {
        $row = DB::table('leads')
            ->where('id', $id)
            ->first(['id', 'customer_name as name']);

        if (!$row) return null;

        return [
            'id'          => $row->id,
            'name'        => $row->name,
            'profile_url' => null,
            'children'    => [],
        ];
    }

    public function fetch(int $page, int $limit, string $search = ''): array
    {
        return DB::table('leads')
            ->when($search, fn($q) => $q->where('customer_name', 'like', "%{$search}%"))
            ->orderBy('customer_name')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get(['id', 'customer_name as name', 'address', 'agent_id', 'assign_dealer'])
            ->map(fn($row) => [
                'id'            => $row->id,
                'name'          => $row->name,
                'address'       => $row->address,
                'agent_id'      => $row->agent_id,
                'assign_dealer' => $row->assign_dealer,
                'profile_url'   => null,
                'children'      => [],
            ])
            ->all();
    }
}
