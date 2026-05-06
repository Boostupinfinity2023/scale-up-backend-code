<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function getFinanceData()
    {
        return [
            'expense_vs_revenue' => $this->expenseVsRevenue(),
            'monthly_order_graph' => $this->monthlyOrderGraph(),
        ];
    }

    private function expenseVsRevenue()
    {
        $expense = DB::table('cmp_expense')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('price');

        return [
            'expense' => $expense,
            'revenue' => 0,
        ];
    }

    private function monthlyOrderGraph()
    {
        return DB::table('dealer_order')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();
    }
}
