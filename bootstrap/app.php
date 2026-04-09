<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: [
            __DIR__ . '/../routes/api.php',
            __DIR__ . '/../routes/v1/manageUser.php',
            __DIR__ . '/../routes/v1/Requirement.php',
            __DIR__ . '/../routes/v1/Announcement.php',
            __DIR__ . '/../routes/v1/manageExpense.php',
            __DIR__ . '/../routes/login.php',
            __DIR__ . '/../routes/v1/Workplan.php',
            __DIR__ . '/../routes/v1/VisitApi.php',
            __DIR__ . '/../routes/v1/Dealer.php',
            __DIR__ . '/../routes/v1/HRM.php',
            __DIR__ . '/../routes/v1/Activity.php',
            __DIR__ . '/../routes/v2/api.php',
        ],
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {})
    ->withExceptions(function (Illuminate\Foundation\Configuration\Exceptions $exceptions) {

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            return response()->json([
                'success' => false,
                'message' => 'Route not found.',
                'code'    => 404,
                'errors'  => [],
            ], 404);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e, $request) {
            return response()->json([
                'success' => false,
                'message' => 'Method not allowed.',
                'code'    => 405,
                'errors'  => [],
            ], 405);
        });

        $exceptions->render(function (Throwable $e, $request) {

            $status = method_exists($e, 'getStatusCode')
                ? $e->getStatusCode()
                : 500;
            $errors = method_exists($e, 'errors')
                ? $e->errors()
                : [];
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'code'    => $status,
                'errors'  => $e ?? [],
            ], 404);
        });
    })->create();
