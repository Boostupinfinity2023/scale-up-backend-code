<?php

namespace App\Services\Lead;

use App\Models\Leads\LeadLog;

class LeadLogService
{
    /* ================= CREATE LOG ================= */

    public function createLog($leadId, $type, $referenceId = null, $userId = null, $description = null)
    {
        return LeadLog::create([
            'lead_id' => $leadId,
            'type' => $type,
            'reference_id' => $referenceId,
            'user_id' => $userId,
            'description' => $description
        ]);
    }

    /* ================= GET HISTORY ================= */

    public function getHistory($leadId, $limit = 20)
    {
        $logs = LeadLog::where('lead_id', $leadId)
            ->orderByDesc('created_at')
            ->limit($limit + 1)
            ->get();

        $hasMore = $logs->count() > $limit;

        $logs = $logs->take($limit)->values();

        return [
            'logs' => $logs,
            'has_more' => $hasMore
        ];
    }
}
