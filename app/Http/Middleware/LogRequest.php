<?php

namespace App\Http\Middleware;

use App\Models\RequestLog as ModelsLogRequest;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\UploadedFile;

class LogRequest
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $filteredRequest = $request->except(array_keys(array_filter($request->allFiles(), function ($value) {
            return $value instanceof UploadedFile;
        })));

        if(isset($filteredRequest['password'])){
            $filteredRequest = array_replace($filteredRequest, ['password' => '***']);
        }

        ModelsLogRequest::create([
            'user_id' => auth()->user()->id ?? null,
            'ip' => $request->ip(),
            'url' => $request->getPathInfo(),
            'request' => json_encode($filteredRequest),
            'type' => 'API'
        ]);

        return $next($request);
    }
}
