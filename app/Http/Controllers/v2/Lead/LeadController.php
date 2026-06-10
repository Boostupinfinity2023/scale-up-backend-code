<?php
namespace App\Http\Controllers\v2\Lead;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lead\LeadRequest;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    use \App\Traits\ApiResponse;
    protected $leadService;
    public function __construct(\App\Services\Lead\LeadService $leadService)
    {
        $this->leadService = $leadService;
    }

    public function index()
    {

        try {
            $result = $this->leadService->lead_list();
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

    public function view($leadId = null)
    {
        try {
            $result = $this->leadService->view($leadId);
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function appView($leadId = null)
    {
        try {
            $result = $this->leadService->viewApp($leadId);
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getLeadHistory($leadId = null, Request $request)
    {
        try {
            $result = $this->leadService->getLeadHistory($leadId, $request->all());
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'Lead history fetched successfully.',
                200,
                $result['has_more']
            );
        } catch (\Exception $e) {
            $code = $e->getCode();
            if ($code < 100 || $code > 599) {
                $code = 500;
            }
            return $this->errorResponse($e->getMessage(), $code);
        }
    }
    public function getLeadAppHistory($leadId = null, Request $request)
    {
        try {
            $result = $this->leadService->getLeadappHistory($leadId, $request->all());

            // We combine the 'data' and 'meta' into a single response body
            // so that history.meta.last_page becomes accessible in React
            return $this->successResponse(
                [
                    'list' => $result['data'] ?? [],
                    'meta' => $result['meta'] ?? [] // This contains last_page, current_page, etc.
                ],
                $result['message'] ?? 'Lead history fetched successfully.',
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

    public function create(LeadRequest $request)
    {

        try {
            $result = $this->leadService->createByAgent($request->validated());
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

    public function update($leadId = null, LeadRequest $request)
    {
        try {
            $result = $this->leadService->updateByAgent($leadId, $request->validated());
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

    public function updateStatus($leadId, Request $request)
    {
        $request->validate([
            'lead_status' => 'required|string'
        ]);

        try {
            $result = $this->leadService->updateStatus($leadId, $request->lead_status);
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'Lead status updated successfully.',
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