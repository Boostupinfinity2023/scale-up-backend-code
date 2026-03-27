<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;

class LeadDriver implements UserDriverInterface
{
    public function fetch(): array
    {
        return DB::table('leads')
            ->get(['id', 'customer_name as name', 'phone_number as phone'])
            ->map(fn($row) => $this->normalize($row, 'lead'))
            ->all();
    }

    private function normalize(object $row, string $type): array
    {
        return [
            'id'          => $row->id,
            'name'        => $row->name,
            'profile_url' => null,
            'children'    => [],
        ];
    }
}
