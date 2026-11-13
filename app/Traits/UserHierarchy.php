<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class UserHierarchy
{
    public static function applyUserScope(
        EloquentBuilder|QueryBuilder $query,
        string $table = 'users'
    ) {
        $loginUser = auth()->user();

        if (!$loginUser) {
            return $query->whereRaw('1 = 0');
        }

        /*
            Roles:
            1 = Sale Agent
            2 = Area Sale Manager
            3 = Branch Manager
            4 = Super Admin
        */

        // Super Admin: All data
        if ($loginUser->role_id == 4) {
            return $query;
        }

        // Sale Agent: Only own data
        if ($loginUser->role_id == 1) {
            return $query->where("$table.id", $loginUser->id);
        }

        // ASM: Own data + directly assigned agents
        if ($loginUser->role_id == 2) {
            return $query->where(function ($q) use ($loginUser, $table) {
                $q->where("$table.id", $loginUser->id)
                  ->orWhere("$table.parent_user_id", $loginUser->id);
            });
        }

        // Branch Manager: All users under BM (all roles)
        if ($loginUser->role_id == 3) {
            return $query->where(function ($q) use ($loginUser, $table) {

                // BM itself
                $q->where("$table.id", $loginUser->id)

                  // Direct users under BM (ASM and other roles)
                  ->orWhere("$table.parent_user_id", $loginUser->id)

                  // All users under ASM belonging to this BM
                  ->orWhereIn("$table.parent_user_id", function ($sub) use ($loginUser) {
                      $sub->select('id')
                          ->from('users')
                          ->where('parent_user_id', $loginUser->id);
                  });
            });
        }

        return $query->whereRaw('1 = 0');
    }
}