<?php

namespace App\Actions\Options;

use App\Models\TraillerTitleQuestion;

class GetTitleOptions
{
    public function handle()
    {
        $title = TraillerTitleQuestion::pluck('name', 'id');
        return $title;
    }
}
