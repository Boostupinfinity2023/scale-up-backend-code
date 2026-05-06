<?php

namespace App\Services\Dashboard;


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
        return [
            'summary_cards' => $this->summaryCardService->getCards(),
            'charts' => $this->chartService->getCharts(),
            'live_operations' => $this->liveOperationService->getLiveOperations(),
            'performance' => $this->performanceService->getPerformanceData(),
            'finance' => $this->financeService->getFinanceData(),
        ];
    }
}
