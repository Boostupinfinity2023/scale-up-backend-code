<?php
namespace App\Services\Lead;
use App\Models\Leads\LeadModules;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Repositories\KPI\kpi;
use Exception;
use App\Services\Users\Visit_Schedule;
class LeadService
{
    public function index()
    {
        $filters = request()->post("filter");
        $view = request()->get('view') ??  null;
            if($view === 'kpi')
            {
                return [
                    'status' => 'success',
                    'message' => 'lead fetch successfully.',
                    'data' =>  [],
                    'meta' =>  [],
                    'kpi' => (new kpi)->leads(),
                ];
            }
        $cleanFilters = array_filter(
            [
                "leads.id" => $filters["leadId"] ?? null,
                "leads.customer_name" => !empty($filters["customerName"])
                    ? ["like" => $filters["customerName"]]
                    : null,
                "leads.phone_number" => !empty($filters["phoneNumber"])
                    ? ["like" => $filters["phoneNumber"]]
                    : null,
                "leads.email" => !empty($filters["email"])
                    ? ["like" => $filters["email"]]
                    : null,
                "leads.agent_id" => !empty($filters["agent_id"])
                    ? ["like" => $filters["agent_id"]]
                    : null,
                "leads.created_at" =>
                    !empty($filters["dateRange"]["from"]) &&
                    !empty($filters["dateRange"]["to"])
                        ? [
                            "between" => [
                                $filters["dateRange"]["from"],
                                $filters["dateRange"]["to"],
                            ],
                        ]
                        : null,
            ],
            function ($value) {
                if ($value === null || $value === "") {
                    return false;
                }
                if (
                    is_array($value) &&
                    isset($value["like"]) &&
                    empty($value["like"])
                ) {
                    return false;
                }
                return true;
            }
        );

        try {
            $lead_table = (new \App\Services\Global_Service\table())->getTableData(
                [
                    "table" => "leads",
                    "select" => ["leads.*" , "users.user_name as responsive_person_name" ,  "users.email as responsive_person_email"],
                    'joins' => [
                        [
                            'type' => 'left',
                            'table' => 'users',
                            'on' => ['leads.agent_id', '=', 'users.id']
                        ]
                    ],
                    "filters" => $cleanFilters,
                ]
            );
            return [
                "status" => "success",
                "message" => "Company record fetch successfully.",
                "data" => $lead_table["data"] ?? [],
                "meta" => $lead_table["meta"] ?? [],
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }

     public function lead_list()
    {
        $status = request()->get("status");
   
        $filters = request()->post("filter");
        $view = request()->get('view') ??  null;
            if($view === 'kpi')
            {
                return [
                    'status' => 'success',
                    'message' => 'lead fetch successfully.',
                    'data' =>  [],
                    'meta' =>  [],
                    'kpi' => (new kpi)->leads(),
                ];
            }
            
            $cleanFilters = array_filter([
                'leads.id' => $filters['leadId'] ?? null,
                'leads.customer_name' => $filters['customerName'] ?? null,
                'leads.phone_number' => $filters['phoneNumber'] ?? null,
                'leads.email' => $filters['email'] ?? null,
                'leads.created_at' => !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to']) ? [ "between" => [  $filters['dateRange']['from'], $filters['dateRange']['to']], ] : null,
            ], function($value) {
                if ($value === null || $value === '') {
                    return false;
                }
                if (is_array($value) && isset($value['like']) && empty($value['like'])) {
                    return false;
                }
                return true;
            });

        try {
            $lead_table = (new \App\Services\Global_Service\table())->getTableData(
                [
                    "table" => "leads",
                    "select" => ["leads.*" , "users.user_name as responsive_person_name" ,  "users.email as responsive_person_email"],
                    'joins' => [
                        [
                            'type' => 'left',
                            'table' => 'users',
                            'on' => ['leads.agent_id', '=', 'users.id']
                        ]
                    ],
                    "filters" => $cleanFilters,
                    'custom_query' => function ($query) use ($status, $filters) {
                    if ($status !== "all" && !is_null($status)) {
                        $query->where('leads.lead_status', $status);
                    }
                    if (empty($filters['agent_id'])) {
                        $query->where('leads.agent_id', auth()->id());
                    }
                    return $query;
                }
                ]
            );
            return [
                "status" => "success",
                "message" => "Lead record fetch successfully.",
                "data" => $lead_table["data"] ?? [],
                "meta" => $lead_table["meta"] ?? [],
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    public function view($leadId)
    {
        $view = request()->get('view', 'all');
    
        $visitService = new Visit_Schedule();
        $pagination = $visitService->getPagination();
        extract($pagination);
    
        $responseData = [];
    
        /* ================= LEAD ================= */
        $responseData['lead'] = DB::table('leads')
            ->where('id', $leadId)
            ->first();
    
        /* ================= VISITS ================= */
        if ($view === 'all' || $view === 'visits') {
    
            $visits = $visitService->fetchVisits('lead', $leadId, $limit, $offset);
    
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
    
            $requirements = $visitService->fetchRequirements('lead', $leadId, $limit, $offset);
    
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
    
        /* ================= ACTIVITIES ================= */
        if ($view === 'all' || $view === 'activities') {
    
            $visitIds = isset($responseData['visits'])
                ? collect($responseData['visits']['records'])->pluck('id')->toArray()
                : [];
    
            $requirementIds = isset($responseData['requirements'])
                ? collect($responseData['requirements']['records'])->pluck('id')->toArray()
                : [];
    
            $activities = $visitService->fetchActivities(
                $leadId,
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
            'message' => 'Lead data fetched successfully.',
            'data' => $responseData,
        ];
    }

    public function create($data)
    {
        try {
            $data['agent_id'] = isset($data['assign_to']) ? $data['assign_to'] : NULL;
            $lead = LeadModules::create($data);
            return [
                "success" => true,
                "message" => "Lead has been created successfully.",
                "data" => $lead,
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function createByAgent($data)
    {
        try {
            $data['agent_id'] = auth()->id();
            $lead = LeadModules::create($data);
            return [
                "success" => true,
                "message" => "Lead has been created successfully.",
                "data" => $lead,
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function update($leadId, array $data = [])
    {
        DB::beginTransaction();
        try {
            $data['agent_id'] = isset($data['assign_to']) ? $data['assign_to'] : NULL;
            unset($data['assign_to']);
            $updated = LeadModules::where("id", $leadId)->update($data);
            DB::commit();
            return [
                "status" => "success",
                "message" => "Company updated successfully.",
                "data" => [],
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                "status" => "error",
                "message" => $e->getMessage(),
                "error" => $e->getMessage(),
            ];
        }
    }

    public function updateStatus($leadId, $status)
    {
        try {
            LeadModules::where("id", $leadId)->update(['lead_status' => $status]);
            return [
                "status" => "success",
                "message" => "Lead status updated successfully.",
                "data" => [],
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
