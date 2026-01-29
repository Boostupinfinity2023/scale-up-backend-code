<?php

namespace App\Services\Company;
use App\Models\company\companyModule;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Exception;
use App\Services\Users\Visit_Schedule;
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
    
    public function company_details($company_id)
    {
        $view = request()->get('view', 'all');
    
        $visitService = new Visit_Schedule();
        $pagination = $visitService->getPagination();
        extract($pagination);
    
        $responseData = [];
    
        /* ================= COMPANY ================= */
        $responseData['company'] = DB::table('companies')
            ->where('id', $company_id)
            ->first();
    
        /* ================= VISITS ================= */
        if ($view === 'all' || $view === 'visits') {
    
            $visits = $visitService->fetchVisits(
                'company',
                $company_id,
                $limit,
                $offset
            );
    
            $responseData['visits'] = [
                'records' => $visits['records'],
                'meta' => [
                    'total' => $visits['total'],
                    'page' => $page,
                    'limit' => $limit,
                    'has_more' => ($offset + $limit) < $visits['total'],
                ],
            ];
        }
    
        /* ================= REQUIREMENTS ================= */
        if ($view === 'all' || $view === 'requirements') {
    
            $requirements = $visitService->fetchRequirements(
                'company',
                $company_id,
                $limit,
                $offset
            );
    
            $responseData['requirements'] = [
                'records' => $requirements['records'],
                'meta' => [
                    'total' => $requirements['total'],
                    'page' => $page,
                    'limit' => $limit,
                    'has_more' => ($offset + $limit) < $requirements['total'],
                ],
            ];
        }
    
        /* ================= ACTIVITIES (OPTIONAL) ================= */
        if ($view === 'all' || $view === 'activities') {
    
            $visitIds = isset($responseData['visits'])
                ? collect($responseData['visits']['records'])->pluck('id')->toArray()
                : [];
    
            $requirementIds = isset($responseData['requirements'])
                ? collect($responseData['requirements']['records'])->pluck('id')->toArray()
                : [];
    
            $activities = $visitService->fetchActivities(
                $company_id,          // reference id
                $visitIds,
                $requirementIds,
                $limit,
                $offset
            );
    
            $responseData['activities'] = [
                'records' => $activities['records'],
                'meta' => [
                    'total' => $activities['total'],
                    'page' => $page,
                    'limit' => $limit,
                    'has_more' => ($offset + $limit) < $activities['total'],
                ],
            ];
        }
    
        return [
            'success' => true,
            'message' => 'Company data fetched successfully.',
            'data' => $responseData,
        ];
    }
}
