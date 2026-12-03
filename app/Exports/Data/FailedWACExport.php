<?php

namespace App\Exports\Data;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;
use Illuminate\Contracts\View\View;

class FailedWACExport implements FromView
{
    protected $deliveries;
    public function __construct($deliveries)
    {
        $this->deliveries = $deliveries;
    }
    public function view(): View
    {
        return view('export.excel.data.failed-wac-v2', [
            'deliveries' => $this->deliveries,
            // 'filter' => $this->filter,
        ]);
        // return view('export.excel.delivery_driver_check');
    }
}
