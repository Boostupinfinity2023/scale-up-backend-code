<?php

namespace App\Traits;

use Illuminate\Database\Query\Builder;

class UserHierarchy
{
    public static function applyUserScope(
        Builder $query,
        string $table = 'users'
    ) {
        $loginUser = auth()->user();
        /*
        Roles:
        1 = Sale Agent
        2 = Area Sale manager
        3 = Branch Manager
        4 = Super - Admin
        */

        // Admin -> all data
        if ($loginUser->role_id == 4) {
            return $query;
        }

        // ASM
        if ($loginUser->role_id == 2) {

            return $query->where(function ($q) use ($loginUser, $table) {

                $q->where("$table.parent_user_id", $loginUser->id)
                    ->orWhere("$table.id", $loginUser->id);
            });
        }

        // BM
        if ($loginUser->role_id == 3) {

            return $query->where(function ($q) use ($loginUser, $table) {

                $q->where("$table.parent_user_id", $loginUser->id)

                    ->orWhereIn("$table.parent_user_id", function ($sub) use ($loginUser) {

                        $sub->select('id')
                            ->from('users')
                            ->where('parent_user_id', $loginUser->id)
                            ->where('role_id', 3);
                    })

                    ->orWhere("$table.id", $loginUser->id);
            });
        }

        // Sale Agent
        if ($loginUser->role_id == 1) {

            return $query->where("$table.id", $loginUser->id);
        }

        return $query;
    }
}
