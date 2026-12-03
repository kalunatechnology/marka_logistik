<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Models\ExceptionLog as ModelsExceptionLog;
use App\Models\Log\ExceptionLog;

class FileUploadException extends Exception
{
    public function report(Request $request)
    {
        ModelsExceptionLog::create([
            'name' => 'Upload File',
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'request' => json_encode($request->all()),
            'message' => $this->getMessage()
        ]);
    }

    public function render($request)
    {
        return response()->json([
            'meta' => [
                "success" => false,
                "message" => "Upload File Error"
            ]
        ], 500);
    }
}
