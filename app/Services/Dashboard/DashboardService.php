<?php

namespace App\Services\Dashboard;

use App\Traits\UserHierarchy;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    protected $summaryCardService;
    protected $chartService;
    protected $liveOperationService;
    protected $performanceService;
    protected $financeService;

    public function __construct(
        SummaryCardService $summaryCardService,
        ChartService $chartService,
        LiveOperationService $liveOperationService,
        PerformanceService $performanceService,
        FinanceService $financeService
    ) {
        $this->summaryCardService = $summaryCardService;
        $this->chartService = $chartService;
        $this->liveOperationService = $liveOperationService;
        $this->performanceService = $performanceService;
        $this->financeService = $financeService;
    }

    public function getAdminDashboard()
    {
        $loginUser = Auth()->user();
        $scopedUserIds = $loginUser->role_id == 4 ? null : $this->getScopedUserIds();

        return [
            'summary_cards' => $this->summaryCardService->getCards($scopedUserIds),
            'charts' => $this->chartService->getCharts($scopedUserIds),
            'live_operations' => $this->liveOperationService->getLiveOperations($scopedUserIds),
            'performance' => $this->performanceService->getPerformanceData($scopedUserIds),
            'finance' => $this->financeService->getFinanceData($scopedUserIds),
        ];
    }

    private function getScopedUserIds(): array
    {
        $query = DB::table('users')->select('id')->whereNull('deleted_at');
        $scoped = UserHierarchy::applyUserScope($query, 'users');
        return $scoped->pluck('id')->toArray();
    }
}
