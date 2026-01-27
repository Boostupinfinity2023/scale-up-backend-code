<?php

namespace App\Http\Controllers\v2\Authentication;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Hash;

class Login extends Controller
{
    use \App\Traits\ApiResponse;

    protected $loginService;

    public function __construct(\App\Services\Auth\LoginService $loginService)
    {
        $this->loginService = $loginService;
    }

    public function loginUser(\App\Http\Requests\Auth\LoginRequest $request)
    {
        try {

            $result = $this->loginService->loginByRole($request->validated());
            return $this->successResponse(
                $result['data'],
                $result['message'],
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