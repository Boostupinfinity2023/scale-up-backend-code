<?php

namespace App\Services\Company;
use App\Models\company\companyModule;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Exception;

class CompanyService
{
    /**
     * Handle company registernation.
     *
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function createCompany(array $data)
    {
        DB::beginTransaction();
        try {
            $data['ip_address'] = request()->ip();
            $insertCompany = companyModule::create($data);
            DB::commit();
            return [
                'status' => 'success',
                'message' => 'Company created successfully.',
                'data' => $insertCompany
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'status' => 'error',
                'message' => 'Failed to create company.',
                'error' => $e->getMessage()
            ];
        }
    }

    public function updateCompany($company_id, array $data = [])
    {
        DB::beginTransaction();
        try {
            $data['ip_address'] = request()->ip();
            $updated = companyModule::where('id', $company_id)->update($data);
            $company = companyModule::find($company_id);
            DB::commit();
            return [
                'status' => 'success',
                'message' => 'Company updated successfully.',
                'data' => $company
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'status' => 'error',
                'message' => 'Failed to update company.',
                'error' => $e->getMessage()
            ];
        }
    }

    public function companyList()
    {
        try {
            $filters = request()->post('filter');
            $cleanFilters = array_filter([
                'companies.id'     => !empty($filters['id']) ? $filters['id'] : null,
                'companies.company_type'     => !empty($filters['company_type']) ? $filters['company_type'] : null,
                'companies.company_name'  => !empty($filters['companyName']) ? ['like' => $filters['companyName']] : null,
                'companies.owner_name'  => !empty($filters['customerName']) ? ['like' => $filters['customerName']] : null,
                'companies.phone'  => !empty($filters['phoneNumber']) ? ['like' => $filters['phoneNumber']] : null,
                'companies.email'  => !empty($filters['email']) ? ['like' => $filters['email']] : null,
            ], function($value) {
                if ($value === null || $value === '') {
                    return false;
                }
                if (is_array($value) && isset($value['like']) && empty($value['like'])) {
                    return false;
                }
                return true;
            });
            $company = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'companies',
                'select' => ["companies.*"],
                'filters' => $cleanFilters
            ]);
            ;
            return [
                'status' => 'success',
                'message' => 'Company record fetch successfully.',
                'data' => $company['data'] ?? [],
                'meta' => $company['meta'] ?? []
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Failed to update company.',
                'error' => $e->getMessage()
            ];
        }
    }

    public function exportCompanyData()
    {
        $file = request()->file('attachment');

        if ($file) {
            $path = $file->getRealPath();
            $csv = array_map('str_getcsv', file($path));
            $columns = array_shift($csv);
            $companies = collect($csv)->map(function ($row) use ($columns) {
                return array_combine($columns, $row);
            });

            $inserted = 0;
            $updated = 0;
            $skipped = 0;

            foreach ($companies as $company) {
                try {
                    if (empty(trim($company['company_name'])) && empty(trim($company['phone']))) {
                        $skipped++;
                        continue;
                    }
                    $phone = trim($company['phone'] ?? '');
                    $result = companyModule::updateOrCreate(
                        ['phone' => $phone],
                        [
                            'company_name' => trim($company['company_name'] ?? ''),
                            'owner_name' => trim($company['owner_name'] ?? ''),
                            'company_type' => trim($company['company_type'] ?? ''),
                            'phone' => trim($company['phone'] ?? ''),
                            'alternate_phone' => trim($company['alternate_phone'] ?? ''),
                            'address' => trim($company['address'] ?? ''),
                            'gst_number' => trim($company['gst_number'] ?? ''),
                            'city' => trim($company['city'] ?? ''),
                            'state' => trim($company['state'] ?? ''),
                            'pincode' => trim($company['pincode'] ?? ''),
                            'ip_address' => request()->ip(),
                        ]
                    );
                    if ($result->wasRecentlyCreated) {
                        $inserted++;
                    } else {
                        $updated++;
                    }

                } catch (\Exception $e) {
                    $skipped++;
                    \Log::error('Company import failed: ' . $e->getMessage(), [
                        'data' => $company
                    ]);
                }
            }

            return [
                'success' => true,
                'data' => [
                    'inserted' => $inserted,
                    'updated' => $updated,
                    'skipped' => $skipped,
                    'total' => $companies->count()
                ],
                'message' => "Import completed. Inserted: {$inserted}, Updated: {$updated}, Skipped: {$skipped}"
            ];
        }

        return [
            'success' => false,
            'message' => 'No file uploaded'
        ];
    }
    
    public function company_details($company_id = null)
    {
        try {
    
            $limit  = request()->get('limit', 10);
            $page   = request()->get('page', 1);
            $offset = ($page - 1) * $limit;
    
            /* ================= COMPANY ================= */
            $company = DB::table('companies')
                ->where('id', $company_id)
                ->first();
    
            /* ================= VISITS ================= */
            $visitBaseQuery = DB::table('visit_schedules as vs')
                ->where('vs.reference_type', 'company')
                ->where('vs.reference_id', $company_id);
    
            $totalVisits = $visitBaseQuery->count();
    
            $visits = DB::table('visit_schedules as vs')
                ->leftJoin('users as u', 'u.id', '=', 'vs.user_id')
                ->leftJoin('visit_schedules_status as visit_status', 'vs.status', '=', 'visit_status.id')
                ->where('vs.reference_type', 'company')
                ->where('vs.reference_id', $company_id)
                ->select(
                    'vs.*',
                    'visit_status.status_name as visit_status',
                    'u.user_name as assigned_person_name',
                    'u.email as assigned_person_email',
                    DB::raw('(
                        SELECT COUNT(*)
                        FROM requirement_bucket rb
                        WHERE rb.source_type = "visit"
                          AND rb.source_id = vs.id
                    ) as total_requirement')
                )
                ->orderBy('vs.created_at', 'desc')
                ->offset($offset)
                ->limit($limit)
                ->get();
    
            /* ================= REQUIREMENTS ================= */
            $requirementBaseQuery = DB::table('requirement_bucket as rb')
                ->leftJoin('visit_schedules as vs', 'vs.id', '=', 'rb.source_id')
                ->where(function ($q) use ($company_id) {
    
                    // Direct company requirements
                    $q->where(function ($q1) use ($company_id) {
                        $q1->where('rb.source_type', 'company')
                           ->where('rb.source_id', $company_id);
                    })
    
                    // Visit based requirements
                    ->orWhere(function ($q2) use ($company_id) {
                        $q2->where('rb.source_type', 'visit')
                           ->where('vs.reference_type', 'company')
                           ->where('vs.reference_id', $company_id);
                    });
                });
    
            $totalRequirements = $requirementBaseQuery->count();
    
            $requirements = DB::table('requirement_bucket as rb')
                ->leftJoin('visit_schedules as vs', 'vs.id', '=', 'rb.source_id')
                ->leftJoin('users as u', 'u.id', '=', 'rb.created_by')
                ->where(function ($q) use ($company_id) {
    
                    // Direct company requirements
                    $q->where(function ($q1) use ($company_id) {
                        $q1->where('rb.source_type', 'company')
                           ->where('rb.source_id', $company_id);
                    })
    
                    // Visit based requirements
                    ->orWhere(function ($q2) use ($company_id) {
                        $q2->where('rb.source_type', 'visit')
                           ->where('vs.reference_type', 'company')
                           ->where('vs.reference_id', $company_id);
                    });
                })
                ->select(
                    'rb.*',
                    'u.user_name as created_by_name',
                    'u.email as created_by_email'
                )
                ->orderBy('rb.created_at', 'desc')
                ->offset($offset)
                ->limit($limit)
                ->get();
    
            /* ================= RESPONSE ================= */
            return [
                'success' => true,
                'message' => 'Company fetched successfully.',
                'data' => [
                    'company' => $company,
    
                    'visits' => [
                        'records' => $visits,
                        'meta' => [
                            'total' => $totalVisits,
                            'page' => $page,
                            'limit' => $limit,
                            'has_more' => ($offset + $limit) < $totalVisits
                        ]
                    ],
    
                    'requirements' => [
                        'records' => $requirements,
                        'meta' => [
                            'total' => $totalRequirements,
                            'page' => $page,
                            'limit' => $limit,
                            'has_more' => ($offset + $limit) < $totalRequirements
                        ]
                    ]
                ]
            ];
    
        } catch (\Exception $e) {
            throw $e;
        }
    }


}
