<?php

namespace App\Services\Requirement;

use Exception;
use App\Services\Lead\LeadLogService;
use Illuminate\Support\Facades\DB;

class index
{
    function insert($data = [])
    {
        $data['created_by'] = auth()->id();
        $insert = DB::table("requirement_bucket")->insert($data);
        if ($insert) {
            return [
                'status' => 'success',
                'message' => 'The requirement has been stored successfully.',
            ];
        }
        throw new \Exception("Error: requirement not store please try again.");
    }

    public function create($request)
    {
        try {
            DB::beginTransaction();

            $request['created_by'] = auth()->id();

            $id = DB::table("requirement_bucket")->insertGetId($request);

            if (!$id) {
                DB::rollBack();
                return [
                    'status' => 'error',
                    'message' => 'Failed to store requirement.',
                ];
            }

            DB::commit();
            if (!empty($request['source_type']) && $request['source_type'] === 'lead') {
                $leadLogService = new LeadLogService();

                $leadLogService->createLog(
                    $request['source_id'],
                    'requirement_added',
                    $id,
                    auth()->id()
                );
            }

            return [
                'status' => 'success',
                'message' => 'The requirement has been stored successfully.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }


    public function update($id, $data)
    {
        try {
            DB::beginTransaction();

            $update = DB::table("requirement_bucket")->where("id", $id)->update($data);

            if (!$update) {
                DB::rollBack();
                return [
                    'status' => 'error',
                    'message' => 'Failed to update requirement.',
                ];
            }

            DB::commit();
            return [
                'status' => 'success',
                'message' => 'The requirement has been updated successfully.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
