<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;

class AgentUserDriver implements UserDriverInterface
{
    public function fetch(): array
    {
        return DB::table('users')
            ->where('status', 'active')
            ->where('role_id', '1')
            ->orderBy('user_name')
            ->get(['id', 'user_name as name'])
            ->map(fn($row) => $this->normalize($row, 'agent'))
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
