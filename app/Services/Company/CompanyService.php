<?php

namespace App\Services\Company;

use App\Models\company\companyModule;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Exception;
use App\Services\Users\Visit_Schedule;
use Carbon\Carbon;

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
        $companies = $this->normalizeCompanyPayload($data);

        DB::beginTransaction();
        try {
            $createdCompanies = [];

            foreach ($companies as $companyData) {
                $companyData['ip_address'] = request()->ip();
                $companyData['dob'] = Carbon::parse('1970-01-01')->toDateString();

                if (array_key_exists('cmp_id', $companyData) && blank($companyData['cmp_id'])) {
                    $companyData['cmp_id'] = null;
                }

                $createdCompanies[] = companyModule::create($companyData);
            }

            DB::commit();

            return [
                'status' => 'success',
                'message' => count($createdCompanies) > 1 ? 'Companies created successfully.' : 'Company created successfully.',
                'data' => $createdCompanies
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

    private function normalizeCompanyPayload(array $data): array
    {
        if (isset($data['companies']) && is_array($data['companies'])) {
            return $data['companies'];
        }

        if (array_is_list($data) && !empty($data)) {
            return $data;
        }

        return [$data];
    }

    public function createCompanyApp(array $data)
    {
        DB::beginTransaction();
        try {
            $data['ip_address'] = request()->ip();
            $data['dob'] = Carbon::parse('1970-01-01')->toDateString();
            //  Create company
            $insertCompany = companyModule::create($data);

            //  Assign to logged-in user
            DB::table('usr_assigned_company')->insert([
                'usr_id' => auth()->id(),
                'cmp_id' => $insertCompany->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();

            return [
                'status' => 'success',
                'message' => 'Company created and assigned successfully.',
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
            if (array_key_exists('cmp_id', $data) && blank($data['cmp_id'])) {
                $data['cmp_id'] = null;
            }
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

    public function updateStatus($company_id, $status)
    {
        $companyIds = is_array($company_id) ? $company_id : [$company_id];
        $companyIds = array_values(array_filter(array_map('intval', $companyIds)));

        if (empty($companyIds)) {
            throw new Exception('Company not found', 404);
        }

        $companies = companyModule::whereIn('id', $companyIds)->get();

        if ($companies->isEmpty()) {
            throw new Exception('Company not found', 404);
        }

        $updatedCompanies = [];

        foreach ($companies as $company) {
            $company->status = $status;
            $company->ip_address = request()->ip();
            $company->save();

            $updatedCompanies[] = [
                'id' => $company->id,
                'owner_name' => $company->owner_name,
                'company_type' => $company->company_type,
                'status' => $company->status,
            ];
        }

        $message = $status === 'active'
            ? (count($updatedCompanies) > 1 ? 'Companies activated successfully.' : 'Company activated successfully.')
            : (count($updatedCompanies) > 1 ? 'Companies deactivated successfully.' : 'Company deactivated successfully.');

        return [
            'status' => 'success',
            'message' => $message,
            'data' => $updatedCompanies,
        ];
    }

    public function companyList()
    {
        try {
            $filters = request()->post('filter') ?: request()->input('filter', []);
            $cleanFilters = array_filter([
                'companies.cmp_id' => !empty($filters['cmp_id']) ? $filters['cmp_id'] : (!empty($filters['id']) ? $filters['id'] : null),
                'companies.company_type' => !empty($filters['company_type']) ? $filters['company_type'] : null,
                'companies.owner_name' => !empty($filters['customerName']) ? ['like' => $filters['customerName']] : null,
                'companies.phone' => !empty($filters['phoneNumber']) ? ['like' => $filters['phoneNumber']] : null,
                'companies.email' => !empty($filters['email']) ? ['like' => $filters['email']] : null,
                'companies.state' => !empty($filters['state']) ? ['like' => $filters['state']] : null,
                'companies.zone' => !empty($filters['zone']) ? $filters['zone'] : null,
                'companies.status' => !empty($filters['status']) ? $filters['status'] : null,
                'companies.created_at' => !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to'])
                    ? ['between' => [$filters['dateRange']['from'] . ' 00:00:00', $filters['dateRange']['to'] . ' 23:59:59']]
                    : null,
            ], function ($value) {
                if ($value === null || $value === '') {
                    return false;
                }
                if (is_array($value) && isset($value['like']) && empty($value['like'])) {
                    return false;
                }
                return true;
            });
            $tableConfig = [
                'table' => 'companies',
                'select' => ["companies.*"],
                'filters' => $cleanFilters
            ];

            // Handle is_prospective filter (supports boolean, 1/0, string '1'/'0', 'true'/'false', 'yes'/'no')
            $rawProspective = null;
            if (is_array($filters)) {
                if (array_key_exists('is_prospective', $filters)) {
                    $rawProspective = $filters['is_prospective'];
                } elseif (array_key_exists('isProspective', $filters)) {
                    $rawProspective = $filters['isProspective'];
                }
            }
            if ($rawProspective === null) {
                $rawProspective = request()->input('is_prospective') ?? request()->input('isProspective');
            }

            if ($rawProspective !== null && $rawProspective !== '') {
                $isProspective = filter_var($rawProspective, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($isProspective === null) {
                    if ($rawProspective === '1' || $rawProspective === 1 || strtolower(trim((string)$rawProspective)) === 'yes') {
                        $isProspective = true;
                    } elseif ($rawProspective === '0' || $rawProspective === 0 || strtolower(trim((string)$rawProspective)) === 'no') {
                        $isProspective = false;
                    }
                }

                if ($isProspective !== null) {
                    $tableConfig['custom_query'] = function ($query) use ($isProspective) {
                        if ($isProspective) {
                            $query->where('companies.is_prospective', 1);
                        } else {
                            $query->where(function ($q) {
                                $q->where('companies.is_prospective', 0)
                                  ->orWhereNull('companies.is_prospective');
                            });
                        }
                        return $query;
                    };
                }
            }

            $company = (new \App\Services\Global_Service\table())->getTableData($tableConfig);

            return [
                'status' => 'success',
                'message' => 'Company record fetch successfully.',
                'data' => $company['data'] ?? [],
                'meta' => $company['meta'] ?? []
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Failed to fetch companies.',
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

    public function company_visits($company_id, $company_type, $page = 1, $limit = 10)
    {
        $offset = ($page - 1) * $limit;

        $query = DB::table('visit_schedules')
            ->where('visit_schedules.reference_type', $company_type)
            ->where('visit_schedules.reference_id', $company_id)
            ->leftJoin('users as assigned_to', 'assigned_to.id', '=', 'visit_schedules.user_id')
            ->leftJoin('users as created_by', 'created_by.id', '=', 'visit_schedules.created_by')
            ->leftJoin('lead_comments', function ($join) {
                $join->on('lead_comments.source_id', '=', 'visit_schedules.id')
                    ->whereNull('lead_comments.parent_id')
                    ->where('lead_comments.source_type', 'visit');
            })
            ->select(
                'visit_schedules.id',
                'visit_schedules.reference_type',
                'visit_schedules.visit_type',
                'visit_schedules.visit_mode',
                'visit_schedules.location',
                'visit_schedules.followup_date_from',
                'visit_schedules.time',
                'visit_schedules.priority',
                'lead_comments.id as comment_id',
                'lead_comments.comment as comment',
                'assigned_to.user_name as assigned_person_name',
                'assigned_to.email as assigned_to_email',
                'created_by.user_name as created_by_name',
                'created_by.email as created_by_email'
            );

        $total = (clone $query)->count();

        $records = $query
            ->orderBy('visit_schedules.id', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return [
            'records' => $records,
            'meta' => [
                'total' => $total,
                'active_page' => (int) $page,
                'limit' => (int) $limit,
                'pages' => ceil($total / $limit)
            ],
        ];
    }

    public function company_details($company_id)
    {

        $view = request()->get('view', 'all');

        $page = request()->get('page', 1);
        $limit = request()->get('limit', 10);

        $responseData = [];

        // Fetch company
        $companydata = DB::table('companies')
            ->where('id', $company_id)
            ->first();

        if (!$companydata) {
            return [
                'success' => false,
                'message' => 'Company not found',
                'data' => []
            ];
        }

        $responseData['company'] = $companydata;

        // Fetch visits using reusable function
        if ($view === 'all' || $view === 'visits') {
            $responseData['visits'] = $this->company_visits($company_id, $companydata->company_type, $page, $limit);
        }
        if ($view === 'all' || $view === 'requirements') {
            $responseData['leads'] = $this->get_assigned_leads($company_id, $companydata->company_type, $page, $limit);
        }
        if ($view === 'all' || $view === 'users') {
            $responseData['assigned_users'] = $this->get_assigned_users($company_id, $page, $limit);
        }

        return [
            'success' => true,
            'message' => 'Company data fetched successfully.',
            'data' => $responseData,
        ];
    }

    public function get_assigned_leads($company_id = null, $company_type = null, $page = 1, $limit = 10)
    {
        $offset = ($page - 1) * $limit;
        $query = DB::table('leads')
            ->select(
                'id',
                'customer_name',
                'phone_number',
                'email',
                'address',
                'pin_code',
                'state',
                'district',
                'taluka',
                'interaction_type',
                'stage_of_construction',
                'client_interest',
                'lead_status',
                'deal_quantity',
                'deal_unit',
                'agent_id',
                'assign_dealer',
                'lead_source_type',
                'lead_source_id',
                'remarks',
                'expected_purchase_date',
                'consumer_finance',
                'created_at',
                'updated_at'
            );

        // Optional filters by company
        if ($company_id) {
            $query->where('assign_dealer', $company_id);
        }
        if ($company_type) {
            $query->where('lead_source_type', $company_type);
        }

        $total = (clone $query)->count();

        $records = $query
            ->orderBy('id', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return [
            'records' => $records,
            'meta' => [
                'total' => $total,
                'active_page' => (int) $page,
                'limit' => (int) $limit,
                'pages' => ceil($total / $limit)
            ],
        ];
    }

    public function get_assigned_users($company_id = null, $page = 1, $limit = 10)
    {
        $offset = ($page - 1) * $limit;

        $query = DB::table('usr_assigned_company')
            ->join('users', 'users.id', '=', 'usr_assigned_company.usr_id')
            ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
            ->select(
                'users.id',
                'users.user_name',
                'users.email',
                'users.contact_number',
                'usr_roles.role_name',
                'users.status',
            );

        if ($company_id) {
            $query->where('usr_assigned_company.cmp_id', $company_id);
        }

        $total = (clone $query)->count();

        $records = $query
            ->orderBy('users.id', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return [
            'records' => $records,
            'meta' => [
                'total' => $total,
                'active_page' => (int) $page,
                'limit' => (int) $limit,
                'pages' => $limit > 0 ? ceil($total / $limit) : 0
            ],
        ];
    }
}
