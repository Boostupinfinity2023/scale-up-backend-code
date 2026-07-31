<?php

namespace App\Http\Controllers\Lead;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lead\LeadCreateRequest;
use App\Http\Requests\Lead\LeadUpdateRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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
            $result = $this->leadService->index();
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


    public function getLeadHistory($leadId = null, Request $request)
    {
        try {
            $result = $this->leadService->getLeadHistory($leadId, $request->all());
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'Lead history fetched successfully.',
                200,
                $result['has_more'] ?? null
            );
        } catch (\Exception $e) {
            $code = $e->getCode();
            if ($code < 100 || $code > 599) {
                $code = 500;
            }
            return $this->errorResponse($e->getMessage(), $code);
        }
    }



    public function create(LeadCreateRequest $request)
    {
        try {
            $result = $this->leadService->create($request->validated());

            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );

        } catch (ValidationException $e) {

            // ✅ THIS IS WHAT YOU NEED
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(), //  ALL FIELD ERRORS HERE
            ], 422);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function update($leadId = null, LeadUpdateRequest $request)
    {
        try {
            $result = $this->leadService->update($leadId, $request->validated());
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

    public function status_change($leadId = null, Request $request)
    {
        try {

            if ($leadId == null) {
                throw new \Exception('Lead ID is required', 400);
            }

            if (!in_array($request->lead_status, ['open', 'won', 'lost'])) {
                throw new \Exception('Status is required', 400);
            }

            $result = $this->leadService->updateStatus($leadId, $request->lead_status);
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
