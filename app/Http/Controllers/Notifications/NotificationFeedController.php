<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Services\Notification\Notificationlist;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NotificationFeedController extends Controller
{
    public function __construct(
        protected Notificationlist $feedService
    ) {}

    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to'   => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'type'      => 'nullable|in:birthday,visit,revisit,workplan,announcement,followup,delivery',
            'page'      => 'nullable|integer|min:1',
            'per_page'  => 'nullable|integer|min:1|max:50',
        ]);


        $userId  = $request->user()->id;
        $dateFrom = $request->input('date_from', now()->toDateString());
        $dateTo   = $request->input('date_to', $dateFrom);
        $type    = $request->input('type');         // null = all sections
        $page    = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 5);

        $data = $this->feedService->getFeed($userId, $dateFrom, $dateTo, $type, $page, $perPage);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }
}
