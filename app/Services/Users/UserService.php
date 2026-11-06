<?php

namespace App\Services\Users;

use App\Repositories\Users\UserRepository;
use App\Models\Users\Assigned_shift;
use Carbon\Carbon;
use App\Services\Notification as Notify;
use Illuminate\Support\Facades\DB;
use App\Repositories\KPI\kpi;
use App\Traits\UserHierarchy;
use App\Services\Users\Visit_Schedule;

class UserService
{
    protected $repo;
    protected $module;
    public function __construct(UserRepository $repo)
    {
        $this->repo = $repo;
        $this->module = new Assigned_shift();
    }

    public function list()
    {
        try {
            $filters = request()->post('filter') ?? [];
            $view = request()->get('view') ?? null;
            if ($view === 'kpi') {
                return [
                    'status' => 'success',
                    'message' => 'record fetch successfully.',
                    'data' => [],
                    'meta' => [],
                    'kpi' => (new kpi)->users(),
                ];
            }
            $cleanFilters = [];
            if (!empty($filters['id'])) {
                $cleanFilters['users.id'] = $filters['id'];
            }
            if (!empty($filters['user_name'])) {
                $cleanFilters['users.user_name'] = ['like' => $filters['user_name']];
            }
            if (!empty($filters['state'])) {
                $cleanFilters['users.state'] = ['like' => $filters['state']];
            }
            if (!empty($filters['zone'])) {
                $cleanFilters['users.zone'] = ['like' => $filters['zone']];
            }
            if (!empty($filters['role_name'])) {
                $cleanFilters['usr_roles.role_name'] = ['like' => $filters['role_name']];
            }
            if (!empty($filters['email'])) {
                $cleanFilters['users.email'] = ['like' => $filters['email']];
            }
            if (!empty($filters['device_id'])) {
                $cleanFilters['users.device_id'] = ['like' => $filters['device_id']];
            }
            if (!empty($filters['device_name'])) {
                $cleanFilters['users.device_name'] = ['like' => $filters['device_name']];
            }
            if (!empty($filters['status'])) {
                $cleanFilters['users.Status'] = ['=' => $filters['status']];
            }
            if (!empty($filters['created_at']) && is_array($filters['created_at'])) {
                $cleanFilters['users.created_at'] = [
                    'between' => [
                        $filters['created_at']['from'] ?? null,
                        $filters['created_at']['to'] ?? null
                    ]
                ];
            }

            $allowedColumns = [
                'id' => 'users.id',
                'user_name' => 'users.user_name',
                'contact_number' => 'users.contact_number',
                'email' => 'users.email',
                'device_name' => 'users.device_name',
                'device_id' => 'users.device_id',
                'registered_device_id' => 'users.registered_device_id',
                'role_id' => 'users.role_id',
                'country' => 'users.country',
                'state' => 'users.state',
                'zone' => 'users.zone',
                'city' => 'users.city',
                'pin' => 'users.pin',
                'address' => 'users.address',
                'status' => 'users.status',
                'created_at' => 'users.created_at',
                'parent_user_id' => 'users.parent_user_id',
                'joining_date' => 'users.joining_date',
                'created_by_name' => DB::raw('MAX(created_by.user_name) as created_by_name'),

                'role_name' => DB::raw('MAX(usr_roles.role_name) as role_name'),
                'adhar_card_number' => DB::raw('MAX(usr_additional_information.adhar_card_number) as adhar_card_number'),
                'pan_card_number' => DB::raw('MAX(usr_additional_information.pan_card_number) as pan_card_number'),
                'account_number' => DB::raw('MAX(usr_additional_information.account_number) as account_number'),
                'driving_license_number' => DB::raw('MAX(usr_additional_information.driving_license_number) as driving_license_number'),
                'total_Dealer' => DB::raw("COUNT(DISTINCT CASE WHEN companies.company_type = 'Dealer' THEN usr_assigned_company.cmp_id END) as total_Dealer"),
                'total_Architect' => DB::raw("COUNT(DISTINCT CASE WHEN companies.company_type = 'Architect' THEN usr_assigned_company.cmp_id END) as total_Architect"),
                'total_Mason' => DB::raw("COUNT(DISTINCT CASE WHEN companies.company_type = 'Mason' THEN usr_assigned_company.cmp_id END) as total_Mason"),
            ];




            $selectColumns = array_values($allowedColumns);

            $requestedColumns = request()->input('columns');

            if (!empty($requestedColumns) && is_array($requestedColumns)) {
                $selectColumns = [];

                foreach ($requestedColumns as $col) {
                    if (isset($allowedColumns[$col])) {
                        $selectColumns[] = $allowedColumns[$col];
                    }
                }

                // fallback safety
                if (empty($selectColumns)) {
                    $selectColumns = array_values($allowedColumns);
                }
            }



            $list = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'users',
                'select' => $selectColumns,
                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'usr_roles',
                        'on' => ['users.role_id', '=', 'usr_roles.id']
                    ],
                    [
                        'type' => 'left',
                        'table' => 'users as created_by',
                        'on' => ['users.create_by', '=', 'created_by.id']
                    ],
                    [
                        'type' => 'left',
                        'table' => 'usr_additional_information',
                        'on' => ['users.id', '=', 'usr_additional_information.usr_id']
                    ],
                    [
                        'type' => 'left',
                        'table' => 'usr_assigned_company',
                        'on' => ['users.id', '=', 'usr_assigned_company.usr_id']
                    ],
                    [
                        'type' => 'left',
                        'table' => 'companies',
                        'on' => ['usr_assigned_company.cmp_id', '=', 'companies.id']
                    ]
                ],
                'filters' => $cleanFilters,
                'group_by' => [
                    'users.id',
                ],
                'custom_query' => function ($query) {
                    return UserHierarchy::applyUserScope(
                        $query,
                        'users'
                    );
                }
            ]);

            return [
                'status' => 'success',
                'message' => 'record fetch successfully.',
                'data' => $list['data'] ?? [],
                'meta' => $list['meta'] ?? []
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function create($data)
    {
        return $this->repo->create($data);
    }

    public function update($id, $data)
    {
        return $this->repo->update($id, $data);
    }

    public function delete($id)
    {
        return $this->repo->delete($id);
    }

    public function updateStatus($id, $status)
    {
        if ((int) $id === (int) auth()->id()) {
            throw new \Exception('You cannot change your own account status.');
        }

        $user = $this->repo->updateStatus($id, $status);

        return [
            'data' => [
                'id' => $user->id,
                'user_name' => $user->user_name,
                'status' => $user->status,
            ],
            'message' => $status === 'active'
                ? 'User activated successfully.'
                : 'User deactivated successfully.',
        ];
    }

    public function resetRegisteredDevice($id)
    {
        $user = $this->repo->resetRegisteredDevice((int) $id);

        return [
            'data' => [
                'id' => $user->id,
                'registered_device_id' => $user->registered_device_id,
            ],
            'message' => 'Registered device reset successfully.',
        ];
    }

    public function visit_shift($user_id = null, array $data = [])
    {
        if (empty($data)) {
            throw new \Exception("request body is empty or not set.");
        }
        $insertRecords = [];
        $insertRequirement = [];
        $errors = [];
        DB::beginTransaction();

        try {

            foreach ($data as $index => $item) {

                $from = Carbon::parse($item['followup_date_from']);
                $to = Carbon::parse($item['followup_date_to']);

                $exists = $this->module::where('user_id', $user_id)
                    ->where('reference_type', $item['reference_type'])
                    ->where('reference_id', $item['reference_id'])
                    ->where('status', 1)
                    ->where(function ($q) use ($from, $to) {
                        $q->whereBetween('followup_date_from', [$from, $to])
                            ->orWhereBetween('followup_date_to', [$from, $to])
                            ->orWhere(function ($q2) use ($from, $to) {
                                $q2->where('followup_date_from', '<=', $from)
                                    ->where('followup_date_to', '>=', $to);
                            });
                    })
                    ->exists();

                if ($exists) {
                    $errors[] = [
                        "serial_number" => $index,
                        "message" => "Visit already running within this date range."
                    ];
                    continue;
                }

                $insertRecords[] = [
                    'user_id' => $user_id,
                    'reference_type' => $item['reference_type'],
                    'reference_id' => $item['reference_id'],
                    'priority' => $item['priority'],
                    'visit_mode' => $item['followup_mode'] ?? null,
                    'followup_date_from' => $item['followup_date_from'],
                    'followup_date_to' => $item['followup_date_to'],
                    'status' => 1,
                    'created_by' => auth()->id(),
                ];

                $insertRequirement[] = [
                    'user_id' => $user_id,
                    'reference_type' => $item['reference_type'],
                    'reference_id' => $item['reference_id'],
                    'requirement' => $item['requirement'],
                    'quantity' => $item['quantity'],
                    'priority' => $item['priority'],
                    'visit_mode' => $item['followup_mode'] ?? null,
                    'followup_date_from' => $item['followup_date_from'],
                    'followup_date_to' => $item['followup_date_to'],
                    'status' => 1,
                    'created_by' => auth()->id(),
                ];
            }

            if (!empty($insertRecords)) {

                $this->module->insert($insertRecords);
                $insertedIds = $this->module::orderBy('id', 'desc')
                    ->take(count($insertRecords))
                    ->pluck('id')
                    ->reverse()
                    ->values()
                    ->toArray();

                foreach ($insertRequirement as $i => $shift) {
                    $insertId = $insertedIds[$i];
                    if (isset($shift['requirement']) && !empty($shift['requirement'])) {
                        DB::table('requirement_bucket')->insert([
                            'requirement' => $shift['requirement'],
                            'quantity' => $shift['quantity'],
                            'source' => 'visit',
                            'source_type' => 'visit',
                            'source_id' => $insertId,
                            'status' => 1,
                            'created_by' => auth()->id(),
                            'created_at' => now(),
                        ]);
                    }
                    // Notification
                    (new Notify())->create([
                        'usr_id' => $shift['user_id'],
                        'notifiable_type' => "VisitSchedule",
                        'notifiable_id' => $shift['reference_id'],
                        'title' => "New Visit Assigned",
                        'message' => "You have been assigned a visit for reference {$shift['reference_type']} ID {$shift['reference_id']}.",
                        'priority' => $shift['priority']
                    ]);

                    (new \App\Services\History)->store([
                        'explain_text' => "Visit scheduled for {$shift['reference_type']} ID {$shift['reference_id']}",
                        'reference_to' => "{$shift['reference_type']}|{$shift['reference_id']}",
                    ]);
                }
            }
            DB::commit();
            return [
                "success" => true,
                "message" => "Visit assigned successfully",
                "error" => $errors
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }


    function visit_list()
    {
        try {
            $filters = request()->post("filter") ?: request()->input("filter", []);
            $view = request()->get('view') ?? null;

            if ($view === 'kpi') {
                return [
                    'status' => 'success',
                    'message' => 'visit fetch successfully.',
                    'data' => [],
                    'meta' => [],
                    'kpi' => (new kpi)->visits(),
                ];
            }

            // Handle is_prospective filter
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

            $isProspective = null;
            if ($rawProspective !== null && $rawProspective !== '') {
                $isProspective = filter_var($rawProspective, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($isProspective === null) {
                    if ($rawProspective === '1' || $rawProspective === 1 || strtolower(trim((string)$rawProspective)) === 'yes') {
                        $isProspective = true;
                    } elseif ($rawProspective === '0' || $rawProspective === 0 || strtolower(trim((string)$rawProspective)) === 'no') {
                        $isProspective = false;
                    }
                }
            }

            $cleanFilters = array_filter([
                "visit_schedules.id" => $filters["id"] ?? null,
                "visit_schedules.reference_id" => $filters["source_id"] ?? $filters["reference_id"] ?? null,
                "visit_schedules.visit_type" => !empty($filters["visit_type"]) ? trim($filters["visit_type"]) : null,
                "visit_schedules.visit_mode" => $filters["visit_mode"] ?? null,
                "visit_schedules.reference_type" => !empty($filters["visit_entries_type"]) ? trim($filters["visit_entries_type"]) : (!empty($filters["reference_type"]) ? trim($filters["reference_type"]) : null),
                "visit_schedules.priority" => $filters["priority"] ?? null,
                "visit_schedules.followup_date_from" =>
                    !empty($filters["dateRange"]["from"])
                    ? [">=" => $filters["dateRange"]["from"] . ' 00:00:00']
                    : null,
                "visit_schedules.followup_date_to" =>
                    !empty($filters["dateRange"]["to"])
                    ? ["<=" => $filters["dateRange"]["to"] . ' 23:59:59']
                    : null,
                "visit_schedules.created_at" =>
                    !empty($filters["created_at"]["from"]) && !empty($filters["created_at"]["to"])
                    ? ["between" => [
                        $filters["created_at"]["from"] . ' 00:00:00',
                        $filters["created_at"]["to"] . ' 23:59:59',
                    ]]
                    : null,
            ], function ($value) {
                if ($value === null || $value === "") {
                    return false;
                }
                if (is_array($value) && isset($value["like"]) && empty($value["like"])) {
                    return false;
                }
                return true;
            });

            $list = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'visit_schedules',
                'select' => [
                    'visit_schedules.id',
                    'visit_schedules.purpose',
                    'visit_schedules.location',
                    'visit_schedules.reference_id',
                    'visit_schedules.visit_type',
                    'visit_schedules.reference_type',
                    'visit_schedules.user_id',
                    'visit_schedules.status',
                    'visit_schedules.visit_mode',
                    'visit_schedules.priority',
                    'visit_schedules.followup_date_from',
                    'visit_schedules.followup_date_to',
                    'visit_schedules.time',
                    'visit_schedules.created_at',

                    DB::raw("
                    CASE 
                        WHEN visit_schedules.reference_type = 'lead' THEN leads.customer_name
                        WHEN visit_schedules.reference_type = 'Dealer' THEN companies.owner_name
                        WHEN visit_schedules.reference_type = 'Architect' THEN companies.owner_name
                        WHEN visit_schedules.reference_type = 'Mason' THEN companies.owner_name
                        ELSE NULL
                    END AS customer_name
                "),

                    DB::raw("
                    CASE 
                        WHEN visit_schedules.reference_type IN ('Dealer', 'Architect', 'Mason') THEN COALESCE(companies.is_prospective, 0)
                        ELSE NULL
                    END AS is_prospective
                "),

                    'visit_schedules_status.text_color',
                    'visit_schedules_status.bg_color',
                    'visit_schedules_status.status_name as visit_status',

                    'users.user_name as assigned_person_name',
                    'users.email as assigned_person_email',

                    DB::raw('COUNT(requirement_bucket.id) as total_requirement'),
                ],

                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'requirement_bucket',
                        'on' => ['requirement_bucket.source_type', '=', DB::raw("'visit'")],
                        'additional_on' => [
                            ['requirement_bucket.source_id', '=', 'visit_schedules.id']
                        ]
                    ],

                    [
                        'type' => 'left',
                        'table' => 'visit_schedules_status',
                        'on' => ['visit_schedules_status.id', '=', 'visit_schedules.status'],
                    ],

                    [
                        'type' => 'left',
                        'table' => 'users',
                        'on' => ['users.id', '=', 'visit_schedules.user_id'],
                    ],

                    [
                        'type' => 'left',
                        'table' => 'leads',
                        'on' => ['leads.id', '=', 'visit_schedules.reference_id'],
                        'where' => [
                            ['visit_schedules.reference_type', '=', 'lead']
                        ]
                    ],

                    [
                        'type' => 'left',
                        'table' => 'companies',
                        'on' => ['companies.id', '=', 'visit_schedules.reference_id'],
                        'where_in' => [
                            'visit_schedules.reference_type' => ['Dealer', 'Architect', 'Mason']
                        ]
                    ]
                ],

                'filters' => $cleanFilters,

                'group_by' => [
                    'visit_schedules.id',
                    'visit_schedules.purpose',
                    'visit_schedules.location',
                    'visit_schedules.reference_id',
                    'visit_schedules.visit_type',
                    'visit_schedules.reference_type',
                    'visit_schedules.user_id',
                    'visit_schedules.status',
                    'visit_schedules.visit_mode',
                    'visit_schedules.priority',
                    'visit_schedules.followup_date_from',
                    'visit_schedules.followup_date_to',
                    'visit_schedules.time',
                    'visit_schedules.created_at',
                    'visit_schedules_status.text_color',
                    'visit_schedules_status.bg_color',
                    'visit_schedules_status.status_name',
                    'users.user_name',
                    'users.email',
                    'companies.owner_name',
                    'companies.is_prospective',
                    'leads.customer_name'
                ],
                'custom_query' => function ($query) use ($isProspective) {
                    $query = UserHierarchy::applyUserScope(
                        $query,
                        'users'
                    );

                    if ($isProspective !== null) {
                        if ($isProspective) {
                            $query->whereIn('visit_schedules.reference_type', ['Dealer', 'Architect', 'Mason'])
                                  ->where('companies.is_prospective', 1);
                        } else {
                            $query->whereIn('visit_schedules.reference_type', ['Dealer', 'Architect', 'Mason'])
                                  ->where(function ($q) {
                                      $q->where('companies.is_prospective', 0)
                                        ->orWhereNull('companies.is_prospective');
                                  });
                        }
                    }

                    return $query;
                },
            ]);

            return [
                'status' => 'success',
                'message' => 'record fetch successfully.',
                'data' => $list['data'] ?? [],
                'meta' => $list['meta'] ?? []
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }



    function visits()
    {
        try {

            $filters = request()->post("filter");
            $view = request()->get('view') ?? null;
            if ($view === 'kpi') {
                return [
                    'status' => 'success',
                    'message' => 'visit fetch successfully.',
                    'data' => [],
                    'meta' => [],
                    'kpi' => (new kpi)->visits(),
                ];
            }
            $cleanFilters = array_filter(
                [
                    "visit_schedules.id" => $filters["id"] ?? null,
                    "visit_schedules.reference_id" => $filters["source_id"] ?? null,
                    "visit_schedules.visit_mode" => $filters["visit_mode"] ?? null,
                    "visit_schedules.reference_type" => $filters["visit_entries_type"] ?? null,
                    "visit_schedules.priority" => $filters["priority"] ?? null,
                    "visit_schedules.followup_date_from" => !empty($filters["dateRange"]["from"]) ? [">=" => $filters["dateRange"]["from"]] : null,
                    "visit_schedules.followup_date_to" => !empty($filters["dateRange"]["to"]) ? ["<=" => $filters["dateRange"]["to"]] : null,
                ],
                function ($value) {
                    if ($value === null || $value === "") {
                        return false;
                    }
                    if (is_array($value) && isset($value["like"]) && empty($value["like"])) {
                        return false;
                    }
                    return true;
                }
            );
            $list = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'visit_schedules',
                'select' => [
                    'visit_schedules.id',
                    'visit_schedules.purpose',
                    'visit_schedules.location',
                    'visit_schedules.reference_id',
                    'visit_schedules.reference_type',
                    'visit_schedules.user_id',
                    'visit_schedules.status',
                    'visit_schedules.visit_mode',
                    'visit_schedules.priority',
                    'visit_schedules.followup_date_from',
                    'visit_schedules.followup_date_to',
                    'visit_schedules.time',
                    'visit_schedules.created_at',

                    DB::raw("
                        CASE 
                            WHEN visit_schedules.reference_type = 'company' 
                                THEN companies.owner_name
                            WHEN visit_schedules.reference_type = 'lead' 
                                THEN leads.customer_name
                            ELSE NULL
                            END AS customer_name
                        "),

                    'visit_schedules_status.text_color',
                    'visit_schedules_status.bg_color',
                    'visit_schedules_status.status_name as visit_status',

                    'users.user_name as assigned_person_name',
                    'users.email as assigned_person_email',

                    DB::raw('COUNT(requirement_bucket.id) as total_requirement'),
                ],

                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'requirement_bucket',
                        'on' => ['requirement_bucket.source_type', '=', DB::raw("'visit'")],
                        'additional_on' => [
                            ['requirement_bucket.source_id', '=', 'visit_schedules.id']
                        ]
                    ],

                    [
                        'type' => 'left',
                        'table' => 'visit_schedules_status',
                        'on' => ['visit_schedules_status.id', '=', 'visit_schedules.status'],
                    ],
                    [
                        'type' => 'left',
                        'table' => 'users',
                        'on' => ['users.id', '=', 'visit_schedules.user_id'],
                    ],
                    [
                        'type' => 'left',
                        'table' => 'leads',
                        'on' => ['leads.id', '=', 'visit_schedules.reference_id'],
                        'where' => [
                            ['visit_schedules.reference_type', '=', 'lead']
                        ]
                    ],
                    [
                        'type' => 'left',
                        'table' => 'companies',
                        'on' => ['visit_schedules.reference_type', '=', DB::raw("'company'")],
                        'additional_on' => [
                            ['visit_schedules.reference_id', '=', 'companies.id']
                        ]
                    ]
                ],
                'filters' => $cleanFilters,
                'group_by' => ['visit_schedules.id'],
                'custom_query' => function ($query) use ($filters) {
                    $query->where('visit_schedules.user_id', auth()->id());
                    return $query;
                }
            ]);
            return [
                'status' => 'success',
                'message' => 'record fetch successfully.',
                'data' => $list['data'] ?? [],
                'meta' => $list['meta'] ?? []
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    // public function app_visit_list()
    // {
    //     try {
    //         $userId = (int)request()->get("user_id") ?? NULL;
    //         $filters = request()->post("filter");
    //         $view = request()->get('view') ??  null;
    //         if ($view === 'kpi') {
    //             return [
    //                 'status' => 'success',
    //                 'message' => 'visit fetch successfully.',
    //                 'data' =>  [],
    //                 'meta' =>  [],
    //                 'kpi' => (new kpi)->visits(),
    //             ];
    //         }
    //         $cleanFilters = array_filter(
    //             [
    //                 "visit_schedules.id" => $filters["id"] ?? null,
    //                 "visit_schedules.location" => $filters["location"] ?? null,
    //                 "visit_schedules.reference_id" => $filters["source_id"] ?? null,
    //                 "visit_schedules.visit_type" => $filters["visit_type"] ?? null,
    //                 "visit_schedules.visit_mode" => $filters["visit_mode"] ?? null,
    //                 "visit_schedules.reference_type" => $filters["visit_entries_type"] ?? null,
    //                 "visit_schedules.priority" => $filters["priority"] ?? null,
    //                 "visit_schedules.followup_date_from" =>
    //                 !empty($filters["dateRange"]["from"])
    //                     ? [">=" => $filters["dateRange"]["from"]]
    //                     : null,
    //                 "visit_schedules.followup_date_to" =>
    //                 !empty($filters["dateRange"]["to"])
    //                     ? ["<=" => $filters["dateRange"]["to"]]
    //                     : null,
    //             ],
    //             function ($value) {
    //                 if ($value === null || $value === "") {
    //                     return false;
    //                 }
    //                 if (
    //                     is_array($value) &&
    //                     isset($value["like"]) &&
    //                     empty($value["like"])
    //                 ) {
    //                     return false;
    //                 }
    //                 return true;
    //             }
    //         );
    //         $list = (new \App\Services\Global_Service\table())->getTableData([
    //             'table' => 'visit_schedules',
    //             'select' => [
    //                 'visit_schedules.id',
    //                 'visit_schedules.purpose',
    //                 'visit_schedules.location',
    //                 'visit_schedules.reference_id',
    //                 'visit_schedules.visit_type',
    //                 'visit_schedules.reference_type',
    //                 'visit_schedules.user_id',
    //                 'visit_schedules.status',
    //                 'visit_schedules.visit_mode',
    //                 'visit_schedules.priority',
    //                 'visit_schedules.followup_date_from',
    //                 'visit_schedules.followup_date_to',
    //                 'visit_schedules.time',
    //                 'visit_schedules.created_at',

    //                 DB::raw("
    //                     CASE 
    //                         WHEN visit_schedules.reference_type = 'company' 
    //                             THEN companies.owner_name
    //                         WHEN visit_schedules.reference_type = 'lead' 
    //                             THEN leads.customer_name
    //                         ELSE NULL
    //                         END AS customer_name
    //                     "),

    //                 'visit_schedules_status.text_color',
    //                 'visit_schedules_status.bg_color',
    //                 'visit_schedules_status.status_name as visit_status',

    //                 'users.user_name as assigned_person_name',
    //                 'users.email as assigned_person_email',

    //                 DB::raw('COUNT(requirement_bucket.id) as total_requirement'),
    //             ],

    //             'joins' => [
    //                 [
    //                     'type' => 'left',
    //                     'table' => 'requirement_bucket',
    //                     'on' => ['requirement_bucket.source_type', '=', DB::raw("'visit'")],
    //                     'additional_on' => [
    //                         ['requirement_bucket.source_id', '=', 'visit_schedules.id']
    //                     ]
    //                 ],

    //                 [
    //                     'type' => 'left',
    //                     'table' => 'visit_schedules_status',
    //                     'on' => ['visit_schedules_status.id', '=', 'visit_schedules.status'],
    //                 ],
    //                 [
    //                     'type' => 'left',
    //                     'table' => 'users',
    //                     'on' => ['users.id', '=', 'visit_schedules.user_id'],
    //                 ],
    //                 [
    //                     'type' => 'left',
    //                     'table' => 'leads',
    //                     'on' => ['leads.id', '=', 'visit_schedules.reference_id'],
    //                     'where' => [
    //                         ['visit_schedules.reference_type', '=', 'lead']
    //                     ]
    //                 ],
    //                 [
    //                     'type' => 'left',
    //                     'table' => 'companies',
    //                     'on' => ['visit_schedules.reference_type', '=', DB::raw("'company'")],
    //                     'additional_on' => [
    //                         ['visit_schedules.reference_id', '=', 'companies.id']
    //                     ]
    //                 ]
    //             ],
    //             'filters' => $cleanFilters,
    //             'group_by' => [
    //                 'visit_schedules.id',
    //                 'visit_schedules.purpose',
    //                 'visit_schedules.location',
    //                 'visit_schedules.reference_id',
    //                 'visit_schedules.visit_type',
    //                 'visit_schedules.reference_type',
    //                 'visit_schedules.user_id',
    //                 'visit_schedules.status',
    //                 'visit_schedules.visit_mode',
    //                 'visit_schedules.priority',
    //                 'visit_schedules.followup_date_from',
    //                 'visit_schedules.followup_date_to',
    //                 'visit_schedules.time',
    //                 'visit_schedules.created_at',
    //                 'visit_schedules_status.text_color',
    //                 'visit_schedules_status.bg_color',
    //                 'visit_schedules_status.status_name',
    //                 'users.user_name',
    //                 'users.email',
    //                 'companies.owner_name',
    //                 'leads.customer_name'
    //             ],
    //             'custom_query' => function ($query) use ($filters) {
    //                 $query->where('visit_schedules.user_id', auth()->id());
    //                 return $query;
    //             }
    //         ]);
    //         return [
    //             'status' => 'success',
    //             'message' => 'record fetch successfully.',
    //             'data' => $list['data'] ?? [],
    //             'meta' => $list['meta'] ?? []
    //         ];
    //     } catch (\Exception $e) {
    //         throw $e;
    //     }
    // }


    public function app_visit_list()
    {
        try {
            $userId = (int) request()->get("user_id") ?? NULL;
            $filters = request()->post("filter");
            $view = request()->get('view') ?? null;

            if ($view === 'kpi') {
                return [
                    'status' => 'success',
                    'message' => 'visit fetch successfully.',
                    'data' => [],
                    'meta' => [],
                    'kpi' => (new kpi)->visits(),
                ];
            }

            $search = $filters['search'] ?? null; // ✅ added

            $cleanFilters = array_filter(
                [
                    "visit_schedules.id" => $filters["id"] ?? null,
                    "visit_schedules.location" => $filters["location"] ?? null,
                    "visit_schedules.reference_id" => $filters["source_id"] ?? null,
                    "visit_schedules.visit_type" => $filters["visit_type"] ?? null,
                    "visit_schedules.visit_mode" => $filters["visit_mode"] ?? null,
                    "visit_schedules.reference_type" => $filters["visit_entries_type"] ?? null,
                    "visit_schedules.priority" => $filters["priority"] ?? null,

                    "visit_schedules.followup_date_from" =>
                        !empty($filters["dateRange"]["from"])
                        ? [">=" => $filters["dateRange"]["from"]]
                        : null,

                    "visit_schedules.followup_date_to" =>
                        !empty($filters["dateRange"]["to"])
                        ? ["<=" => $filters["dateRange"]["to"]]
                        : null,
                ],
                function ($value) {
                    if ($value === null || $value === "") {
                        return false;
                    }
                    return true;
                }
            );

            $list = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'visit_schedules',

                'select' => [
                    'visit_schedules.id',
                    'visit_schedules.purpose',
                    'visit_schedules.location',
                    'visit_schedules.reference_id',
                    'visit_schedules.visit_type',
                    'visit_schedules.reference_type',
                    'visit_schedules.user_id',
                    'visit_schedules.status',
                    'visit_schedules.visit_mode',
                    'visit_schedules.priority',
                    'visit_schedules.followup_date_from',
                    'visit_schedules.followup_date_to',
                    'visit_schedules.time',
                    'visit_schedules.created_at',

                    DB::raw("
                    CASE 
                        WHEN visit_schedules.reference_type = 'company' 
                            THEN companies.owner_name
                        WHEN visit_schedules.reference_type = 'lead' 
                            THEN leads.customer_name
                        ELSE NULL
                    END AS customer_name
                "),

                    'visit_schedules_status.text_color',
                    'visit_schedules_status.bg_color',
                    'visit_schedules_status.status_name as visit_status',

                    'users.user_name as assigned_person_name',
                    'users.email as assigned_person_email',

                    DB::raw('COUNT(requirement_bucket.id) as total_requirement'),
                ],

                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'requirement_bucket',
                        'on' => ['requirement_bucket.source_type', '=', DB::raw("'visit'")],
                        'additional_on' => [
                            ['requirement_bucket.source_id', '=', 'visit_schedules.id']
                        ]
                    ],
                    [
                        'type' => 'left',
                        'table' => 'visit_schedules_status',
                        'on' => ['visit_schedules_status.id', '=', 'visit_schedules.status'],
                    ],
                    [
                        'type' => 'left',
                        'table' => 'users',
                        'on' => ['users.id', '=', 'visit_schedules.user_id'],
                    ],
                    [
                        'type' => 'left',
                        'table' => 'leads',
                        'on' => ['leads.id', '=', 'visit_schedules.reference_id'],
                        'where' => [
                            ['visit_schedules.reference_type', '=', 'lead']
                        ]
                    ],
                    [
                        'type' => 'left',
                        'table' => 'companies',
                        'on' => ['visit_schedules.reference_type', '=', DB::raw("'company'")],
                        'additional_on' => [
                            ['visit_schedules.reference_id', '=', 'companies.id']
                        ]
                    ]
                ],

                'filters' => $cleanFilters,

                'group_by' => [
                    'visit_schedules.id',
                    'visit_schedules.purpose',
                    'visit_schedules.location',
                    'visit_schedules.reference_id',
                    'visit_schedules.visit_type',
                    'visit_schedules.reference_type',
                    'visit_schedules.user_id',
                    'visit_schedules.status',
                    'visit_schedules.visit_mode',
                    'visit_schedules.priority',
                    'visit_schedules.followup_date_from',
                    'visit_schedules.followup_date_to',
                    'visit_schedules.time',
                    'visit_schedules.created_at',
                    'visit_schedules_status.text_color',
                    'visit_schedules_status.bg_color',
                    'visit_schedules_status.status_name',
                    'users.user_name',
                    'users.email',
                    'companies.owner_name',
                    'leads.customer_name'
                ],

                // ✅ ONLY THIS PART ADDED
                'custom_query' => function ($query) use ($filters, $search) {

                    $query->where('visit_schedules.user_id', auth()->id());

                    if (!empty($search)) {
                        $query->where(function ($q) use ($search) {
                            $q->where('visit_schedules.location', 'like', "%{$search}%")
                                ->orWhere('visit_schedules.visit_type', 'like', "%{$search}%")
                                ->orWhere('visit_schedules.visit_mode', 'like', "%{$search}%")
                                ->orWhere('visit_schedules.priority', 'like', "%{$search}%")
                                ->orWhere('users.user_name', 'like', "%{$search}%")
                                ->orWhere('users.email', 'like', "%{$search}%")
                                ->orWhere('leads.customer_name', 'like', "%{$search}%")
                                ->orWhere('companies.owner_name', 'like', "%{$search}%");
                        });
                    }

                    return $query;
                }
            ]);

            return [
                'status' => 'success',
                'message' => 'record fetch successfully.',
                'data' => $list['data'] ?? [],
                'meta' => $list['meta'] ?? []
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function information($user_id = null)
    {
        try {
            $user_id = (int) $user_id;

            $document = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'usr_additional_information',
                'select' => [
                    'usr_additional_information.id',
                    'usr_additional_information.usr_id',
                    'usr_additional_information.adhar_card_number',
                    'usr_additional_information.pan_card_number',
                    'usr_additional_information.account_number',
                    'usr_additional_information.driving_license_number',

                    'adhar_file.file_name as adhar_file_name',
                    'adhar_file.size as adhar_file_size',
                    'adhar_file.type as adhar_file_type',

                    'pan_file.file_name as pan_file_name',
                    'pan_file.size as pan_file_size',
                    'pan_file.type as pan_file_type',

                    'bank_file.file_name as bank_file_name',
                    'bank_file.size as bank_file_size',
                    'bank_file.type as bank_file_type',

                    'dl_file.file_name as dl_file_name',
                    'dl_file.size as dl_file_size',
                    'dl_file.type as dl_file_type',
                ],

                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'usr_document_bucket',
                        'on' => ['usr_document_bucket.usr_id', '=', 'usr_additional_information.usr_id']
                    ],
                    [
                        'type' => 'left',
                        'table' => 'file_buckets as adhar_file',
                        'on' => ['adhar_file.id', '=', 'usr_document_bucket.adharcard']
                    ],
                    [
                        'type' => 'left',
                        'table' => 'file_buckets as pan_file',
                        'on' => ['pan_file.id', '=', 'usr_document_bucket.pancard']
                    ],
                    [
                        'type' => 'left',
                        'table' => 'file_buckets as bank_file',
                        'on' => ['bank_file.id', '=', 'usr_document_bucket.bank_passbook']
                    ],
                    [
                        'type' => 'left',
                        'table' => 'file_buckets as dl_file',
                        'on' => ['dl_file.id', '=', 'usr_document_bucket.driving_license']
                    ],
                ],
                'custom_query' => function ($query) use ($user_id) {
                    if ($user_id) {
                        $query->where('usr_additional_information.usr_id', $user_id);
                    }
                    return $query;
                }
            ]);
            $companyService = new \App\Services\Company\AssignedCompanyService();

            $list = $companyService->getAssignedCompanies($user_id);
            return [
                'status' => 'success',
                'message' => 'Record fetch successfully.',
                'data' => ['company' => $list['data'] ?? [], 'document' => $document['data'][0] ?? []],
                'meta' => $list['meta'] ?? []
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    protected function requirement_bucket_finder($type, $id)
    {
        $data = DB::table('requirement_bucket')
            ->select(["requirement_bucket.*", "user.user_name", "user.email"])
            ->where("source_type", $type)
            ->leftJoin('users as user', 'user.id', '=', 'requirement_bucket.created_by')
            ->where("source_id", $id)->get();
        return $data ?? [];
    }

    public function visit_information($visit_id)
    {
        try {
            $visitService = new Visit_Schedule();
            $baseQuery = DB::table('visit_schedules as vs')->where("vs.id", $visit_id);
            $find_information = (clone $baseQuery)
                ->leftJoin('users as u', 'u.id', '=', 'vs.user_id')
                ->leftJoin('visit_schedules_status as visit_status', 'vs.status', '=', 'visit_status.id')

                ->leftJoin('leads as l', function ($join) {
                    $join->on('l.id', '=', 'vs.reference_id')
                        ->where('vs.reference_type', 'lead');
                })
                ->leftJoin('companies as c', function ($join) {
                    $join->on('c.id', '=', 'vs.reference_id')
                        ->where('vs.reference_type', 'company');
                })
                ->select(
                    'vs.*',
                    'u.user_name as assigned_person_name',
                    'u.email as assigned_person_email',
                    'visit_status.status_name as visit_status',
                    DB::raw("
                        CASE
                            WHEN vs.reference_type = 'company' THEN c.owner_name
                            WHEN vs.reference_type = 'lead' THEN l.customer_name
                            ELSE NULL
                        END as customer_name
                    "),
                    DB::raw('(
                        SELECT COUNT(*)
                        FROM requirement_bucket rb
                        WHERE rb.source_type = "visit"
                          AND rb.source_id = vs.id
                    ) as total_requirement')
                )
                ->first();
            $find_information->requirement = $visitService->fetchRequirements("visit", $visit_id, 50)['records'] ?? [];
            return [
                'status' => 'success',
                'message' => 'fetch data successfully.',
                'data' => $find_information
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function visit_location_information($visit_id)
    {
        try {

            if (empty((int) $visit_id)) {
                throw new \Exception("visit id is missing or invalid");
            }

            //  use container (not new)
            $visitService = new Visit_Schedule();

            $find_information = DB::table('visit_schedules as vs')
                ->where("vs.id", $visit_id)

                ->leftJoin('users as u', 'u.id', '=', 'vs.user_id')
                ->leftJoin('visit_schedules_status as visit_status', 'vs.status', '=', 'visit_status.id')

                ->leftJoin('leads as l', function ($join) {
                    $join->on('l.id', '=', 'vs.reference_id')
                        ->where('vs.reference_type', 'lead');
                })

                ->leftJoin('companies as c', function ($join) {
                    $join->on('c.id', '=', 'vs.reference_id')
                        ->where('vs.reference_type', 'company');
                })

                ->select(
                    'vs.*',
                    'u.user_name as assigned_person_name',
                    'u.email as assigned_person_email',
                    'visit_status.status_name as visit_status',

                    DB::raw("
                    CASE
                        WHEN vs.reference_type = 'company' THEN c.owner_name
                        WHEN vs.reference_type = 'lead' THEN l.customer_name
                        ELSE NULL
                    END as customer_name
                "),

                    DB::raw('(
                    SELECT COUNT(*)
                    FROM requirement_bucket rb
                    WHERE rb.source_type = "visit"
                      AND rb.source_id = vs.id
                ) as total_requirement')
                )

                ->first();

            //  handle null safely
            if (!$find_information) {
                return [
                    'status' => 'success',
                    'message' => 'No visit found.',
                    'data' => null
                ];
            }

            //  attach requirements
            $find_information->requirement =
                $visitService->fetchRequirements("visit", $visit_id, 50)['records'] ?? [];

            return [
                'status' => 'success',
                'message' => 'fetch data successfully.',
                'data' => $find_information
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function getProfileWithImage($userId)
    {
        try {
            $user = $this->repo->find($userId);
            if (!$user) {
                throw new \Exception('User not found.');
            }

            $profileImage = DB::table('file_buckets')
                ->where('ref_table', 'users')
                ->where('ref_id', $userId)
                ->value('file_name');

            $role = DB::table('usr_roles')
                ->where('id', $user->role_id)
                ->first();

            $information = DB::table('usr_additional_information')
                ->select(
                    'usr_additional_information.id',
                    'usr_additional_information.usr_id',
                    'usr_additional_information.adhar_card_number',
                    'usr_additional_information.pan_card_number',
                    'usr_additional_information.account_number',
                    'usr_additional_information.driving_license_number',

                    'adhar_file.hash_id as adhar_file_hash',
                    'pan_file.hash_id as pan_file_hash',
                    'bank_file.hash_id as back_file_hash',
                    'dl_file.hash_id as dl_file_hash',

                )

                ->leftJoin('usr_document_bucket', 'usr_document_bucket.usr_id', '=', 'usr_additional_information.usr_id')
                ->leftJoin('file_buckets as adhar_file', 'adhar_file.id', '=', 'usr_document_bucket.adharcard')
                ->leftJoin('file_buckets as pan_file', 'pan_file.id', '=', 'usr_document_bucket.pancard')
                ->leftJoin('file_buckets as bank_file', 'bank_file.id', '=', 'usr_document_bucket.bank_passbook')
                ->leftJoin('file_buckets as dl_file', 'dl_file.id', '=', 'usr_document_bucket.driving_license')


                ->where('usr_additional_information.usr_id', $userId)
                ->first();
            // if ($information) {
            //     $information->adhar_file_url = route('media.private', ['hash_id' => $information->adhar_file_hash]);
            //     $information->pan_file_url = route('media.private', ['hash_id' => $information->pan_file_hash]);
            //     $information->back_file_url = route('media.private', ['hash_id' => $information->back_file_hash]);
            //     $information->dl_file_url = route('media.private', ['hash_id' => $information->dl_file_hash]);
            // }

            if ($information) {
                $information->adhar_file_url = $information->adhar_file_hash
                    ? route('media.private', ['hash_id' => $information->adhar_file_hash])
                    : null;

                $information->pan_file_url = $information->pan_file_hash
                    ? route('media.private', ['hash_id' => $information->pan_file_hash])
                    : null;

                $information->back_file_url = $information->back_file_hash
                    ? route('media.private', ['hash_id' => $information->back_file_hash])
                    : null;

                $information->dl_file_url = $information->dl_file_hash
                    ? route('media.private', ['hash_id' => $information->dl_file_hash])
                    : null;
            }

            $profileImageUrl = $profileImage ? route('image', ['folderName' => 'profile_images', 'fileName' => $profileImage]) : null;

            return [
                'data' => [
                    'user' => $user,
                    'profile_image_url' => $profileImageUrl,
                    'role' => $role,
                    'information' => $information
                ],
                'message' => 'Profile details fetched successfully.',
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateProfileImage($userId, $image)
    {


        try {

            $fileName = $image->store('profile_images', 'public');
            $fileNameOnly = basename($fileName); // Extract only the file name

            DB::table('file_buckets')->updateOrInsert(
                [
                    'ref_table' => 'users',
                    'ref_id' => $userId,
                    'access_type' => 'public',
                    'storage_type' => 'public',
                ],
                [
                    'file_name' => $fileNameOnly,
                    'size' => $image->getSize(),
                    'type' => $image->getMimeType(),
                    'updated_at' => now(),
                ]
            );

            return [
                'data' => ['file_name' => $fileNameOnly],
                'message' => 'Profile image updated successfully.',
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateProfile($userId, $data)
    {
        try {
            $user = $this->repo->update($userId, $data);

            $additionalInfo = [];
            $fields = ['adhar_card_number', 'pan_card_number', 'account_number', 'driving_license_number'];

            foreach ($fields as $field) {
                if (array_key_exists($field, $data)) {
                    $additionalInfo[$field] = $data[$field];
                }
            }

            if (!empty($additionalInfo)) {
                DB::table('usr_additional_information')->updateOrInsert(['usr_id' => $userId], $additionalInfo);
            }

            return [
                'data' => $user,
                'message' => 'Profile updated successfully.',
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    // public function conpany_list($type)
    // {
    //     try {


    //         $allowedColumns = [
    //             'id' => 'companies.id',
    //             'company_name' => 'companies.company_name',
    //             'owner_name' => 'companies.owner_name',
    //             'company_type' => 'companies.company_type',
    //             'email' => 'companies.email',
    //             'phone' => 'companies.phone',
    //             'alternate_phone' => 'companies.alternate_phone',
    //             'address' => 'companies.address',
    //             'gst_number' => 'companies.gst_number',
    //             'city' => 'companies.city',
    //             'state' => 'companies.state',
    //             'pincode' => 'companies.pincode',
    //             'ip_address' => 'companies.ip_address',
    //             'created_at' => 'companies.created_at',
    //             'updated_at' => 'companies.updated_at',

    //         ];

    //         $selectColumns = array_values($allowedColumns);

    //         $list = (new \App\Services\Global_Service\table())->getTableData([
    //             'table' => 'companies',
    //             'select' => $selectColumns,
    //             'custom_query' => function ($query) use ($type) {
    //                 if ($type) {
    //                     $query->where('companies.company_type', $type);
    //                 }
    //                 return $query;
    //             }
    //         ]);

    //         return [
    //             'status' => 'success',
    //             'message' => 'record fetch successfully.',
    //             'data' => $list['data'] ?? [],
    //             'meta' => $list['meta'] ?? []
    //         ];
    //     } catch (\Exception $e) {
    //         throw $e;
    //     }
    // }

    public function conpany_list($type)
    {
        try {
            $allowedColumns = [
                'id' => 'companies.id',
                'company_name' => 'companies.company_name',
                'owner_name' => 'companies.owner_name',
                'company_type' => 'companies.company_type',
                'email' => 'companies.email',
                'phone' => 'companies.phone',
                'alternate_phone' => 'companies.alternate_phone',
                'address' => 'companies.address',
                'gst_number' => 'companies.gst_number',
                'city' => 'companies.city',
                'state' => 'companies.state',
                'pincode' => 'companies.pincode',
                'ip_address' => 'companies.ip_address',
                'created_at' => 'companies.created_at',
                'updated_at' => 'companies.updated_at',
            ];

            $selectColumns = array_values($allowedColumns);

            $list = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'companies',
                'select' => $selectColumns,
                'custom_query' => function ($query) use ($type) {

                    //  Apply company type filter
                    if ($type) {
                        $query->where('companies.company_type', $type);
                    }

                    //  JOIN with assigned companies table
                    $query->join(
                        'usr_assigned_company',
                        'companies.id',
                        '=',
                        'usr_assigned_company.cmp_id'
                    );

                    //  Filter by logged-in user
                    $query->where('usr_assigned_company.usr_id', auth()->id());

                    return $query;
                }
            ]);

            return [
                'status' => 'success',
                'message' => 'record fetch successfully.',
                'data' => $list['data'] ?? [],
                'meta' => $list['meta'] ?? []
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }



}
