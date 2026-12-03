<?php

namespace App\Exports\Delivery;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;

class SJKBExport implements FromView
{
    /**
     * @return \Illuminate\Support\Collection
     */

    protected $loadingDetails;

    public function __construct($loadingDetails)
    {
        $this->loadingDetails = $loadingDetails;
    }
    public function view(): View
    {
        return view('export.excel.sjkb.index', [
            'loadingDetails' => $this->loadingDetails
        ]);
    }
}
