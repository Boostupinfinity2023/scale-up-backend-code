<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Company\AssignedCompanyService;

class AssignedCompanyController extends Controller
{
    use \App\Traits\ApiResponse;
    protected $service;

    public function __construct(AssignedCompanyService $service)
    {
        $this->service = $service;
    }

    public function assignedCompanyList($user_id = null, Request $request)
    {
        $page = $request->page ?? 1;
        $limit = $request->limit ?? 20;

        try {
            $users = $this->service->getAssignedCompanies($user_id, $page, $limit);
            return $this->successResponse(
                $users['data'] ?? [],
                $users['message'] ?? 'No data found',
                200,
                $users['meta'] ?? []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function assignCompanies(Request $request)
    {
        $request->validate([
            'usr_id' => 'required|integer',
            'cmp_ids' => 'required|array|min:1',
            'cmp_ids.*' => 'required|integer',
        ]);

        $response =  $this->service->assignCompanies(
            $request->usr_id,
            $request->cmp_ids
        );

        return $this->successResponse(
            $response['data'] ?? [],
            $response['message'] ?? '',
            200,
        );
    }

    /**
     * Remove assigned companies
     */
    public function removeAssignedCompanies(Request $request)
    {
        $request->validate([
            'usr_id' => 'required|integer',
            'cmp_ids' => 'required|array|min:1',
            'cmp_ids.*' => 'required|integer',
        ]);

        $response =  $this->service->removeAssignedCompanies(
            $request->usr_id,
            $request->cmp_ids
        );

        return $this->successResponse(
            $response['data'] ?? [],
            $response['message'] ?? '',
            200,
        );
    }
}
