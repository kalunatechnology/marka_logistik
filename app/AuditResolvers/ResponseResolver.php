<?php

namespace App\AuditResolvers;

use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Contracts\Resolver;

class ResponseResolver implements Resolver
{

    public static function resolve(Auditable $auditable = null)
    {
        if (app()->runningInConsole()) {
            return null;
        }

        $response = [];
        if (method_exists(request(), 'expectsJson')) {
            $response['content'] = request()->getContent();
        }

        return json_encode($response);
    }
}
