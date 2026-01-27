<?php

namespace App\Http\Controllers\v2\Authentication;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\OtpService;
use App\Services\EmailService;
use App\Traits\ApiResponse;

class ForgotPasswordController extends Controller
{
    use ApiResponse;

    protected $otpService;
    protected $emailService;

    public function __construct(OtpService $otpService, EmailService $emailService)
    {
        $this->otpService = $otpService;
        $this->emailService = $emailService;
    }

    // Resend OTP for password reset
    public function resendOTP(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $user = \App\Models\User::where('email', $request->email)->first();

        // Generate and store OTP for forgot password (use shorter otp_for to match DB schema)
        $otpResult = $this->otpService->store($user->id, 'forgot', $request->ip());
        if (!(isset($otpResult['status']) ? $otpResult['status'] : true)) {
            return $this->errorResponse($otpResult['message'] ?? 'Failed to generate OTP', 500);
        }

        $otpCode = $otpResult['data']['otp'] ?? null;
        if (!$otpCode) {
            return $this->errorResponse('OTP not generated', 500);
        }

        $mailSent = $this->emailService->sendEmail(
            $user->email,
            'Password Reset OTP',
            "Your OTP for password reset is: {$otpCode}",
            false
        );

        if (!$mailSent) {
            return $this->errorResponse('Failed to send OTP email.', 500);
        }

        return $this->successResponse([], 'OTP resent successfully.', 200);
    }

    // Send OTP for password reset
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $user = \App\Models\User::where('email', $request->email)->first();

        // Generate and store OTP for forgot password (use shorter otp_for to match DB schema)
        $otpResult = $this->otpService->store($user->id, 'forgot', $request->ip());
        if (!(isset($otpResult['status']) ? $otpResult['status'] : true)) {
            return $this->errorResponse($otpResult['message'] ?? 'Failed to generate OTP', 500);
        }

        $otpCode = $otpResult['data']['otp'] ?? null;
        if (!$otpCode) {
            return $this->errorResponse('OTP not generated', 500);
        }

        $mailSent = $this->emailService->sendEmail(
            $user->email,
            'Password Reset OTP',
            "Your OTP for password reset is: {$otpCode}",
            false
        );

        if (!$mailSent) {
            return $this->errorResponse('Failed to send OTP email.', 500);
        }

        return $this->successResponse([], 'OTP sent successfully.', 200);
    }

    // Step 1: Verify OTP for password reset
    public function verifyResetOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $user = \App\Models\User::where('email', $request->email)->first();

        $otpBucket = \App\Models\OTP\OtpBucket::where([
            ['user_id', '=', $user->id],
            ['otp', '=', $request->otp],
            ['otp_for', '=', 'forgot'],
            ['is_used', '=', 0],
        ])->first();

        if (!$otpBucket) {
            return $this->errorResponse('Invalid OTP.', 400);
        }

        if (method_exists($otpBucket, 'getAttribute')) {
            $expire = $otpBucket->expiretime;
        } else {
            $expire = $otpBucket->expiretime ?? null;
        }

        if (!$expire || (is_string($expire) ? now()->greaterThan($expire) : now()->greaterThan($expire))) {
            return $this->errorResponse('Expired OTP.', 400);
        }

        // Mark OTP as used
        $otpBucket->update(['is_used' => 1]);

        // Optionally, you can return a token or flag to allow password reset
        return $this->successResponse([], 'OTP verified. You may now reset your password.', 200);
    }

    // Step 2: Set new password after OTP verification
    public function setNewPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'password' => 'required|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $user = \App\Models\User::where('email', $request->email)->first();

        // Update user password
        $user->update(['password' => bcrypt($request->password)]);

        return $this->successResponse([], 'Password reset successfully.', 200);
    }
}
