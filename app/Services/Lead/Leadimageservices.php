<?php

namespace App\Services\Lead;

use App\Models\Leads\LeadImageModules;
use Illuminate\Support\Facades\DB;

class LeadImageServices
{

    /**
     * Move file from tmp folder to private folder
     */
    public function tmp_to_moveBucket($file_name = null)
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

        $privateFolder = storage_path("app/public/leads/");

        if (!is_dir($privateFolder)) {
            mkdir($privateFolder, 0777, true);
        }

        $baseName = pathinfo($file_name, PATHINFO_FILENAME);
        $extension = pathinfo($file_name, PATHINFO_EXTENSION);

        $newFileName = time() . "_" . $file_name;
        $finalPath = $privateFolder . $newFileName;

        $counter = 1;

        while (file_exists($finalPath)) {
            $newFileName = $baseName . "_" . $counter . "." . $extension;
            $finalPath = $privateFolder . $newFileName;
            $counter++;
        }

        copy($tmpPath, $finalPath);

        $mimeType = mime_content_type($finalPath);
        $fileSizeBytes = filesize($finalPath);
        $fileSizeKB = round($fileSizeBytes / 1024, 2);

        return [
            "status" => true,
            "file_name" => $newFileName,
            "original_name" => $file_name,
            "mime_type" => $mimeType,
            "size_kb" => $fileSizeKB,
            "size" => $fileSizeBytes,
            "tmp_path" => $tmpPath,
            "final_path" => $finalPath,
            "ready_for_cleanup" => true
        ];
    }


    /**
     * Store image record in database
     */
    public function store($lead_id, $document_name, $meta = [])
    {
        try {

            $image = LeadImageModules::create([
                'lead_id' => $lead_id,
                'image_path' => 'leads/' . $document_name,
                'size' => $meta['size'] ?? null,
                'type' => $meta['type'] ?? null,
                'uploaded_by' => auth()->id() ?? null,
            ]);

            return [
                "status" => true,
                "image_id" => $image->id,
                "file" => $image->image_path,
                "size" => $image->size,
                "type" => $image->type
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }


    /**
     * Process multiple images for lead
     */
    public function processLeadImages($lead_id, $images = [])
    {
        try {
            $savedImages = [];

            if (!$images || !is_array($images)) {
                return $savedImages;
            }

            foreach ($images as $file) {

                $move = $this->tmp_to_moveBucket($file);

                if (!$move['status']) {
                    continue;
                }

                $store = $this->store(
                    $lead_id,
                    $move['file_name'],
                    [
                        'size' => $move['size'],
                        'type' => $move['mime_type']
                    ]
                );

                $savedImages[] = $store;
            }

            return $savedImages;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function processExistingLeadImages($lead_id, $images = [])
    {
        try {

            $savedImages = [];

            if (!$images || !is_array($images)) {
                return $savedImages;
            }


            foreach ($images as $file) {


                /*
                |--------------------------------------------------------------------------
                | Already saved image
                |--------------------------------------------------------------------------
                */

                $exists = LeadImageModules::where('lead_id', $lead_id)
                    ->where('image_path', $file)
                    ->exists();


                if ($exists) {
                    continue;
                }



                /*
                |--------------------------------------------------------------------------
                | Move tmp image
                |--------------------------------------------------------------------------
                */

                $move = $this->tmp_to_moveBucket($file);


                if (!$move['status']) {
                    continue;
                }



                $store = $this->store(

                    $lead_id,

                    $move['file_name'],

                    [
                        'size' => $move['size'],
                        'type' => $move['mime_type']
                    ]

                );


                $savedImages[] = $store;

            }


            return $savedImages;


        } catch (\Exception $e) {

            throw $e;

        }
    }
}
