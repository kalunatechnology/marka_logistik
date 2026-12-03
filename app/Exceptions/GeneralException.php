<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Models\ExceptionLog as ModelsExceptionLog;
use App\Models\Log\ExceptionLog;

class GeneralException extends Exception
{
    public function report(Request $request)
    {
        ModelsExceptionLog::create([
            'name' => 'General',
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
                "message" => "General Error"
            ]
        ], 500);
    }
}
