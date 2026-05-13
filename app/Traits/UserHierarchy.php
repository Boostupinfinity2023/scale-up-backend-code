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

                // BM self
                $q->where("$table.id", $loginUser->id)

                    // ASM under BM
                    ->orWhere(function ($asmQuery) use ($loginUser, $table) {

                        $asmQuery->where("$table.parent_user_id", $loginUser->id)
                            ->where("$table.role_id", 2);
                    })

                    // Agents under ASM
                    ->orWhere(function ($agentQuery) use ($loginUser, $table) {

                        $agentQuery->whereIn(
                            "$table.parent_user_id",
                            function ($sub) use ($loginUser) {

                                $sub->select('id')
                                    ->from('users')
                                    ->where('parent_user_id', $loginUser->id)
                                    ->where('role_id', 2);
                            }
                        )
                            ->where("$table.role_id", 1);
                    });
            });
        }


        // Sale Agent
        if ($loginUser->role_id == 1) {

            return $query->where("$table.id", $loginUser->id);
        }

        return $query;
    }
}
