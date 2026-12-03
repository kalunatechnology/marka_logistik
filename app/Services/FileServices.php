<?php

namespace App\Services;

use App\Exceptions\FileUploadException;
use Exception;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FileServices
{
    public function uploadFile($file, $path = 'file', $visibility = 'public')
    {
        try {
            $fileName = Str::random(length: 60);
            $extension = $file->getClientOriginalExtension();
            $pathName = '/storage/' . $path . '/' . $fileName . '.' . $extension;
            $fullFileName = $fileName . '.' . $extension;
            Storage::put('/' . $visibility . '/' . $path . '/' . $fullFileName, File::get($file));
            return $pathName;
        } catch (Exception $e) {
            report(new FileUploadException($e));
            Log::error('File uploaded failed ', ["file" => $file, "message" => $e->getMessage()]);
            throw new Exception('Failed to upload file');
            return false;
        }
    }

    public function removeFile($path, $visibility = 'public')
    {
        $path = str_replace('/storage', $visibility, $path);

        if (Storage::exists($path)) {
            Storage::delete($path);
        }
    }

    public function viewPrivateFile($fileName)
    {
        $file = storage_path('app/private/' . $fileName);
        return response()->file($file);
    }
}
