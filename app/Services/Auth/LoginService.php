<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\DB;
use Firebase\JWT\JWT;
use Exception;

class LoginService
{
    protected $emailAddress;
    protected $password;
    protected $role_id;
    private $userData;
    private $selectValues = [
        "user_name",
        "contact_number",
        "email",
        "id",
        "device_name",
        "device_id",
        "registered_device_id",
        "password",
        'role_id',
        "last_modification_ip",
        "status",
        "attempted_wrong_passwords"
    ];

    /**
     * Handle user login.
     *
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function loginUser(array $data)
    {

        $this->emailAddress = $data['emailAddress'];
        $this->password = $data['password'];

        // Check if email exists
        if (!$this->emailExists()) {
            throw new Exception('Email address not found.', 404);
        }

        // Get user data
        $userData = DB::table("users")
            ->select([
                'users.user_name',
                'users.contact_number',
                'users.email',
                'users.id',
                'users.device_name',
                'users.device_id',
                'users.password',
                'users.role_id',
                'users.last_modification_ip',
                'users.status',
                'users.attempted_wrong_passwords',
                'usr_roles.role_code'
            ])
            ->join('usr_roles', 'usr_roles.id', '=', 'users.role_id')
            ->where('users.email', $this->emailAddress);

        if ($this->role_id !== null) {
            $userData = $userData->where('users.role_id', $this->role_id);
        }

        $userData = $userData->first();

        if (!in_array($userData->role_id, [2, 3, 4, 5,8])) //9
        {
            throw new Exception('Access restricted: Only authorized Super Admin can access this application.', 403);
        }
        // Check wrong password attempts
        $this->checkPasswordAttempts($userData->attempted_wrong_passwords ?? 0);
        if (!$this->verifyPassword($userData->password, $userData->id, $userData->user_name)) {
            throw new Exception('Password does not match.' . $this->emailAddress, 403);
        }


        // Check account status
        $this->checkAccountStatus($userData->status);

        // Store user data for later use
        $this->userData = $userData;

        // Generate JWT token and return response
        return $this->generateToken($userData->id, 1296000);
    }

    public function loginByRole(array $data)
    {

        $this->emailAddress = $data['emailAddress'];
        $this->password = $data['password'];

        // Check if email exists
        if (!$this->emailExists()) {
            throw new Exception('Email address not found.', 404);
        }

        // Get user data
        $userData = DB::table("users")
            ->select($this->selectValues)
            ->where('email', $this->emailAddress);

        if ($this->role_id !== null) {

            $userData = $userData->where('role_id', $this->role_id);
        }

        $userData = $userData->first();

        if ($userData->role_id !== 1 && $userData->role_id !== 2 && $userData->role_id !== 3 && $userData->role_id !== 6) {
            throw new Exception(
                'Access restricted: Only authorized Sales Agents can access this application.',
                403
            );
        }
        // Check wrong password attempts
        // $this->checkPasswordAttempts($userData->attempted_wrong_passwords ?? 0);
        if (!$this->verifyPassword($userData->password, $userData->id, $userData->user_name)) {
            throw new Exception('Password does not match.', 403);
        }


        // Check account status
        $this->checkAccountStatus($userData->status);

        $this->bindRegisteredDevice($userData);

        // Store user data for later use
        $this->userData = $userData;

        // Generate JWT token and return response
        return $this->generateToken($userData->id, 1296000);
    }

    /**
     * Lock a mobile account to the phone that signs in.
     * An empty registered_device_id means the next login may bind a new phone.
     */
    protected function bindRegisteredDevice(object $userData): void
    {
        $deviceId = trim((string) request()->header('X-Device-Id', ''));
        if ($deviceId === '') {
            throw new Exception('Device id is required.', 422);
        }

        $registered = trim((string) ($userData->registered_device_id ?? ''));
        if ($registered !== '' && !hash_equals($registered, $deviceId)) {
            throw new Exception(
                'This account is locked to another device. Contact admin to reset the device.',
                403
            );
        }

        if ($registered === '') {
            DB::table('users')
                ->where('id', $userData->id)
                ->update(['registered_device_id' => $deviceId]);
        }
    }

    /**
     * Check if email exists in database.
     *
     * @return bool
     */
    protected function emailExists()
    {
        return DB::table("users")
            ->where('email', $this->emailAddress)
            ->exists();
    }

    /**
     * Check password attempt count.
     *
     * @param int $count
     * @return void
     * @throws Exception
     */
    protected function checkPasswordAttempts($count)
    {
        if ($count <= 0) {
            throw new Exception('Account locked due to multiple wrong password attempts.', 423);
        }
    }

    /**
     * Verify password and handle wrong attempts.
     *
     * @param string $hashedPassword
     * @param int $userId
     * @return bool
     * @throws Exception
     */
    protected function verifyPassword($hashedPassword, $userId, $user_name = null)
    {
        if (password_verify($this->password, $hashedPassword)) {
            return true;
        }
        $loggedAt = now()->format('Y-m-d H:i:s');
        $ip = request()->ip();
        $explainText = "Failed login attempt for user {$user_name} on {$loggedAt} from IP {$ip} (Wrong password)";
        (new \App\Services\History())->store([
            'explain_text' => $explainText,
            'reference_to' => "users|{$userId}",
        ]);
        // Decrement wrong password attempts
        DB::table('users')
            ->where('id', $userId)
            ->decrement('attempted_wrong_passwords');
        return false;
    }

    /**
     * Check account status.
     *
     * @param string|null $status
     * @return bool
     * @throws Exception
     */
    protected function checkAccountStatus($status)
    {
        if (empty($status)) {
            throw new Exception('Account status is undefined.', 403);
        }

        switch ($status) {
            case 'active':
                return true;

            case 'inactive':
                throw new Exception('Account is inactive. Please contact support.', 403);

            case 'suspended':
                throw new Exception('Account is suspended. Please contact support.', 403);

            case 'waiting_for_verification':
                throw new Exception('Account is waiting for verification in backend administration. Please contact administration for verification.', 403);

            default:
                throw new Exception('Invalid account status.', 403);
        }
    }

    /**
     * Store session in database.
     *
     * @param int $userId
     * @param string $hashKey
     * @param int $expiresIn
     * @return bool
     * @throws Exception
     */
    private function storeSession($userId, $hashKey, $expiresIn)
    {
        try {
            if (empty($expiresIn) || !is_numeric($expiresIn)) {
                throw new Exception("Invalid expiry timestamp.", 500);
            }

            $sessionRecord = [
                'user_id' => $userId,
                'token' => $hashKey,
                'expire_time' => date('Y-m-d H:i:s', $expiresIn),
                'ip' => request()->ip(),
                'browser' => request()->header('User-Agent')
            ];

            DB::table('session_storage_bucket')->insert($sessionRecord);
            return true;
        } catch (\Throwable $e) {
            throw new Exception('Failed to store session: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Send login notification email.
     *
     * @return void
     * @throws Exception
     */
    protected function sendLoginNotification()
    {
        try {
            $mail = new \App\Services\EmailService();
            $ip = request()->ip();
            $resetLink = url('/forgot-password');

            $mail->sendEmail(
                $this->userData->email,
                "Login Alert - Your Account Accessed",
                "view:emails.login-notification",
                true,
                [],
                [],
                [
                    "name" => $this->userData->user_name,
                    "ip" => $ip,
                    "time" => now()->format("d M Y, h:i A"),
                    "resetLink" => $resetLink
                ]
            );
        } catch (\Exception $e) {
            // Log error but don't throw - login should succeed even if email fails
            \Log::error('Login notification email failed: ' . $e->getMessage());
        }
    }

    /**
     * Generate JWT token.
     *
     * @param int $userId
     * @param int $expiresIn
     * @param array $claims
     * @return array
     * @throws Exception
     */

    private function generateToken($userId, $expiresIn = 3600, $claims = [])
    {
        $privateKeyPath = storage_path('app/keys/private.pem');
        if (!file_exists($privateKeyPath)) {
            throw new Exception("Private key file not found.", 500);
        }

        $privateKey = file_get_contents($privateKeyPath);
        if (!$privateKey) {
            throw new Exception("Unable to read private key.", 500);
        }

        $now = time();
        $expiresAt = $now + $expiresIn;
        $secretKey = (string) \Illuminate\Support\Str::uuid();

        $payload = array_merge([
            'iss' => config('app.url'),
            'sub' => (string) $userId,
            'access_level' => 'medium',
            'secret_key' => $secretKey, // Fixed typo
            'iat' => $now,
            'nbf' => $now,
            'exp' => $expiresAt,
            'jti' => bin2hex(random_bytes(16))
        ], $claims);

        $token = JWT::encode($payload, $privateKey, 'RS256');

        // Store session with new expiration
        if (!$this->storeSession($userId, $secretKey, $expiresAt)) {
            throw new Exception('Token store failed. Please try again later.', 500);
        }

        // $this->sendLoginNotification();

        // logs store
        $loggedAt = now()->format('Y-m-d H:i:s');
        $explainText = "User {$this->userData->user_name} logged in on {$loggedAt}";

        (new \App\Services\History())->store([
            'explain_text' => $explainText,
            'reference_to' => "users|{$this->userData->id}",
        ]);

        if ($this->userData->attempted_wrong_passwords < 5) {
            DB::table('users')
                ->where('id', $this->userData->id)
                ->update([
                    'attempted_wrong_passwords' => 5
                ]);
        }


        return [
            'status' => 'success',
            'message' => 'User logged in successfully.',
            'data' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => $expiresIn,
                'issued_at' => $now,
                'expires_at' => $expiresAt, // Add this for clarity
                'user' => [
                    'user_id' => $this->userData->id,
                    'user_name' => $this->userData->user_name,
                    'email' => $this->userData->email,
                    'contact_number' => $this->userData->contact_number,
                    'role_code' => $this->userData->role_code ?? null,
                ]
            ]
        ];
    }
}
