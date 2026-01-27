<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImageController extends Controller
{
    public function serveImage($folderName, $fileName): StreamedResponse
    {
        $filePath = "/{$folderName}/{$fileName}"; // Removed leading slash
        if (!Storage::disk('public')->exists($filePath)) {
            abort(404, 'Image not found.');
        }

        return Storage::disk('public')->response($filePath);
    }
}