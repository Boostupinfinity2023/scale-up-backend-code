<?php

namespace App\Http\Controllers\Announcement;

use App\Http\Requests\Announcement\StoreAnnouncementRequest;
use Illuminate\Http\Request;
use App\Services\Announcement\AnnouncementService;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class AnnouncementController extends Controller
{
    use \App\Traits\ApiResponse;
    protected AnnouncementService $announcementService;

    public function __construct(AnnouncementService $announcementService)
    {
        $this->announcementService = $announcementService;
    }

    public function store(StoreAnnouncementRequest $request)
    {
        $announcement = $this->announcementService->create(
            $request->validated(),
            $request->file('file')
        );

        return $this->successResponse(
            $announcement['data'] ?? [],
            $announcement['message'] ?? 'No data found',
            200
        );
    }

    public function index(Request $request)
    {
        $announcements = $this->announcementService->list($request);

        return $this->successResponse(
            $announcements['data'] ?? [],
            $announcements['message'] ?? 'No data found',
            200,
            $announcements['meta'] ?? []
        );
    }
}
