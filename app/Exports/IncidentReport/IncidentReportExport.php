<?php

namespace App\Exports\IncidentReport;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;

class IncidentReportExport implements FromView
{
    /**
     * @return \Illuminate\Support\Collection
     */
    protected $data;
    protected $start_date;
    protected $end_date;

    public function __construct($data, $start_date, $end_date)
    {
        $this->data = $data;
        $this->start_date = $start_date;
        $this->end_date = $end_date;
    }

    public function view(): View
    {
        return view('export.excel.incident_report.incident_report', [
            'data' => $this->data,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
        ]);
    }
}
