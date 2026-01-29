<?php

namespace App\Services\Users;

use App\Models\Users\UserDocumentBucket;
use App\Models\Media\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DocumentService
{
    /**
     * Reupload a document for a user
     *
     * @param int $userId
     * @param string $documentType
     * @param UploadedFile $file
     * @param string $ipAddress
     * @return array
     */
    public function reuploadDocument(int $userId, string $documentType, UploadedFile $file, string $ipAddress): array
    {
        $reupload = DB::transaction(function () use ($userId, $documentType, $file, $ipAddress) {
            
            // Get or create user document bucket
            $documentBucket = UserDocumentBucket::firstOrCreate(
                ['usr_id' => $userId],
                [
                    'adharcard' => null,
                    'pancard' => null,
                    'bank_passbook' => null,
                    'driving_license' => null,
                ]
            );

            // Get old file bucket ID if exists
            $oldFileBucketId = $documentBucket->{$documentType};

            // Define private folder path
            $privateFolder = storage_path("app/private/");
            
            // Create directory if it doesn't exist
            if (!File::exists($privateFolder)) {
                File::makeDirectory($privateFolder, 0755, true);
            }

            // Generate file details
            $timestamp = time();
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $fileName = $timestamp . '_' . $originalName . '.' . $extension;
            $hashId = base64_encode($fileName);
            $fullPath = $privateFolder . $fileName;

            // Move file to private storage
            $file->move($privateFolder, $fileName);

            // Get file size in KB
            $fileSizeKB = round(filesize($fullPath) / 1024, 2);

            $metaData = [
                'hash' => $hashId,
                'size' => $fileSizeKB,
                'type' => $file->getClientMimeType(),
                'access_type' => 'private',
                'storage_type' => 'private',
            ];

            // Check if document already exists (update scenario)
            if ($oldFileBucketId) {
                $fileBucket = Media::find($oldFileBucketId);
                
                if ($fileBucket) {
                    // Delete old physical file
                    $oldFullPath = $privateFolder . $fileBucket->file_name;
                    if (File::exists($oldFullPath)) {
                        File::delete($oldFullPath);
                    }

                    // Update existing media record
                    $fileBucket->update([
                        'file_name' => $fileName,
                        'size' => filesize($fullPath),
                        'hash_id' => $hashId,
                        'type' => $file->getClientMimeType(),
                        'ip_address' => $ipAddress,
                        'meta_data' => json_encode($metaData),
                    ]);

                    $action = 'updated';
                } else {
                    // Old record not found, create new
                    $fileBucket = $this->createNewMedia($userId, $documentBucket->id, $fileName, $fullPath, $hashId, $file, $ipAddress, $metaData);
                    
                    // Update document bucket with new file ID
                    $documentBucket->update([
                        $documentType => $fileBucket->id,
                    ]);

                    $action = 'created';
                }
            } else {
                // No existing document, create new
                $fileBucket = $this->createNewMedia($userId, $documentBucket->id, $fileName, $fullPath, $hashId, $file, $ipAddress, $metaData);
                
                // Update document bucket with new file ID
                $documentBucket->update([
                    $documentType => $fileBucket->id,
                ]);

                $action = 'created';
            }

            return [
                'document_bucket_id' => $documentBucket->id,
                'file_bucket_id' => $fileBucket->id,
                'document_type' => $documentType,
                'file_name' => $fileName,
                'hash_id' => $hashId,
                'action' => $action,
            ];
        });
        
        return [
            'status' => true,
            'message' => 'Document ' . $reupload['action'] . ' successfully',
            'data' => $reupload,
        ];
    }

    /**
     * Create new media record
     *
     * @param int $userId
     * @param int $refId
     * @param string $fileName
     * @param string $fullPath
     * @param string $hashId
     * @param UploadedFile $file
     * @param string $ipAddress
     * @param array $metaData
     * @return Media
     */
    protected function createNewMedia(int $userId, int $refId, string $fileName, string $fullPath, string $hashId, UploadedFile $file, string $ipAddress, array $metaData): Media
    {
        return Media::create([
            'file_name' => $fileName,
            'size' => filesize($fullPath),
            'hash_id' => $hashId,
            'type' => $file->getClientMimeType(),
            'ref_table' => 'usr_document_bucket',
            'ref_id' => $refId,
            'ip_address' => $ipAddress,
            'access_type' => 'private',
            'storage_type' => 'private',
            'usr_id' => $userId,
            'meta_data' => json_encode($metaData),
        ]);
    }

    /**
     * Delete old file (kept for backward compatibility if needed)
     *
     * @param int $fileBucketId
     * @return void
     */
    protected function deleteOldFile(int $fileBucketId): void
    {
        $oldFile = Media::find($fileBucketId);
        
        if ($oldFile) {
            // Delete physical file
            $privateFolder = storage_path("app/private/");
            $fullPath = $privateFolder . $oldFile->file_name;
            
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
            
            // Delete database record
            $oldFile->delete();
        }
    }
}