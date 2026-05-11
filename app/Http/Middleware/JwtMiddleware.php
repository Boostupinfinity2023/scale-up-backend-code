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
            if ($userId) {
                $user = User::find($userId);
                Auth::login($user);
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
