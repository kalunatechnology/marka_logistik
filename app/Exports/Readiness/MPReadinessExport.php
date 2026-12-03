<?php

namespace App\Exports\Readiness;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;

class MPReadinessExport implements FromView
{
    /**
     * @return \Illuminate\Support\Collection
     */
    protected $data;
    protected $month;
    protected $year;
    protected $mpReadiness;

    public function __construct($data, $month, $mpReadiness, $year)
    {
        $this->data = $data;
        $this->month = $month;
        $this->mpReadiness = $mpReadiness;
        $this->year = $year;
    }
    public function view(): View
    {
        return view('export.excel.readiness.mp_readiness', [
            'data' => $this->data,
            'month' => $this->month,
            'mpReadiness' => $this->mpReadiness,
            'year' => $this->year
        ]);
    }
}
