<?php

namespace App\Exports\Data;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;

class DeliveryDriverCheckExport implements FromView
{
    /**
     * @return \Illuminate\Support\Collection
     */
    protected $data;
    protected $filter;

    // public function __construct($data, $filter)
    public function __construct($data, $filter)
    {
        $this->data = $data;
        $this->filter = $filter;
    }
    public function view(): View
    {
        return view('export.excel.delivery_driver_check', [
            'data' => $this->data,
            'filter' => $this->filter,
        ]);
        // return view('export.excel.delivery_driver_check');
    }
}
