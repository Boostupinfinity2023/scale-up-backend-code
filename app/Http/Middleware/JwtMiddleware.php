<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\JWT\JwtService;
use Exception;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $auth = $request->header('Authorization');
        if (!$auth || !str_starts_with($auth, 'Bearer ')) {
            return response()->json([
                'status'  => false,
                'message' => 'Authorization header missing or invalid.',
                'error'   => [
                    'Authorization' => ['Authorization header missing or invalid']
                ]
            ], 401);
        }
        $token = str_replace('Bearer ', '', $auth);
        try {
            $jwt = app(JwtService::class)->validateToken($token);
            $userId = $jwt->auth_id ?? $jwt->sub ?? null;
            $user = null;
            if ($userId) {
                $user = User::find($userId);
                Auth::login($user);
            }

            if ($user && str_starts_with($request->path(), 'api/v2/')) {
                $deviceId = trim((string) $request->header('X-Device-Id', ''));
                $registered = trim((string) ($user->registered_device_id ?? ''));
                $matches = $deviceId !== ''
                    && $registered !== ''
                    && hash_equals($registered, $deviceId);

                if (!$matches) {
                    $message = $registered === ''
                        ? 'Your device was reset. Please log in again.'
                        : 'This account is locked to another device. Contact admin to reset the device.';

                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'data' => [],
                        'code' => 401,
                        'errors' => [],
                    ], 401);
                }
            }

            $request->attributes->set('jwt_user', $jwt);
        } catch (Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or expired token.',
                'error'   => [
                    'token' => [$e->getMessage()]
                ]
            ], 401);
        }

        return $next($request);
    }
}
