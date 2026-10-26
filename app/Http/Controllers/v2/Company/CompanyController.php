<?php
namespace App\Http\Controllers\v2\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\company\companyModule;
use App\Models\Expense\ExpenseModules;


class CompanyController extends Controller
{
    use \App\Traits\ApiResponse;
    protected $companyService;
    public function __construct(\App\Services\Company\CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }
    public function ListByType($type, Request $request)
    {
        try {
            $result['data'] = companyModule::select('id', 'owner_name')->where('company_type', $type)->get();
            $result['message'] = 'Contact list fetched successfully';
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function createAppCompany(\App\Http\Requests\Company\CompanyRequest $request)
    {
        try {
            $result = $this->companyService->createCompanyApp($request->validated());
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

    public function zoneOptions()
    {
        return response()->json([
            'success' => true,
            'data' => \App\Enums\UserZone::all(),
        ]);
    }
}
