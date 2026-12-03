<?php

namespace App\Exports\Data;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;
use Illuminate\Contracts\View\View;

class SOPDataExport implements FromView
{
    /**
     * @return \Illuminate\Support\Collection
     */
    protected $data;
    public function __construct($data)
    {
        $this->data = $data;
    }
    public function view(): View
    {
        return view('export.excel.data.sop-v2', [
            'data' => $this->data,
        ]);
    }
    public function collection()
    {
        //
    }
}
