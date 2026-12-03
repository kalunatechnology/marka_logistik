<?php

namespace App\Exports\Readiness;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;

class CCReadiness implements FromView
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function view(): View
    {
        return view('exports.invoices', [
            // 'invoices' => Invoice::all()
        ]);
    }
}
