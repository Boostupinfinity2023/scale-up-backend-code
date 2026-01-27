<?php
namespace App\Services\Media;
use App\Models\Media\Media;
use Illuminate\Support\Facades\Storage;
class MediaService
{
    public function uploadFullFile($file)
    {
        if (!$file->isValid()) {
            return [
                "status" => "error",
                "message" => "Invalid or expired tmp file"
            ];
        }
        $uploadDir = storage_path('app/tmp/');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $originalName = $file->getClientOriginalName();
        $finalPath = $uploadDir . $originalName;
        if (file_exists($finalPath)) {
            $fileName = $originalName;
            while (file_exists($uploadDir . $fileName)) {
                $fileName = time() . '_' . $originalName;
            }
            $file->move($uploadDir, $fileName);
            return [
                "status" => "uploaded",
                "file_name" => $fileName,
                "mime" => mime_content_type($uploadDir . $fileName),
                "size" => filesize($uploadDir . $fileName)
            ];
        }
        $file->move($uploadDir, $originalName);
        return [
            "status" => "uploaded",
            "file_name" => $originalName,
            "mime" => mime_content_type($uploadDir . $originalName),
            "size" => filesize($uploadDir . $originalName)
        ];
    }
    
    public function tmp_to_moveBucket($file_name = null)
    {
        if (!$file_name) return ['status' => false, 'error' => 'Filename is required'];
        $tmpPath = storage_path("app/tmp/" . $file_name);
    
        if (!file_exists($tmpPath)) {
            throw new \Exception("File not found in tmp folder");
        }
        $privateFolder = storage_path("app/private/");
        if (!is_dir($privateFolder)) mkdir($privateFolder, 0777, true);
        $baseName  = pathinfo($file_name, PATHINFO_FILENAME);
        $extension = pathinfo($file_name, PATHINFO_EXTENSION);
    
        $newFileName = time() . "_" . $file_name;
        $finalPath   = $privateFolder . $newFileName;
        $counter = 1;
        while (file_exists($finalPath)) {
            $newFileName = $baseName . "_" . $counter . "." . $extension;
            $finalPath   = $privateFolder . $newFileName;
            $counter++;
        }
        copy($tmpPath, $finalPath);
        $mimeType      = mime_content_type($finalPath);
        $fileSizeBytes = filesize($finalPath);
        $fileSizeKB    = round($fileSizeBytes / 1024, 2);
        return [
            "status"        => true,
            "file_name"     => $newFileName,
            "original_name" => $file_name,
            "mime_type"     => $mimeType,
            "size_kb"       => $fileSizeKB,
            "size"          => $fileSizeBytes,
            "tmp_path"      => $tmpPath,
            "final_path"    => $finalPath,
            "ready_for_cleanup" => true
        ];
    }

    function store($document_name, $meta)
    {
        try {
            $store_param = [
                'file_name'     => $document_name,
                'size'          => $meta['size'] ?? null,
                'hash_id'       => $meta['hash'] ?? null,
                'type'          => $meta['type'] ?? null,
                'ref_table'      => $meta['ref_table'] ?? null,
                'ref_id'        => $meta['ref_id'] ?? null,
                'ip_address'    => request()->ip(),
                'access_type'   => $meta['access_type'] ?? 'public',
                'storage_type'  => $meta['storage_type'] ?? 'local',
                'usr_id'        => auth()->id() ?? 1,
                'meta_data'     => json_encode($meta)
            ];
            $saved = Media::create($store_param);
            return [
                "status"       => true,
                "media_id"     => $saved->id,
                "file_name"    => $saved->file_name,
                "size"         => $saved->size,
                "type"         => $saved->type,
                "hash_id"      => $saved->hash_id,
                "storage"      => $saved->storage_type,
                "access"       => $saved->access_type,
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getPrivateFileByHashId($hash_id)
    {
        $file = \DB::table('file_buckets')->where('hash_id', $hash_id)->first();

        if (!$file) {
            return null;
        }

        return [
            'file_name' => $file->file_name,
            'path' => storage_path('app/private/' . $file->file_name),
        ];
    }
}
