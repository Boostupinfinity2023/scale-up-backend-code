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