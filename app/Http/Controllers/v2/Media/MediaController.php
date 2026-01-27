<?php

namespace App\Http\Controllers\v2\Media;

use Illuminate\Http\Request;
use App\Services\Media\MediaService;
use App\Traits\ApiResponse;

class MediaController
{
    use ApiResponse;

    private $mediaClass;

    public function __construct(MediaService $mediaServices)
    {
        $this->mediaClass = $mediaServices;
    }

    public function uploadMedia(Request $request)
    {
        if (!$request->hasFile('media')) {
            return $this->errorResponse("File not found", 400);
        }
        $file = $request->file('media');
        $result = $this->mediaClass->uploadFullFile($file);
        return $this->successResponse($result);
    }

    public function getPrivateFile($hash_id)
    {
        $file = $this->mediaClass->getPrivateFileByHashId($hash_id);

        if (!$file) {
            return $this->errorResponse("File not found", 404);
        }

        $path = storage_path('app/private/' . $file['file_name']);

        if (!file_exists($path)) {
            return $this->errorResponse("File does not exist", 404);
        }

        return response()->file($path);
    }

}
