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
            $code = $e->getCode();
            if ($code < 100 || $code > 599) {
                $code = 500;
            }
            return $this->errorResponse($e->getMessage(), $code);
        }
    }
}
