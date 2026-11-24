<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;

class contactsDriver implements UserDriverInterface
{
    public function __construct(private readonly string $type) {}

    public function findById(int|string $id): ?array
    {
        $row = DB::table('companies')
            ->where('id', $id)
            ->where('status', 'active')
            ->first(['id', 'owner_name', 'address', 'company_type','cmp_id']);

        if (!$row) return null;

        return [
            'id'          => $row->id,
            'name'        => $row->owner_name,
            'type'        => $row->company_type,
            'address'     => $row->address,
            'cmp_id'     => $row->cmp_id,
            'profile_url' => null,
            'children'    => [],
        ];
    }

    public function fetch(int $page, int $limit, string $search = ''): array
    {
        return DB::table('companies')
            ->where('status', 'active')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $query->where('owner_name', 'like', "%{$search}%")
                        ->orWhere('cmp_id', 'like', "%{$search}%");
                });
            })
            ->orderBy('owner_name')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get(['id', 'owner_name', 'address', 'company_type', 'cmp_id'])
            ->map(fn($row) => [
                'id'          => $row->id,
                'name'        => $row->owner_name,
                'type'        => $row->company_type,
                'address'     => $row->address,
                'cmp_id'      => $row->cmp_id,
                'profile_url' => null,
                'children'    => [],
            ])
            ->all();
    }
}
