<?php

namespace App\Services\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
// use Illuminate\Support\Facades\Cache;
use App\Services\Global_Service\table;

class ValidationServer
{
    /**
     * Get IP geolocation details with caching and error handling
     */
    protected function getIpDetails(string $ip): array
    {
        // Validate IP address
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return ['error' => 'Invalid IP address'];
        }

        // Cache for 1 hour to avoid excessive API calls
        $homepage = file_get_contents("http://ip-api.com/json/{$ip}");
        $data = json_decode($homepage , true);
        return $data;
    }

    /**
     * Extract Bearer token from request
     */
    protected function extractBearerToken(Request $request)
    {
         $authHeader = $request->header('Authorization');
        
        if ($authHeader && preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
            return $matches[1];
        }
        
        return null;
    }

    /**
     * Check if session has expired based on expire_time
     */
    protected function isSessionExpired($expireTime): bool
    {
        if (empty($expireTime)) {
            return false; // No expiry set
        }

        try {
            $expiryDateTime = new \DateTime($expireTime);
            $currentDateTime = new \DateTime();
            
            return $currentDateTime > $expiryDateTime;
        } catch (\Exception $e) {
            \Log::error('Invalid expire_time format: ' . $e->getMessage());
            return true; // Treat invalid format as expired for security
        }
    }

    /**
     * Calculate time remaining until session expires
     */
    protected function getTimeRemaining($expireTime): ?string
    {
        if (empty($expireTime)) {
            return null;
        }

        try {
            $expiryDateTime = new \DateTime($expireTime);
            $currentDateTime = new \DateTime();
            
            if ($currentDateTime > $expiryDateTime) {
                return 'expired';
            }
            
            $interval = $currentDateTime->diff($expiryDateTime);
            
            if ($interval->days > 0) {
                return $interval->days . ' days';
            } elseif ($interval->h > 0) {
                return $interval->h . ' hours';
            } elseif ($interval->i > 0) {
                return $interval->i . ' minutes';
            } else {
                return $interval->s . ' seconds';
            }
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Mark session as expired in database
     */
    protected function markSessionExpired($col='id' ,$sessionId): void
    {
        if (!$sessionId) {
            return;
        }

        try {
            \DB::table('session_storage_bucket')
            ->where($col, $sessionId)
            ->update([
                'is_expired' => 'Y',
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to mark session as expired: ' . $e->getMessage());
        }
    }

     /**
     * User data get
     */
    
    protected function UserDeatils($user_id)
    {
        try{
            
            $tableService = new table();
            $userData = $tableService->getTableData([
                'table' => 'users',
                'select' => ['users.user_name as full_name','users.email','users.contact_number as phone', 'usr_roles.role_name as user_role'],
                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'usr_roles',
                        'on' => ['users.role_id', '=', 'usr_roles.id']
                    ]
                ],
                'permissions' => [
                    'users.id' => $user_id, // Add user identification
                ]
            ]);
            
            if (empty($userData['data']) || count($userData['data']) === 0) {
                return null; // or return custom response
            }
        
            $user = $userData['data'][0];
    
            return [
                "full_name"  => $user->full_name ?? "",
                "email"      => $user->email ?? "",
                "profile_url"=> $user->profile_url ?? "", // if exists
                "phone"      => $user->phone ?? "",
                "user_role"  => $user->user_role ?? "",
            ];
            
            
        }catch (\Exception $e){
           \Log::error('Failed to get user data: ' . $e->getMessage());
        }
        
    }

    /**
     * Validate user session and authentication
     */
    public function validation()
    {
        try {
            $request= Request();
            // Extract JWT token
            $jwtToken = $this->extractBearerToken($request);
            
            if (!$jwtToken) {
                throw new \Exception("Authentication required: Bearer token not provided");
            }

            // Get authenticated user (assuming middleware already validated JWT)
            $user = $request->attributes->get('jwt_user');
            
            if (!$user || !isset($user->secret_key)) {
                throw new \Exception("Invalid authentication context");
            }

            // Fetch session data
            $tableService = new table();
            $sessionResult = $tableService->getTableData([
                'table' => 'session_storage_bucket',
                'permissions' => [
                    'token'=>$user->secret_key,
                    'user_id' => $user->id ?? null, // Add user identification
                    'is_expired' => 'N',
                ]
            ]);

            // Validate session exists and is active
            if (empty($sessionResult['data'])) {
                throw new \Exception("Session not found. Please log in again.");
            }

            $sessionData = $sessionResult['data'][0];

            // Check is_expired flag
            if (isset($sessionData->is_expired) && $sessionData->is_expired === 'Y') {
                throw new \Exception("Your session has expired. Please log in again.");
            }

            // Check expire_time timestamp
            if (isset($sessionData->expire_time) && $this->isSessionExpired($sessionData->expire_time)) {
                // Mark session as expired in database
                $this->markSessionExpired('id',$sessionData->id ?? null);
                
                throw new \Exception("Your session has expired on " . date('Y-m-d H:i:s', strtotime($sessionData->expire_time)) . ". Please log in again.");
            }

            // Get IP information
            $ipDetails = $this->getIpDetails($sessionData->ip ?? '');
            
            $information = array_merge($ipDetails, [
                'browser' => $sessionData->browser ?? 'Unknown',
                'session_ip' => $sessionData->ip ?? 'Unknown',
            ]);

            // Security check: Compare current IP with session IP (optional)
            $currentIp = $request->ip();
            if ($currentIp !== ($sessionData->ip ?? '')) {
                \Log::warning("IP mismatch detected", [
                    'user_id' => $user->id ?? 'unknown',
                    'session_ip' => $sessionData->ip ?? '',
                    'current_ip' => $currentIp,
                ]);
                // Optionally throw exception for strict IP validation
            }

            return [
                'status' => 'success',
                'message' => 'Authentication validated successfully.',
                'data' => [
                    'user_details' => $this->UserDeatils($sessionData->user_id),
                    'ip_address' => $information,
                    'session_info' => [
                        'created_at' => $sessionData->created_at ?? null,
                        'last_activity' => $sessionData->updated_at ?? null,
                        'expire_time' => $sessionData->expire_time ?? null,
                        'time_remaining' => $this->getTimeRemaining($sessionData->expire_time ?? null),
                    ]
                ],
            ];

        } catch (\Exception $e) {
            \Log::error('Validation Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            throw $e;
        }
    }
    
    
     /**
     * Logout user session and authentication
     */
    
    public function logout(){
        try {
            $request= Request();
            
            $jwtToken = $this->extractBearerToken($request);
            
            if (!$jwtToken) {
                throw new \Exception("Authentication required: Bearer token not provided");
            }
            
            $user = $request->attributes->get('jwt_user');
            
            if (!$user || !isset($user->secret_key)) {
                throw new \Exception("Invalid authentication context");
            }
            
           $data= $this->markSessionExpired('token',$user->secret_key);
            
            return [
                'status' => 'success',
                'message' => 'Account logout successfully.',
                'data' => [],
            ];
        }
        catch (\Exception $e) {
            \Log::error('Validation Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            throw $e;
        }
    }
}