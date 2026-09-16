<?php

namespace App\Http\Controllers\setting;

use App\Http\Requests\Setting\SettingsetRateRequest;
use App\Http\Requests\Setting\settingRoles;
use App\Services\Setting\SettingService;
use App\Traits\ApiResponse;

class SettingController
{
    use ApiResponse;

    private $settingServices;

    public function __construct(SettingService $SettingServices)
    {
        $this->settingServices = $SettingServices;
    }

    public function setRates(SettingsetRateRequest $request)
    {
        try {
            $settingServices = $this->settingServices->store($request->validated());
            return $this->successResponse(
                $settingServices['data'] ?? [],
                $settingServices['message'] ?? "Rate settings saved successfully.",
                201
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateSetKm(SettingsetRateRequest $request)
    {
        try {
            $settingServices = $this->settingServices->setKmupdate($request->validated());
            return $this->successResponse(
                $settingServices['data'] ?? [],
                $settingServices['message'] ?? "Rate settings update successfully.",
                201
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getchargePerKm()
    {
        try {
            $settingServices = $this->settingServices->getchargePerKm();
            return $this->successResponse(
                $settingServices['data'] ?? [],
                $settingServices['message'] ?? "Rate settings get successfully.",
                201
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getuserLogs()
    {
        try {
            $getLogs = (new \App\Services\Setting\SystemLogs())->getLogs();
            return $this->successResponse(
                $getLogs['data'] ?? [],
                $getLogs['message'] ?? "system logs fetch successfully.",
                200,
                $getLogs['meta'] ?? []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function setRoles(settingRoles $request)
    {
        try {
            $storeRoles = (new \App\Services\Setting\Roles())->store($request->validated());
            return $this->successResponse(
                $storeRoles['data'] ?? [],
                $storeRoles['message'] ?? "system role create successfully.",
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getRoles()
    {
        try {
            $getRoles = (new \App\Services\Setting\Roles())->get();
            return $this->successResponse(
                $getRoles['data'] ?? [],
                $getRoles['message'] ?? "system role fetch successfully.",
                200,
                $getRoles['meta'] ?? []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function updateRoles($role_id, settingRoles $request)
    {
        try {
            $storeRoles = (new \App\Services\Setting\Roles())->update($role_id, $request->validated());
            return $this->successResponse(
                $storeRoles['data'] ?? [],
                $storeRoles['message'] ?? "system role update successfully.",
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function userReportGenerate()
    {
        try {
            $allowParam = [
                'leads_data',
                'attendance_sheet',
                'leads_activity',
                'user_record',
                'expenses',
                'user-activity',
                'leave_report',
                'companies_reports',
                'visit_report',
                'activity_report',
                'order_report'
            ];

            // Support both GET and POST
            $filters = request()->input('filter', []);
            $reportCreate = request()->input('report_by');
            $withProgress = request()->input('with_progress', false);

            if (!in_array($reportCreate, $allowParam)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid report type'
                ], 400);
            }

            $service = new \App\Services\ReportGenerate\Report();

            // Use progress tracking if requested (POST method)
            if ($withProgress) {
                $result = $service->generateWithProgress($reportCreate, $filters);

                return response()->json([
                    'success' => true,
                    'session_id' => $result['session_id'],
                    'status' => $result['status']
                ]);
            }

            // Standard CSV download (GET method)
            return $service->generate($reportCreate, $filters);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get report generation progress
     */
    public function getReportProgress($sessionId)
    {
        try {
            $service = new \App\Services\ReportGenerate\Report();
            $progress = $service->getProgress($sessionId);

            return response()->json($progress);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
