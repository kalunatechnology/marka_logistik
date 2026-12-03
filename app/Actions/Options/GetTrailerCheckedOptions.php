<?php

namespace App\Actions\Options;

use App\Models\TrailerCheck;

class GetTrailerCheckedOptions
{
    public function handle()
    {
        // get all trailer check pada hari ini
        $today = date('Y-m-d');

        $trailerCheck = TrailerCheck::with('trailer')->whereStatus(true)->whereDate('created_at', $today)->whereHas('trailer', function ($query) {
            $query->isActive()->isWorking();
        })->get();

        $trailer = [];

        // Key is trailer_check_id
        // Value is created_at - trailer_name

        foreach ($trailerCheck as $item) {
            $trailer[$item->id] = date('d/m/Y', strtotime($item->created_at)) . ' - ' . $item->trailer->name;
        }

        return $trailer;
    }
}
