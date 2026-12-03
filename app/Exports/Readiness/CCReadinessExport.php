<?php

namespace App\Exports\Readiness;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;

class CCReadinessExport implements FromView
{
    /**
     * @return \Illuminate\Support\Collection
     */
    protected $data;
    protected $month;
    protected $year;
    protected $ccReadiness;

    public function __construct($data, $month, $ccReadiness, $year)
    {
        $this->data = $data;
        $this->month = $month;
        $this->ccReadiness = $ccReadiness;
        $this->year = $year;
    }


    public function view(): View
    {
        return view('export.excel.readiness.cc_readiness', [
            'data' => $this->data,
            'month' => $this->month,
            'ccReadiness' => $this->ccReadiness,
            'year' => $this->year
        ]);
    }
}
