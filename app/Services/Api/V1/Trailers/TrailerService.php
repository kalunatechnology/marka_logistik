<?php

namespace App\Services\Api\V1\Trailers;

use App\Models\Trailer;

class TrailerService
{
    public function getData($request)
    {
        $search = $request->search;
        $query = Trailer::query();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('title', 'like', '%' . $search . '%');
        });

        return $query->get();
    }
}
