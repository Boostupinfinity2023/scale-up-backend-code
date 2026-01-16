<?php
namespace App\Services\Lead;
use App\Models\Leads\LeadModules;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Repositories\KPI\kpi;
use Exception;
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
                    "select" => ["leads.*"],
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
    
    public function view($leadId)
    {
        try {
    
            $limit = request()->get('limit', 10);
            $page  = request()->get('page', 1);
            $view  = request()->get('view', 'all');
            $offset = ($page - 1) * $limit;
    
            $responseData = [];
    
            /* ===================== LEAD (always once) ===================== */
            $lead = DB::table('leads')->where('id', $leadId)->first();
            $responseData['lead'] = $lead;
    
            /* ===================== VISITS ===================== */
            if ($view === 'all' || $view === 'visits') {
    
                $visitBaseQuery = DB::table('visit_schedules as vs')
                    ->where('vs.reference_type', 'lead')
                    ->where('vs.reference_id', $leadId);
    
                $totalVisits = (clone $visitBaseQuery)->count();
    
                $visits = (clone $visitBaseQuery)
                    ->leftJoin('users as u', 'u.id', '=', 'vs.user_id')
                    ->select('vs.*', 'u.user_name', 'u.email as user_email')
                    ->orderBy('vs.created_at', 'desc')
                    ->offset($offset)
                    ->limit($limit)
                    ->get();
    
                $responseData['visits'] = [
                    'records' => $visits,
                    'meta' => [
                        'total' => $totalVisits,
                        'page' => $page,
                        'limit' => $limit,
                        'has_more' => ($offset + $limit) < $totalVisits
                    ]
                ];
            }
    
            /* ===================== REQUIREMENTS ===================== */
            if ($view === 'all' || $view === 'requirements') {
    
                $requirementBaseQuery = DB::table('requirement_bucket as rb')
                    ->leftJoin('visit_schedules as vs', 'vs.id', '=', 'rb.source_id')
                    ->where(function ($q) use ($leadId) {
    
                        $q->where(function ($q1) use ($leadId) {
                            $q1->where('rb.source_type', 'lead')
                               ->where('rb.source_id', $leadId);
                        })
                        ->orWhere(function ($q2) use ($leadId) {
                            $q2->where('rb.source_type', 'visit')
                               ->where('vs.reference_type', 'lead')
                               ->where('vs.reference_id', $leadId);
                        });
                    });
    
                $totalRequirements = (clone $requirementBaseQuery)->count();
    
                $requirements = (clone $requirementBaseQuery)
                    ->leftJoin('users as u', 'u.id', '=', 'rb.created_by')
                    ->select('rb.*', 'u.user_name as created_by_name', 'u.email as created_by_email')
                    ->orderBy('rb.created_at', 'desc')
                    ->offset($offset)
                    ->limit($limit)
                    ->get();
    
                $responseData['requirements'] = [
                    'records' => $requirements,
                    'meta' => [
                        'total' => $totalRequirements,
                        'page' => $page,
                        'limit' => $limit,
                        'has_more' => ($offset + $limit) < $totalRequirements
                    ]
                ];
            }
    
            /* ===================== ACTIVITIES ===================== */
            if ($view === 'all' || $view === 'activities') {
    
                // IDs only if required
                $visitIds = isset($responseData['visits'])
                    ? collect($responseData['visits']['records'])->pluck('id')->toArray()
                    : [];
    
                $requirementIds = isset($responseData['requirements'])
                    ? collect($responseData['requirements']['records'])->pluck('id')->toArray()
                    : [];
    
                $activityBaseQuery = DB::table('history_buckets')
                    ->where(function ($query) use ($leadId, $visitIds, $requirementIds) {
    
                        $query->where(function ($q) use ($leadId) {
                            $q->where('reference_to', 'leads')
                              ->where('reference_id', $leadId);
                        });
    
                        if (!empty($visitIds)) {
                            $query->orWhere(function ($q) use ($visitIds) {
                                $q->where('reference_to', 'visit_schedule')
                                  ->whereIn('reference_id', $visitIds);
                            });
                        }
    
                        if (!empty($requirementIds)) {
                            $query->orWhere(function ($q) use ($requirementIds) {
                                $q->where('reference_to', 'requirement_bucket')
                                  ->whereIn('reference_id', $requirementIds);
                            });
                        }
                    });
    
                $totalActivities = (clone $activityBaseQuery)->count();
    
                $activities = (clone $activityBaseQuery)
                    ->orderBy('created_at', 'desc')
                    ->offset($offset)
                    ->limit($limit)
                    ->get();
    
                $responseData['activities'] = [
                    'records' => $activities,
                    'meta' => [
                        'total' => $totalActivities,
                        'page' => $page,
                        'limit' => $limit,
                        'has_more' => ($offset + $limit) < $totalActivities
                    ]
                ];
            }
    
            return [
                "success" => true,
                "message" => "Lead data fetched successfully.",
                "data" => $responseData
            ];
    
        } catch (\Exception $e) {
            throw $e;
        }
    }



    public function create($data)
    {
        try {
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
            $updated = LeadModules::where("id", $leadId)->update($data);
            $company = LeadModules::find($leadId);
            DB::commit();
            return [
                "status" => "success",
                "message" => "Company updated successfully.",
                "data" => $company,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                "status" => "error",
                "message" => "Failed to update company.",
                "error" => $e->getMessage(),
            ];
        }
    }
}
