<?php

use App\Services\Dashboard\ChartService;
use App\Services\Dashboard\DashboardService;
use App\Services\Dashboard\FinanceService;
use App\Services\Dashboard\LiveOperationService;
use App\Services\Dashboard\PerformanceService;
use App\Services\Dashboard\SummaryCardService;
use Illuminate\Support\Facades\Auth;

test('dashboard service returns the frontend-ready monthly performance payload', function () {
    Auth::shouldReceive('user')->andReturn((object) ['role_id' => 4]);

    $summary = \Mockery::mock(SummaryCardService::class);
    $summary->shouldReceive('getCards')->with(null)->andReturn([
        'total_employees' => 80,
        'present_today' => 68,
        'absent_today' => 12,
        'total_leads' => 540,
        'new_leads_today' => 18,
        'scheduled_visits' => 220,
        'new_visits_today' => 32,
        'dealer_orders_month' => 130,
        'new_dealer_today' => 9,
        'leave_applications' => 5,
        'new_leave_today' => 1,
    ]);

    $chart = \Mockery::mock(ChartService::class);
    $chart->shouldReceive('getCharts')->with(null)->andReturn(['lead_trend' => []]);

    $liveOps = \Mockery::mock(LiveOperationService::class);
    $liveOps->shouldReceive('getLiveOperations')->with(null)->andReturn(['live' => []]);

    $performance = \Mockery::mock(PerformanceService::class);
    $performance->shouldReceive('getPerformanceData')->with(null)->andReturn([
        'team_rows' => [],
        'performance_summary' => [],
    ]);

    $finance = \Mockery::mock(FinanceService::class);
    $finance->shouldReceive('getFinanceData')->with(null)->andReturn(['revenue' => 0]);

    $service = new DashboardService($summary, $chart, $liveOps, $performance, $finance);

    $data = $service->getAdminDashboard();

    expect($data)
        ->toHaveKey('summary_cards')
        ->toHaveKey('team_overview')
        ->toHaveKey('monthly_performance')
        ->and($data['summary_cards'])
        ->toHaveKey('total_dealers')
        ->toHaveKey('architects')
        ->toHaveKey('masons')
        ->toHaveKey('total_leads')
        ->toHaveKey('total_visits')
        ->toHaveKey('revisits');
});
