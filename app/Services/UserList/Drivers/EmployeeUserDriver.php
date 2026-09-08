<?php

namespace App\Services\UserList\Drivers;

use App\Services\UserList\UserDriverInterface;
use Illuminate\Support\Facades\DB;
use App\Traits\UserHierarchy;

class EmployeeUserDriver implements UserDriverInterface
{
    protected string $type;

    public function __construct(string $type = 'Employee')
    {
        $this->type = $type;
    }

    public function findById(int|string $id): ?array
    {
        $query = DB::table('users')
            ->where('id', $id)
            ->where('status', 'active');

        // Apply type-based filter
        $this->applyTypeCondition($query);
        UserHierarchy::applyUserScope($query);
        $row = $query->first(['id', 'user_name as name']);

        if (!$row) {
            return null;
        }

        return [
            'id'          => $row->id,
            'name'        => $row->name,
            'profile_url' => null,
            'children'    => [],
        ];
    }

    public function fetch(int $page, int $limit, string $search = ''): array
    {
        $query = DB::table('users')
            ->where('status', 'active');

        // Apply type-based filter
        $this->applyTypeCondition($query);
        UserHierarchy::applyUserScope($query);
        return $query
            ->when($search, fn($q) => $q->where('user_name', 'like', "%{$search}%"))
            ->orderBy('user_name')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get(['id', 'user_name as name'])
            ->map(fn($row) => [
                'id'          => $row->id,
                'name'        => $row->name,
                'profile_url' => null,
                'children'    => [],
            ])
            ->all();
    }

    private function applyTypeCondition($query): void
    {
        switch ($this->type) {
            case 'ASM':
                $query->where('role_id', 2);
                break;
            case 'BM':
                $query->where('role_id', 3);
                break;
            case 'CallingDepartment':
                $query->where('role_id', 5);
                break;
            case 'Employee':
            default:
                break;
        }
    }
}
