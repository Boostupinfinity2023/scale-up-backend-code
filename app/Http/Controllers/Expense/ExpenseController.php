<?php
namespace App\Http\Controllers\Expense;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\ExpenseRequest;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    use \App\Traits\ApiResponse;
    protected $ExpenseService;
    public function __construct(\App\Services\Expense\ExpenseService $ExpenseService)
    {
        $this->ExpenseService = $ExpenseService;
    }
    
    
    public function index()
    {
        try {
            $result = $this->ExpenseService->index();
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200,
                $result['meta'] ?? [],
                $result['kpi'] ?? []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function list_main(Request $request)
    {
        try {
            $result = $this->ExpenseService->list_main();
            if (($result['status'] ?? null) === 'error') {
                return $this->errorResponse($result['message'] ?? 'Error', 400);
            }
            $meta = $result['meta'] ?? [];
            if (!empty($result['summary'])) {
                $meta['summary'] = $result['summary'];
            }
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'Main expense list fetched successfully',
                200,
                $meta,
                $result['summary'] ?? []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function listMain(Request $request)
    {
        return $this->list_main($request);
    }
    
    
    public function create(ExpenseRequest $request)
    {
        try {
            $result = $this->ExpenseService->create($request->validated());
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
             throw $e;
        }
    }
    
    public function update($id , ExpenseRequest $request)
    {
        try {
            $result = $this->ExpenseService->update($id , $request->validated());
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
             throw $e;
        }
    }
}

?>