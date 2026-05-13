<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function getFinanceData($scopedUserIds)
    {
        return [
            'expense_vs_revenue' => $this->expenseVsRevenue($scopedUserIds),
            'monthly_order_graph' => $this->monthlyOrderGraph($scopedUserIds),
        ];
    }

    private function expenseVsRevenue($scopedUserIds)
    {
        $expense = DB::table('cmp_expense')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('add_by', $scopedUserIds))
            ->sum('price');

        return [
            'expense' => $expense,
            'revenue' => 0,
        ];
    }

    private function monthlyOrderGraph($scopedUserIds)
    {
        return DB::table('dealer_order')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(30))
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('created_by', $scopedUserIds))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();
    }
}
