<?php

namespace App\Repositories\Users;
use Illuminate\Support\Facades\DB;
use App\Models\Users\User;
use App\Services\Media\MediaService;
use App\Models\Users\UserDocumentBucket;
class UserRepository
{
    public function getAll()
    {
         try {
            $company = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'users',
                'select' => ["users.id","users.user_name","users.contact_number","users.email","users.device_name","users.device_id","users.role_id","users.country","users.state","users.pin","users.address",
                            "usr_roles.role_name"],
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
            $data['last_modification_ip'] = request()->ip();
            $user = new User();
            $users = $user::create($data);
            if (isset($data['additional_info'])) {
              $users->additionalInformation()->create($data['additional_info']);
            }
            if (isset($data['company_ids']) && is_array($data['company_ids'])) {
                foreach ($data['company_ids'] as $companyId) {
                    $users->assignedCompanies()->create([  
                        'cmp_id' => $companyId,
                        'usr_id' => $users->id,
                    ]);
                }
            }
            
            $uploaded_tmp_files = [];
            if(isset($data['user_documents'])) {
            
                foreach ($data['user_documents'] as $docType => $fileName) {
                    $media = (new MediaService)->tmp_to_moveBucket($fileName);
            
                    if($media['status']) {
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
            foreach($uploaded_tmp_files as $file) {
                if(file_exists($file)) unlink($file);
            }
            DB::commit();
            return ['status' => true , 'message' => 'user account create sucessfully'];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function find($id)
    {
        return User::findOrFail($id);
    }

    public function update($id, $data)
    {
        $user = User::findOrFail($id);
        if(isset($data['password']) && $data['password']){
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['password']);
        }
        $data['last_modification_ip'] = request()->ip();
        return $user->update($data);
    }


    public function delete($id)
    {
        return User::findOrFail($id)->delete();
    }
}
