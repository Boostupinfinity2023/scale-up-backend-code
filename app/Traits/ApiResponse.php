<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Send a success response.
     *
     * @param mixed $data
     * @param string $message
     * @param int $code
     * @return JsonResponse
     */
    protected function successResponse($data = [], string $message = 'Success', int $code = 200, $extra = [], $kpi = [], $has_more = null): JsonResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data
        ];
        if (!empty($has_more)) {
            $response['has_more'] = $has_more;
        }
        if (!empty($extra)) {
            $response['meta'] = $extra;
        }
        if (!empty($kpi)) {
            $response['kpi'] = $kpi;
        }
        $response['code'] = $code;
        $response['errors'] = [];

        return response()->json($response, $code);
    }

    /**
     * Send an error response.
     *
     * @param string $message
     * @param int $code
     * @param mixed $errors
     * @return JsonResponse
     */
    protected function errorResponse(string $message = 'Error', int $code = 400, $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => [],
            'code' => $code,
            'errors' => $errors ?? [],
        ], $code);
    }

    /**
     * Send a validation error response.
     *
     * @param mixed $errors
     * @param string $message
     * @return JsonResponse
     */
    protected function validationErrorResponse($errors, string $message = 'Validation Error'): JsonResponse
    {
        return $this->errorResponse($message, 422, $errors);
    }
}
