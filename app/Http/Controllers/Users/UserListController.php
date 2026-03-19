<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\UserList\UserListService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserListController extends Controller
{
    public function __construct(
        protected UserListService $userListService
    ) {}

    /**
     * GET /api/users/tree?type=agent
     * GET /api/users/tree?type=dealer
     * GET /api/users/tree       ← returns all types merged
     */
    public function tree(Request $request): JsonResponse
    {
        $type = $request->query('type'); // nullable

        $data = $this->userListService->getUserTree($type);

        return response()->json([
            'status' => true,
            'data'   => $data,
        ]);
    }

    /**
     * DELETE /api/users/cache?type=agent  ← bust one type
     * DELETE /api/users/cache             ← bust all types
     */
    public function clearCache(Request $request): JsonResponse
    {
        $type = $request->query('type');

        $this->userListService->clearCache($type);

        return response()->json([
            'status'  => true,
            'message' => $type ? "Cache cleared for [{$type}]" : 'All user caches cleared',
        ]);
    }
}
