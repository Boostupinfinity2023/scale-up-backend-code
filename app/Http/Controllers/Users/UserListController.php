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
     * GET /api/users/tree?type=Agent&page=1&search=ali
     */
    public function tree(Request $request): JsonResponse
    {
        $type   = $request->query('type');
        $page   = max(1, (int) $request->query('page', 1));
        $search = trim((string) $request->query('search', ''));

        $data = $this->userListService->getUserTree($type, $page, $search);

        return response()->json([
            'status' => true,
            'data'   => $data,
            'meta'   => [
                'page'     => $page,
                'has_more' => count($data) === 50,
            ],
        ]);
    }

    /**
     * DELETE /api/users/cache?type=Agent
     * DELETE /api/users/cache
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
