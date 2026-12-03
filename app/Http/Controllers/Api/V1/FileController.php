<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiBaseController;
use Illuminate\Http\Request;


class FileController extends ApiBaseController
{
    /**
     * Get file from storage
     * @param Request $request
     */
    public function get(Request $request)
        {
            try {
                $path = $request->input('p');
                if (!$path || strpos($path, '/storage/') !== 0) {
                    return response()->json(['message' => 'Path not relevant'], 404);
                }

                $relativePath = str_replace('/storage/', '', $path);
                $file = storage_path('app/private/' . $relativePath);

                if (!file_exists($file)) {
                    return response()->json(['message' => 'File not found'], 404);
                }

                return response()->file($file);
            } catch (\Exception $e) {
                return $this->exceptionError($e, $e->getMessage());
            }
        }
}
