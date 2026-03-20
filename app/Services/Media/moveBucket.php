<?php

namespace App\Services\Media;

class moveBucket
{
    public function tmp_to_moveBucket($file_name = null, $path = "leads/")
    {
        if (!$file_name) {
            return [
                'status' => false,
                'error' => 'Filename is required'
            ];
        }

        $tmpPath = storage_path("app/tmp/" . $file_name);

        if (!file_exists($tmpPath)) {
            throw new \Exception("File not found in tmp folder");
        }

        $privateFolder = storage_path("app/public/" . $path);

        if (!is_dir($privateFolder)) {
            mkdir($privateFolder, 0777, true);
        }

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
}
