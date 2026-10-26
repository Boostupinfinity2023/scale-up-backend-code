<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;
use App\Traits\UserHierarchy;

class UserExportReport
{
    private $progressCallback;

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }


    private function applyFilters($query, array $filters)
    {
        return $query

            ->when(
                !empty($filters['id']),
                fn($q) => $q->where('users.id', $filters['id'])
            )

            ->when(
                !empty($filters['user_name']),
                fn($q) =>
                $q->where('users.user_name', 'like', '%' . trim($filters['user_name']) . '%')
            )

            ->when(
                !empty($filters['state']),
                fn($q) =>
                $q->where('users.state', 'like', '%' . trim($filters['state']) . '%')
            )

            ->when(
                !empty($filters['zone']),
                fn($q) =>
                $q->where('users.zone', 'like', '%' . trim($filters['zone']) . '%')
            )

            ->when(
                !empty($filters['role_name']),
                fn($q) =>
                $q->where('usr_roles.role_name', 'like', '%' . trim($filters['role_name']) . '%')
            )

            ->when(
                !empty($filters['email']),
                fn($q) =>
                $q->where('users.email', 'like', '%' . trim($filters['email']) . '%')
            )

            ->when(
                !empty($filters['device_id']),
                fn($q) =>
                $q->where('users.device_id', 'like', '%' . trim($filters['device_id']) . '%')
            )

            ->when(
                !empty($filters['device_name']),
                fn($q) =>
                $q->where('users.device_name', 'like', '%' . trim($filters['device_name']) . '%')
            )

            ->when(
                !empty($filters['created_at']['from']) && !empty($filters['created_at']['to']),
                fn($q) => $q->whereBetween('users.created_at', [
                    $filters['created_at']['from'] . ' 00:00:00',
                    $filters['created_at']['to'] . ' 23:59:59',
                ])
            )

            ->when(
                !empty($filters['status']),
                fn($q) =>
                $q->where('users.status', $filters['status'])
            );
    }

    private function baseQuery(array $filters)
    {
        $query = DB::table('users')
            ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id');

        // APPLY HIERARCHY HERE
        $query = UserHierarchy::applyUserScope(
            $query,
            'users'
        );

        // APPLY FILTERS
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
    | EXPORT USERS
    |--------------------------------------------------------------------------
    */
    public function export($handle, array $filters): void
    {
        fputcsv($handle, [
            'Sr No',
            'User ID',
            'User Name',
            'Contact Number',
            'Email',
            'Role Name',
            'Total Dealer',
            'Total Architect',
            'Total Mason',
            'Device Name',
            'Device ID',
            'Status',
            'Country',
            'State',
            'Zone',
            'City',
            'Pin',
            'Address',
            'Created At',
            'Updated At'
        ]);

        $sr = 1;

        $this->baseQuery($filters)
            ->select(
                'users.*',
                'usr_roles.role_name',
                DB::raw("(SELECT COUNT(DISTINCT uac.cmp_id) FROM usr_assigned_company uac INNER JOIN companies c ON uac.cmp_id = c.id WHERE uac.usr_id = users.id AND c.company_type = 'Dealer') as total_Dealer"),
                DB::raw("(SELECT COUNT(DISTINCT uac.cmp_id) FROM usr_assigned_company uac INNER JOIN companies c ON uac.cmp_id = c.id WHERE uac.usr_id = users.id AND c.company_type = 'Architect') as total_Architect"),
                DB::raw("(SELECT COUNT(DISTINCT uac.cmp_id) FROM usr_assigned_company uac INNER JOIN companies c ON uac.cmp_id = c.id WHERE uac.usr_id = users.id AND c.company_type = 'Mason') as total_Mason")
            )
            ->orderByDesc('users.id')
            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {

                    fputcsv($handle, [
                        $sr++,
                        $row->id,
                        $row->user_name,
                        $row->contact_number,
                        $row->email,
                        $row->role_name,
                        $row->total_Dealer ?? 0,
                        $row->total_Architect ?? 0,
                        $row->total_Mason ?? 0,
                        $row->device_name,
                        $row->device_id,
                        $row->status,
                        $row->country,
                        $row->state,
                        $row->zone,
                        $row->city,
                        $row->pin,
                        $row->address,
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
