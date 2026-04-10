<?php

namespace App\Http\Controllers\Visit;

use App\Http\Controllers\Controller;
use App\Services\Visit\Listservices;


class ListController extends Controller
{

    use \App\Traits\ApiResponse;
    protected $service;

    public function __construct(Listservices $service)
    {
        $this->service = $service;
    }

    public function visit_info($visit_id)
    {
        try {
            $visit = $this->service->visit_info($visit_id);
            return $this->successResponse(
                $visit['data'] ?? [],
                $visit['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function visitCommentinfo($visit_id)
    {
        try {
            $visit = $this->service->visit_comment_info($visit_id);
            return $this->successResponse(
                $visit['data'] ?? [],
                $visit['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
