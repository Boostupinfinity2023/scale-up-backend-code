<?php

namespace App\Repositories\Users;

use Illuminate\Support\Facades\DB;
use App\Models\Users\User;
use App\Models\Users\UserAdditionalInformation;
use App\Models\Users\UserAssignedCompany;
use App\Services\Media\MediaService;
use App\Models\Users\UserDocumentBucket;

class UserRepository
{
    public function getAll()
    {
        try {
            $company = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'users',
                'select' => [
                    "users.id",
                    "users.user_name",
                    "users.contact_number",
                    "users.email",
                    "users.device_name",
                    "users.device_id",
                    "users.registered_device_id",
                    "users.role_id",
                    "users.country",
                    "users.state",
                    "users.zone",
                    "users.pin",
                    "users.address",
                    "usr_roles.role_name"
                ],
                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'usr_roles',
                        'on' => ['users.role_id', '=', 'usr_roles.id']
                    ]
                ],
            ]);;
            return [
                'status' => 'success',
                'message' => 'record fetch successfully.',
                'data' => $company['data'] ?? [],
                'meta' => $company['meta'] ?? []
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function create($data)
    {
        DB::beginTransaction();
        try {
            if (isset($data['password'])) {
                $data['password'] = bcrypt($data['password']);
            }

            // Convert empty/blank values to null
            if (isset($data['additional_info'])) {
                $data['additional_info'] = array_map(function ($value) {
                    return blank($value) ? null : $value;
                }, $data['additional_info']);
            }

            if (isset($data['user_documents'])) {
                $data['user_documents'] = array_map(function ($value) {
                    return blank($value) ? null : $value;
                }, $data['user_documents']);
            }

            if (array_key_exists('joining_date', $data) && blank($data['joining_date'])) {
                $data['joining_date'] = null;
            }

            if (array_key_exists('zone', $data) && blank($data['zone'])) {
                $data['zone'] = null;
            }

            $data['last_modification_ip'] = request()->ip();
            $data['create_by'] = auth()->id();

            $user = new User();
            $users = $user::create($data);

            // store additional information
            if (isset($data['additional_info'])) {
                $users->additionalInformation()->create($data['additional_info']);
            }

            // store company ids
            if (isset($data['company_ids']) && is_array($data['company_ids'])) {
                foreach ($data['company_ids'] as $companyId) {
                    $users->assignedCompanies()->create([
                        'cmp_id' => $companyId,
                        'usr_id' => $users->id,
                    ]);
                }
            }

            $uploaded_tmp_files = [];
            if (isset($data['user_documents'])) {

                foreach ($data['user_documents'] as $docType => $fileName) {

                    if (blank($fileName)) {

                        UserDocumentBucket::updateOrCreate(
                            ['usr_id' => $users->id],
                            [$docType => null]
                        );

                        continue;
                    }

                    $media = (new MediaService)->tmp_to_moveBucket($fileName);

                    if ($media['status']) {
                        $uploaded_tmp_files[] = $media['tmp_path'];
                    }
                    $saved = (new MediaService)->store($media['file_name'], [
                        "size" => $media['size_kb'],
                        "type" => $media['mime_type'],
                        "hash" => base64_encode($media['file_name']),
                        "storage_type" => "private",
                        "access_type" => "private"
                    ]);
                    UserDocumentBucket::updateOrCreate(
                        ["usr_id" => $users->id],
                        [$docType => $saved['media_id']]
                    );
                }
            }

            // Delete temp files
            foreach ($uploaded_tmp_files as $file) {

                if (file_exists($file)) {
                    unlink($file);
                }
            }

            DB::commit();
            return ['status' => true, 'message' => 'user account create sucessfully'];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function find($id)
    {
        return User::findOrFail($id);
    }


    /**
     * Update user and related information
     *
     * @param int $userId
     * @param array $data
     * @return User
     */


    public function update(int $userId, array $data)
    {
        return DB::transaction(function () use ($userId, $data) {
            $user = User::findOrFail($userId);

            // Update main user table
            $userFields = [
                'user_name',
                'contact_number',
                'email',
                'role_id',
                'parent_user_id',
                'country',
                'state',
                'zone',
                'city',
                'pin',
                'address',
                'device_name',
                'device_id',
                'joining_date'
            ];

            $userData = array_intersect_key($data, array_flip($userFields));

            if (array_key_exists('joining_date', $userData) && blank($userData['joining_date'])) {
                $userData['joining_date'] = null;
            }

            if (array_key_exists('zone', $userData) && blank($userData['zone'])) {
                $userData['zone'] = null;
            }

            if (!empty($userData)) {
                $userData['last_modification_ip'] = request()->ip();
                $user->update($userData);
            }

            // Update additional information
            $this->updateAdditionalInformation($userId, $data);

            // Update assigned companies
            if (isset($data['company_ids'])) {
                $this->syncCompanies($userId, $data['company_ids']);
            }

            return $user->fresh(['additionalInformation', 'assignedCompanies']);
        });
    }


    protected function updateAdditionalInformation(int $userId, array $data): void
    {
        $additionalFields = [
            'adhar_card_number',
            'pan_card_number',
            'account_number',
            'driving_license_number'
        ];

        $additionalData = array_intersect_key($data, array_flip($additionalFields));

        if (!empty($additionalData)) {
            UserAdditionalInformation::updateOrCreate(
                ['usr_id' => $userId],
                $additionalData
            );
        }
    }

    protected function syncCompanies(int $userId, array $companyIds): void
    {
        // Get existing assigned companies with their IDs
        $existingCompanies = UserAssignedCompany::where('usr_id', $userId)
            ->get();

        $existingCompanyIds = $existingCompanies->pluck('cmp_id')->toArray();

        // Find companies to add (new ones not in existing)
        $companiesToAdd = array_diff($companyIds, $existingCompanyIds);

        // Find companies to remove (existing but not in new list)
        $companiesToRemove = array_diff($existingCompanyIds, $companyIds);

        if (!empty($companiesToAdd) && !empty($companiesToRemove)) {
            // Convert to arrays with numeric indexes
            $companiesToAdd = array_values($companiesToAdd);
            $companiesToRemove = array_values($companiesToRemove);

            // Get records to update (those that will be replaced)
            $recordsToUpdate = UserAssignedCompany::where('usr_id', $userId)
                ->whereIn('cmp_id', $companiesToRemove)
                ->get();

            // Replace existing companies with new ones
            $replaceCount = min(count($companiesToAdd), count($companiesToRemove));

            for ($i = 0; $i < $replaceCount; $i++) {
                $recordsToUpdate[$i]->update([
                    'cmp_id' => $companiesToAdd[$i],
                    'updated_at' => now()
                ]);
            }

            // If there are more companies to remove than to add
            if (count($companiesToRemove) > count($companiesToAdd)) {
                $remainingToRemove = array_slice($companiesToRemove, $replaceCount);
                UserAssignedCompany::where('usr_id', $userId)
                    ->whereIn('cmp_id', $remainingToRemove)
                    ->delete();
            }

            // If there are more companies to add than to remove
            if (count($companiesToAdd) > count($companiesToRemove)) {
                $remainingToAdd = array_slice($companiesToAdd, $replaceCount);
                $insertData = [];
                foreach ($remainingToAdd as $companyId) {
                    $insertData[] = [
                        'usr_id' => $userId,
                        'cmp_id' => $companyId,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                }
                UserAssignedCompany::insert($insertData);
            }
        } elseif (!empty($companiesToAdd)) {
            // Only new companies to add
            $insertData = [];
            foreach ($companiesToAdd as $companyId) {
                $insertData[] = [
                    'usr_id' => $userId,
                    'cmp_id' => $companyId,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            UserAssignedCompany::insert($insertData);
        } elseif (!empty($companiesToRemove)) {
            // Only companies to remove
            UserAssignedCompany::where('usr_id', $userId)
                ->whereIn('cmp_id', $companiesToRemove)
                ->delete();
        }
    }

    public function delete($id)
    {
        return User::findOrFail($id)->delete();
    }

    public function updateStatus(int $userId, string $status)
    {
        $user = User::findOrFail($userId);
        $user->status = $status;
        $user->last_modification_ip = request()->ip();
        $user->save();

        if ($status !== 'active') {
            DB::table('session_storage_bucket')
                ->where('user_id', $userId)
                ->update(['is_expired' => 'Y']);
        }

        return $user->fresh();
    }

    public function resetRegisteredDevice(int $userId)
    {
        $user = User::findOrFail($userId);
        $user->registered_device_id = null;
        $user->last_modification_ip = request()->ip();
        $user->save();

        return $user->fresh();
    }
}
