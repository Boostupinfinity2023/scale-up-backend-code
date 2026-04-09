<?php

namespace App\Http\Controllers\Requirement;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Users\Visit_requirement;
use App\Services\Requirement\index;
use App\Http\Requests\Requirement\CreateRequests;
use App\Http\Requests\Requirement\UpdateRequests;

class Requirement extends Controller
{
    use \App\Traits\ApiResponse;
    protected $service;
    function __construct()
    {
        $this->service = new Visit_requirement();
    }

    public function add_requirement(Request $request)
    {
        $req = $request->post();
        $validated = $request->validate(
            [
                'source_type'    => 'required|string|max:255',
                'source_id'      => 'required|integer|min:1',
                'requirement'    => 'required|string|max:1000',
                'quantity'       => 'required|numeric|min:1',
                'quantity_type'  => 'required|string|max:50',
            ],
            [
                'source_type.required'   => 'Source type is required',
                'source_id.required'     => 'Source ID is required',
                'source_id.integer'      => 'Source ID must be a valid number',
                'requirement.required'   => 'Requirement description is required',
                'quantity.required'      => 'Quantity is required',
                'quantity.numeric'       => 'Quantity must be a number',
                'quantity.min'           => 'Quantity must be at least 1',
                'quantity_type.required' => 'Quantity type is required',
            ]
        );
        try {

            $response = $this->service->create([
                'requirement'   => $req['requirement'],
                'quantity'      => $req['quantity'],
                'quantity_type' => $req['quantity_type'],
                'source_type'   => $req['source_type'],
                'source_id'     => $req['source_id'],
                'created_by'    => auth()->id(),
                'status'        => 'pending',
            ]);
            return $this->successResponse([], $response['message'] ?? "request successfully execute.", 201);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function Create(CreateRequests $request)
    {
        try {
            $req = $request->validated();
            $requiremen = new index();

            $response = $requiremen->create($req);

            return $this->successResponse(
                [],
                $response['message'] ?? "request successfully execute.",
                201
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }


    public function update_requirement($id, UpdateRequests $request)
    {
        try {
            $req = $request->validated();
            $requiremen = new index();

            $response = $requiremen->update($id, $req);

            return $this->successResponse(
                [],
                $response['message'] ?? "request successfully execute.",
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }



    public function update_requirement_status($id, Request $request)
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:pending,sale,sold,cancelled',
            ]);

            $result = $this->service->updateStatus($id, $validated['status']);

            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
            $code = $e->getCode();
            if ($code < 100 || $code > 599) {
                $code = 500;
            }
            return $this->errorResponse($e->getMessage(), $code);
        }
    }
}
