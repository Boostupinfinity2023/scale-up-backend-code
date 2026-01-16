<?php

namespace App\Http\Controllers\Media;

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

}
