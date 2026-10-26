<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;


class CompanyController extends Controller
{
    use \App\Traits\ApiResponse;
    protected $companyService;
    public function __construct(\App\Services\Company\CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }
    public function companyList()
    {
        try {
            $result = $this->companyService->companyList();
            return $this->successResponse(
                $result['data'],
                $result['message'],
                201,
                $result['meta'] ?? []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function createCompany(\App\Http\Requests\Company\CompanyRequest $request)
    {
        try {
            $result = $this->companyService->createCompany($request->validated());
            return $this->successResponse(
                $result['data'],
                $result['message'],
                201
            );
        } catch (\Exception $e) {
            $code = $e->getCode();
            if ($code < 100 || $code > 599) {
                $code = 500;
            }
            return $this->errorResponse($e->getMessage(), $code);
        }
    }


    public function updateCompany($company_id, \App\Http\Requests\Company\CompanyRequest $request)
    {
        try {
            $result = $this->companyService->updateCompany($company_id, $request->validated());
            return $this->successResponse(
                $result['data'],
                $result['message'],
                200
            );
        } catch (\Exception $e) {
            $code = $e->getCode();
            if ($code < 100 || $code > 599) {
                $code = 500;
            }
            return $this->errorResponse($e->getMessage(), $code);
        }
    }

    public function updateStatus(\App\Http\Requests\Company\UpdateCompanyStatusRequest $request, $company_id = null)
    {
        try {
            $validated = $request->validated();
            $companyIds = $request->input('ids');

            if (!empty($companyIds)) {
                $result = $this->companyService->updateStatus($companyIds, $validated['status']);
            } else {
                $result = $this->companyService->updateStatus($company_id, $validated['status']);
            }

            return $this->successResponse(
                $result['data'],
                $result['message'],
                200
            );
        } catch (\Exception $e) {
            $code = $e->getCode();
            if ($code < 100 || $code > 599) {
                $code = 500;
            }
            return $this->errorResponse($e->getMessage(), $code);
        }
    }

    public function exportCompanyData()
    {
        try {
            $result = $this->companyService->exportCompanyData();
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
            $code = $e->getCode();
            if ($code < 100 || $code > 599) {
                $code = 500;
            }
            return $this->errorResponse($e->getMessage(), $code);
        }
    }

    public function index($company_id)
    {
        try {
            $result = $this->companyService->company_details($company_id);
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }


    public function get_assigned_leads($company_id, $company_type, $page = 1, $limit = 10)
    {
        try {
            $result = $this->companyService->get_assigned_leads($company_id, $company_type, $page, $limit);
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200,
                $result['meta'] ?? []
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function company_visits($company_id, $company_type, $page = 1, $limit = 10)
    {
        try {
            $result = $this->companyService->company_visits($company_id, $company_type, $page, $limit);
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200,
                $result['meta'] ?? []
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function get_assigned_users($company_id, Request $request)
    {
        try {
            $page = $request->get('page', 1);
            $limit = $request->get('limit', 10);
            $result = $this->companyService->get_assigned_users($company_id, $page, $limit);
            return $this->successResponse(
                $result['records'] ?? [],
                'Assigned users fetched successfully.',
                200,
                $result['meta'] ?? []
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    public function zoneOptions()
    {
        return response()->json([
            'success' => true,
            'data' => \App\Enums\UserZone::all(),
        ]);
    }
}
