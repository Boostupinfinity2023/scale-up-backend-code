<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Exception;

class RegistrationService
{
    protected $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Handle user registration.
     *
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function registerUser(array $data)
    {
        DB::beginTransaction();
        try {
            // Check for duplicate contact or email
            $existingUser = User::where('contact_number', $data['contactNumber'])->first();

            if ($existingUser) {
                if ($existingUser->contact_number === $data['contactNumber']) {
                    if ($existingUser->number_verification === 'Y') {
                        throw new Exception('Contact number already in use.', 409);
                    }
                }
                $otpResponse = $this->otpService->store($existingUser->id, 'register', request()->ip());
                DB::commit();
                unset($otpResponse['data']['otp']);
                return [
                    'status' => 'otp_sent',
                    'message' => 'User exists but not verified. OTP sent.',
                    'data' => $otpResponse['data']
                ];
            }

            try {
                $user = User::create([
                    'user_name' => $data['userName'],
                    'email' => $data['emailAddress'],
                    'contact_number' => $data['contactNumber'],
                    'password' => Hash::make($data['password']),
                    'device_name' => $data['deviceName'] ?? null,
                    'device_id' => $data['deviceId'] ?? null,
                    'last_modification_ip' => request()->ip(),
                ]);
            } catch (\Illuminate\Database\QueryException $e) {
                if ($e->errorInfo[1] == 1062) {
                    throw new Exception('Duplicate entry: Email or Contact number already exists.', 409);
                }
                throw new Exception('Database Error: ' . $e->getMessage(), 500);
            }

            if (!$user) {
                throw new Exception('User registration failed.', 500);
            }

            $otpResponse = $this->otpService->store($user->id, 'register', request()->ip());

            $mail = new \App\Services\EmailService();
            $mail->sendEmail(
                $data['emailAddress'],
                "OTP Verification",
                "view:emails.otp",
                true,
                [],
                [],
                [
                    "name" => $data['userName'],
                    "otp" => $otpResponse['data']['otp'],
                ]
            );

            DB::commit();
            return [
                'status' => 'registered',
                'message' => 'User registered successfully. Please verify OTP.',
                'data' => [
                    'userId' => $user->id,
                    'token' => $otpResponse['data']['token']
                ]
            ];

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
