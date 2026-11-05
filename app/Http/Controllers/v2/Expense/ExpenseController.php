<?php
namespace App\Http\Controllers\v2\Expense;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\MobileExpenseRequest;
use Illuminate\Http\Request;
use App\Models\Expense\ExpenseModules;
use App\Models\Media\Media;
use Illuminate\Support\Facades\URL;
use log;

use Illuminate\Support\Facades\Storage;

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
    
    
    public function create(MobileExpenseRequest $request)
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
    
    public function update($id , MobileExpenseRequest $request)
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

    public function stats(Request $request)
    {
         try {
            $data = ExpenseModules::where('add_by', auth()->id()) 
            ->selectRaw("
                SUM(price) as total_amount,
                SUM(CASE WHEN status = 'approved' THEN price ELSE 0 END) as approved_amount,
                (SUM(price) - SUM(CASE WHEN status = 'approved' THEN price ELSE 0 END)) AS balance
                ")->first();
            $result = [];   

            $result['data'] = [
                    'total_amount' => (int)$data->total_amount,
                    'approved'      => (int)$data->approved_amount,
                    'balance'      => (int)$data->balance,
                ];
            $result['message'] =  'Stats fetch successfully';

          
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
             throw $e;
        }
    }


private function generateFileUrl($file)
{
    if ($file['access_type'] === 'private') {
        return URL::temporarySignedRoute(
            'media.private',
            now()->addMinutes(15),
            ['hash_id' => $file['hash_id']]
        );
    }
    return asset('storage/' . $file['file_name']);
}
  public function private($hash_id)
    {

        $file = \DB::table('file_buckets')
            ->where('hash_id', $hash_id)
            ->first();

        if (!$file) {
            abort(404);
        }

        $path = 'private/' . $file->file_name;

        if (!Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return response()->file(storage_path('app/' . $path));
    }

    public function details($id, Request $request)
    {
         try {
            $data = \DB::table('cmp_expense')
                ->where('cmp_expense.id', $id)
                ->first();

            $mediaData = \DB::table('file_buckets')
                ->where('ref_table', 'cmp_expense')
                ->where('ref_id', $id)
                ->select([
                    'file_name',
                    'size',
                    'hash_id',
                    'type',
                    'ref_table',
                    'ref_id',
                    'ip_address',
                    'access_type',
                    'storage_type',
                    'usr_id',
                    'meta_data'
                ])
                ->get();

            if ($mediaData) {
                foreach ($mediaData as &$file) {
                    $file->url = $this->generateFileUrl((array) $file);
                }
            }

            $data->media = $mediaData;

            $result = [];

            $result['data'] = $data ?? [];
            $result['message'] =  'Details fetched successfully';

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