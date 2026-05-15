<?php

namespace App\Services\Expense;

use App\Models\Expense\ExpenseModules;
use App\Traits\UserHierarchy;
use Illuminate\Support\Facades\DB;
use App\Services\Media\MediaService;
use Exception;
use App\Repositories\KPI\kpi;

class ExpenseService
{
    public function index()
    {
        try {
            $filters = request()->post('filter');

            $view = request()->get('view') ??  null;
            if ($view === 'kpi') {
                return [
                    'status' => 'success',
                    'message' => 'expense fetch successfully.',
                    'data' =>  [],
                    'meta' =>  [],
                    'kpi' => (new kpi)->expenses(),
                ];
            }

            $cleanFilters = array_filter([
                'cmp_expense.id'     => $filters['expenseId'] ?? null,
                'cmp_expense.status' => $filters['status'] ?? null,
                'cmp_expense.title'  => !empty($filters['title']) ? ['like' => $filters['title']] : null,
            ], function ($value) {
                if ($value === null || $value === '') {
                    return false;
                }
                if (is_array($value) && isset($value['like']) && empty($value['like'])) {
                    return false;
                }
                return true;
            });


            if (isset($filters['user']) && $filters['user'] != null) {
                $cleanFilters['cmp_expense.add_by'] = $filters['user'];
            }

            $dateRange = $filters['dateRange'] ?? null;
            if ($dateRange && isset($dateRange['from'], $dateRange['to'])) {
                $cleanFilters['cmp_expense.created_at'] = [
                    'between' => [$dateRange['from'] . " 00:00:00", $dateRange['to'] . " 23:59:59"]
                ];
            }

            $lead_table = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'cmp_expense',
                'select' => ["cmp_expense.*", "users.user_name as add_by_name", "users.email as add_by_email"],
                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'users',
                        'on' => ['cmp_expense.add_by', '=', 'users.id']
                    ]
                ],
                'filters' => $cleanFilters,
                'custom_query' => function ($query) {
                    return UserHierarchy::applyUserScope(
                        $query,
                        'users'
                    );
                }
            ]);

            return [
                'status' => 'success',
                'message' => 'Company Expense fetch successfully.',
                'data' => $lead_table['data'] ?? [],
                'meta' => $lead_table['meta'] ?? []
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function expense_kpi()
    {
        $data = ExpenseModules::selectRaw("
            COUNT(*) as total_expense,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
            SUM(amount) as budget_used
        ")->first();

        return [
            'total_expense' => (int)$data->total_expense,
            'approved'      => (int)$data->approved,
            'pending'       => (int)$data->pending,
            'rejected'      => (int)$data->rejected,
            'budget_used'   => (float)$data->budget_used,
        ];
    }


    public function create($data)
    {
        try {
            $data['add_by'] = auth()->user()->id;
            $data['last_modified_by'] = auth()->id();
            DB::beginTransaction();
            $expense = ExpenseModules::create($data);
            $uploaded_tmp_files = [];
            if (isset($data['attachments'])) {
                foreach ($data['attachments'] as $fileName) {
                    $media = (new MediaService)->tmp_to_moveBucket($fileName);

                    if ($media['status']) {
                        $uploaded_tmp_files[] = $media['tmp_path'];
                    }
                    $saved = (new MediaService)->store($media['file_name'], [
                        "size" => $media['size_kb'],
                        "type" => $media['mime_type'],
                        "ref_table" => 'cmp_expense',
                        'ref_id' => $expense->id,
                        "hash" => base64_encode($media['file_name']),
                        "storage_type" => "private",
                        "access_type" => "private"
                    ]);
                }
            }
            foreach ($uploaded_tmp_files as $file) {
                if (file_exists($file)) unlink($file);
            }
            DB::commit();
            return [
                'success' => true,
                'message' => "Expense add successfully.",
                'data' => $expense
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }


    public function update($id, $data)
    {
        try {
            DB::beginTransaction();
            $expense = ExpenseModules::find($id);
            if (!$expense) {
                return [
                    'success' => false,
                    'message' => 'Expense not found.'
                ];
            }

            $old = $expense->toArray();
            $expense->update($data);
            $new = $expense->fresh()->toArray();

            $changes = [];
            foreach ($data as $key => $value) {
                if (($old[$key] ?? null) != ($new[$key] ?? null)) {
                    $changes[] = "{$key} {$old[$key]} to {$new[$key]}";
                }
            }
            $explainText = "Update data: " . implode(", ", $changes);
            (new \App\Services\History())->store([
                'explain_text' => $explainText,
                'reference_to' => "cmp_expense|{$id}"
            ]);
            DB::commit();
            return [
                'success' => true,
                'message' => "Expense Updated Successfully",
                'data' => $expense
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
