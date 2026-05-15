<?php

namespace App\Services\ReportGenerate\Exports;

use App\Traits\UserHierarchy;

use Illuminate\Support\Facades\DB;

class ExpenseExportReport
{
    private $progressCallback;

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }

    protected function applyFilters($query, $filters)
    {
        return $query->when(
            !empty($filters['expenseId']),
            fn($q) =>
            $q->where('cmp_expense.id', $filters['expenseId'])
        )
            ->when(
                !empty($filters['status']),
                fn($q) =>
                $q->where('cmp_expense.status', $filters['status'])
            )
            ->when(
                !empty($filters['title']),
                fn($q) =>
                $q->where('cmp_expense.title', 'like', '%' . trim($filters['title']) . '%')
            )
            ->when(
                !empty($filters['user']),
                fn($q) =>
                $q->where('cmp_expense.add_by', $filters['user'])
            )
            ->when(
                !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to']),
                fn($q) => $q->whereBetween('cmp_expense.created_at', [
                    $filters['dateRange']['from'] . ' 00:00:00',
                    $filters['dateRange']['to'] . ' 23:59:59',
                ])
            );
    }

    public function baseQuery($filters)
    {
        $query = DB::table('cmp_expense')
            ->leftJoin('users', 'cmp_expense.add_by', '=', 'users.id')
            ->leftJoin('file_buckets', function ($join) {
                $join->on('file_buckets.ref_id', '=', 'cmp_expense.id')
                    ->where('file_buckets.ref_table', '=', 'cmp_expense');
            });

        $query = UserHierarchy::applyUserScope(
            $query,
            'users'
        );

        return $this->applyFilters($query, $filters);
    }



    /*
    |--------------------------------------------------------------------------
    | COUNT FOR PROGRESS
    |--------------------------------------------------------------------------
    */
    public function getCount(array $filters): int
    {
        return $this->baseQuery($filters)->count();
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT EXPENSE REPORT
    |--------------------------------------------------------------------------
    */
    public function export($handle, array $filters): void
    {

        fputcsv($handle, [
            'Sr No',
            'Expense ID',
            'Title',
            'Amount',
            'Status',
            'Description',
            'Added By',
            'Added By Email',
            'Files',
            'Created At',
            'Updated At'
        ]);

        $sr = 1;

        $query = $this->baseQuery($filters)
            ->select(
                'cmp_expense.*',
                'users.user_name as add_by_name',
                'users.email as add_by_email',
                DB::raw("GROUP_CONCAT(file_buckets.file_name) as files")
            )
            ->groupBy(
                'cmp_expense.id',
                'users.user_name',
                'users.email'
            )
            ->orderByDesc('cmp_expense.id')

            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {
                    $baseUrl = config('app.file_bucket_base_url');
                    $images = '-';

                    if (!empty($row->files)) {
                        $fileArray = explode(',', $row->files);

                        $imageLinks = array_map(function ($file) use ($baseUrl) {
                            return $baseUrl . $file;
                        }, $fileArray);

                        $images = implode(' | ', $imageLinks);
                    }

                    fputcsv($handle, [
                        $sr++,
                        $row->id,
                        $row->title,
                        $row->price ?? $row->amount ?? 0,
                        $row->status,
                        $row->description ?? '-',
                        $row->add_by_name,
                        $row->add_by_email,
                        $images,
                        $row->created_at,
                        $row->updated_at
                    ]);
                }

                if ($this->progressCallback) {
                    call_user_func($this->progressCallback, count($rows));
                }
            });
    }
}
