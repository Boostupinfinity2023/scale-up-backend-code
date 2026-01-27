<?php
namespace App\Http\Controllers\v2\Authentication;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;


class Registration extends Controller
{
    use \App\Traits\ApiResponse;

    protected $registrationService;

    public function __construct(\App\Services\Auth\RegistrationService $registrationService)
    {
        $this->registrationService = $registrationService;
    }

    public function registerUser(\App\Http\Requests\Auth\RegisterRequest $request)
    {
        try {
            $result = $this->registrationService->registerUser($request->validated());

            return $this->successResponse(
                $result['data'],
                $result['message'],
                201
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
