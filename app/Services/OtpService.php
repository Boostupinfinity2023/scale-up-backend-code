<?php
namespace App\Services;

use Illuminate\Validation\ValidationException;
class OtpService
{
    private function generateOtp($length = 6)
    {
        return rand(pow(10, $length - 1), pow(10, $length) - 1);
    }   

    /**
     * Store OTP in the database.
     *
     * @param int $userId
     * @param string $otpFor
     * @param string $ip
     * @return array
     * @throws \Exception
     */
    public function store($userId, $otpFor, $ip)
    {
        try {
            $otp = $this->generateOtp();
            $token = \Illuminate\Support\Str::random(32);
            $expireTime = \Carbon\Carbon::now()->addMinutes(10);

            $otpBucket = \App\Models\OTP\OtpBucket::create([
                'user_id' => $userId,
                'otp' => $otp,
                'token' => $token,
                'expiretime' => $expireTime,
                'create_at' => \Carbon\Carbon::now(),
                'is_used' => 0,
                'ip' => $ip,
                'otp_for' => $otpFor,
            ]);

            return [
                'status' => true,
                'message' => 'OTP generated successfully.',
                'data' => [
                    'user_id' => $userId,
                    'otp' => $otp,
                    'token' => $token,
                ]
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
}