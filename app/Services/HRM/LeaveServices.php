<?php

namespace App\Services\HRM;

use App\Models\HRM\Leave;
use App\Services\Media\moveBucket;

class LeaveServices
{
    public function create($data)
    {
        try {
            if (isset($data['attachmant']) && !empty($data['attachmant'])) {
                $move = (new moveBucket())->tmp_to_moveBucket($data['attachmant'], 'leaves');
                if (!$move['status']) {
                    return $move;
                }
                $data['attachmant'] = 'leaves/' . $move['file_name'];
            }
            $data['user_id'] = auth()->id();
            $leave = Leave::create($data);
            return [
                "data" => $leave,
                "message" => "Leave created successfully",
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
