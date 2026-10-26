<?php

namespace App\Services\Notification;

use Illuminate\Support\Facades\DB;

class SalesRecipients
{
    /**
     * The assigned sales person and each manager above them.
     */
    public static function forUser(?int $userId): array
    {
        if (!$userId) {
            return [];
        }

        $ids = [];
        $current = $userId;
        $guard = 0;

        while ($current && $guard < 6) {
            $ids[] = (int) $current;
            $current = DB::table('users')->where('id', $current)->value('parent_user_id');
            $guard++;
        }

        return array_values(array_unique(array_filter($ids)));
    }
}
