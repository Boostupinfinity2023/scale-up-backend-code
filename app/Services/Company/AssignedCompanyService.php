<?php

namespace App\Services\Company;

use App\Services\Global_Service\table;
use Illuminate\Support\Facades\DB;

class AssignedCompanyService
{
    /**
     * Get assigned company list
     */
    public function getAssignedCompanies($user_id = null, $page = 1, $limit = 20)
    {
        return (new table())->getTableData([
            'table' => 'usr_assigned_company',
            'limit' => $limit,
            'page' => $page,
            'select' => [
                'usr_assigned_company.cmp_id',
                'companies.owner_name',
                'companies.company_type',
                'companies.email',
            ],

            'joins' => [
                [
                    'type' => 'left',
                    'table' => 'companies',
                    'on' => ['usr_assigned_company.cmp_id', '=', 'companies.id']
                ]
            ],

            'custom_query' => function ($query) use ($user_id) {

                if (!empty($user_id)) {
                    $query->where('usr_assigned_company.usr_id', (int)$user_id);
                }

                return $query;
            }
        ]);
    }

    public function assignCompanies($usr_id, array $cmp_ids)
    {
        try {

            $inserted = [];
            $alreadyAssigned = [];

            foreach ($cmp_ids as $cmp_id) {

                $exists = DB::table('usr_assigned_company')
                    ->where('usr_id', $usr_id)
                    ->where('cmp_id', $cmp_id)
                    ->exists();

                if ($exists) {
                    $alreadyAssigned[] = $cmp_id;
                    continue;
                }

                DB::table('usr_assigned_company')->insert([
                    'usr_id' => $usr_id,
                    'cmp_id' => $cmp_id,
                ]);

                $inserted[] = $cmp_id;
            }

            return [
                'status' => true,
                'message' => 'Company assignment completed',
                'data' => [
                    'assigned' => $inserted,
                    'already_assigned' => $alreadyAssigned
                ]
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function removeAssignedCompanies($usr_id, array $cmp_ids)
    {
        try {

            $deleted = DB::table('usr_assigned_company')
                ->where('usr_id', $usr_id)
                ->whereIn('cmp_id', $cmp_ids)
                ->delete();

            return [
                'status' => true,
                'message' => 'Assigned companies removed successfully',
                'data' => $deleted
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
