<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;

class DealerUserDriver implements UserDriverInterface
{
    // `type` is passed from UserListService::resolveDriver()
    public function __construct(private readonly string $type) {}

    public function fetch(): array
    {
        return DB::table('companies')
            ->where('company_type', $this->type)
            ->orderBy('owner_name')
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
