<?php
namespace App\Http\Controllers\Authentication;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class Logout extends Controller
{
    use \App\Traits\ApiResponse;

    protected $logoutService;

    // public function __construct(\App\Services\Auth\LogoutService $logoutService)
    // {
    //     $this->logoutService = $logoutService;
    // }

    public function logout(\App\Http\Requests\Auth\LogoutRequest $request)
    {
        try {
            // $result = $this->loginService->loginUser($request->validated());

            // return $this->successResponse(
            //     $result['data'],
            //     $result['message'],
            //     200
            // );
            $request->validated();
        } catch (\Exception $e) {
            $code = $e->getCode();
            if ($code < 100 || $code > 599) {
                $code = 500;
            }
            return $this->errorResponse($e->getMessage(), $code);
        }
    }
}