<?php

namespace App\Services\Readiness;

use App\Models\CcReadiness;
use App\Models\DailyCcReadiness;
use App\Models\Trailer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class CCReadinessService
{
    public function getAllCCReadiness()
    {
        return CcReadiness::all();
    }
    public function getData($request)
    {
        $filter_month = $request->valid_month;

        if ($filter_month) {
            $year = Carbon::parse($filter_month)->format('Y');
            $month = Carbon::parse($filter_month)->format('m');
            $date = Carbon::create($year, $month, 1);
            $daysInMonth = $date->daysInMonth;
        } else {
            $date =  Carbon::now();
            $daysInMonth = $date->daysInMonth;
            $year = Carbon::parse($date)->format('Y');
            $month = Carbon::parse($date)->format('m');
        }

        $head = ['Date'];
        for ($i = 1; $i <= $daysInMonth; $i++) {
            $head[$i] = $i;
        }

        $requestedDate = Carbon::parse(Carbon::parse('01-' . $month . '-' . $year))->endOfMonth();

        $trailers = Trailer::all();

        $final = [];
        // $dailyCC = DailyCcReadiness::with('ccReadiness')->whereRaw('MONTH(daily_cc_readinesses.date) = ?', [$month])->whereRaw('YEAR(daily_cc_readinesses.date) = ?', [$year])->get();

        foreach ($trailers as $trailer) {

            $dataTillToday = array_fill(1, $date->copy()->format('d'), 'ready');

            $dataFromTomorrow = [];
            if (($date->copy()->addDay()->format('d') != $daysInMonth) && !$requestedDate->isPast()) {
                $dataFromTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), 'ready');
            } else {
                $dataFromTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), 'ready');
            }
            $final[$trailer->id]['date'] = array_replace($dataTillToday, $dataFromTomorrow);
            $dailyCC = DailyCcReadiness::where('trailer_id', $trailer->id)->whereMonth('date', $month)->whereYear('date', $year)->get();
            // $dailyCC = $dailyCC->where('trailer_id', $trailer->id);
            foreach ($dailyCC as $cc) {
                $status = $cc->ccReadiness->id;
                if ($final[$trailer->id]['date'][Carbon::parse($cc->date)->day] == 'ready' && $cc->trailer_id == $trailer->id) {
                    $final[$trailer->id]['date'][Carbon::parse($cc->date)->timezone(config('app.timezone'))->day] = $status;
                }
            }
            $trailerName = $trailer->plate_number . ' ' . $trailer->type;
            $final[$trailer->id]['name'] = $trailerName;
        }

        // testing

        $ccReadiness = [
            0 => 'ready'
        ];
        $ccDropDown = CcReadiness::where('id', '!=', 1)->get()->pluck('field_name', 'id')->toArray();
        foreach ($ccDropDown as $key => $value) {
            $ccReadiness[$key] = $value;
        }

        $totalDay = [];
        $totalCount = [];
        $finalCount = [];
        $dataUntilToday = array_fill(1, $date->copy()->format('d'), '0');

        $dataTomorrow = [];
        if (($date->copy()->addDay()->format('d') != $daysInMonth) && !$requestedDate->isPast()) {
            $dataTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), '0');
        } else {
            $dataTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), '0');
        }
        $totalDay[] = array_replace($dataUntilToday, $dataTomorrow);

        foreach ($ccReadiness as $key => $value) {
            $report[$value] = array_replace($dataUntilToday, $dataTomorrow);

            foreach ($totalDay[0] as $key2 => $value2) {

                // Calculate Date
                $date = Carbon::createFromFormat('Y-m-d', $year . '-' . $month . '-' . $key2)->format('Y-m-d');

                $count = DailyCcReadiness::where('date', $date)->where('cc_readiness_id', $key)->count();
                $report[$value][$key2] = $count;
                $totalCount[][$key2] = $count;
                $report['ready'][$key2] = count($trailers) - array_sum(array_column($totalCount, $key2));
            }
        }
        foreach ($totalDay[0] as $key2 => $value2) {
            $date = Carbon::createFromFormat('Y-m-d', $year . '-' . $month . '-' . $key2)->format('Y-m-d');

            $dataCount = ((count($trailers) - array_sum(array_column($totalCount, $key2))) / count($trailers)) * 100;
            $finalCount[$key2] = number_format($dataCount, 2);
        }

        $data['readinessCount'] = $report;
        $data['final'] = $final;
        $data['head'] = $head;
        $data['count'] = $finalCount;
        return $data;
    }

    public function updateDaily($trailer_id, $request)
    {
        $date = $request->date;
        // $dateNow = Carbon::now()->format('Y-m-d');
        $input = [];

        // if (Carbon::parse($date)->lt($dateNow)) {
        //     $output = [
        //         'success'  => false,
        //         'msg' => "Cant Update Schedule Before Today"
        //     ];
        //     return $output;
        // }
        // id	trailer_id	cc_readiness_id	date	updated_by	created_at	updated_at
        if ($request->type != 'ready') {
            $input['cc_readiness_id'] = $request->type;
            $input['updated_by'] = Auth::user()->id;
        } else {
            $input['cc_readiness_id'] = null;
            $input['updated_by'] = null;
        }
        $dailyCCReadiness = DailyCcReadiness::where('trailer_id', $trailer_id)->where('date', $date)->first();
        // $schedule = Schedule::where('user_id', $user_id)->where('date', $date)->first();
        // $attendance = Attendance::where('user_id', $user_id)->where('date_clock', $date)->exists();


        if ($request->type == 'ready' && $dailyCCReadiness != null) {
            DailyCcReadiness::findOrFail($dailyCCReadiness->id)->delete();
        } elseif ($dailyCCReadiness != null) {
            DailyCcReadiness::findOrFail($dailyCCReadiness->id)->update($input);
        } elseif ($dailyCCReadiness == null) {
            $input['date'] = $date;
            $input['trailer_id'] = $trailer_id;

            DailyCcReadiness::create($input);
        }

        return $output = [
            'success'  => true,
            'msg' => "Success change schedule"
        ];
    }

    public function getExportData($request)
    {
        $filter_month = $request->valid_month;

        if ($filter_month) {
            $year = Carbon::parse($filter_month)->format('Y');
            $month = Carbon::parse($filter_month)->format('m');
            $date = Carbon::create($year, $month, 1);
            $daysInMonth = $date->daysInMonth;
        } else {
            $date =  Carbon::now();
            $daysInMonth = $date->daysInMonth;
            $year = Carbon::parse($date)->format('Y');
            $month = Carbon::parse($date)->format('m');
        }

        $head = ['Date'];
        for ($i = 1; $i <= $daysInMonth; $i++) {
            $head[$i] = $i;
        }

        $requestedDate = Carbon::parse(Carbon::parse('01-' . $month . '-' . $year))->endOfMonth();

        $trailers = Trailer::all();


        $final = [];
        foreach ($trailers as $trailer) {

            $dataTillToday = array_fill(1, $date->copy()->format('d'), 'O');

            $dataFromTomorrow = [];
            if (($date->copy()->addDay()->format('d') != $daysInMonth) && !$requestedDate->isPast()) {
                $dataFromTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), 'O');
            } else {
                $dataFromTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), 'O');
            }
            $final[$trailer->id]['date'] = array_replace($dataTillToday, $dataFromTomorrow);

            // Schedule Value
            // $schedules = Schedule::where('user_id', $user->id)->whereRaw('MONTH(schedules.date) = ?', [$month])->whereRaw('YEAR(schedules.date) = ?', [$year])->get();
            $dailyCC = DailyCcReadiness::where('trailer_id', $trailer->id)->whereMonth('date', $month)->whereYear('date', $year)->get();
            foreach ($dailyCC as $cc) {
                $status = $cc->ccReadiness->code;
                if ($final[$trailer->id]['date'][Carbon::parse($cc->date)->day] == 'O' && $cc->trailer_id == $trailer->id) {
                    $final[$trailer->id]['date'][Carbon::parse($cc->date)->timezone(config('app.timezone'))->day] = $status;
                }
            }


            $trailerName = $trailer->plate_number . ' ' . $trailer->type;
            $final[$trailer->id]['name'] = $trailerName;
        }

        // testing

        $ccReadiness = [
            0 => 'ready'
        ];
        $ccDropDown = CcReadiness::where('id', '!=', 1)->get()->pluck('field_name', 'id')->toArray();
        foreach ($ccDropDown as $key => $value) {
            $ccReadiness[$key] = $value;
        }
        $trailers = Trailer::all();

        $totalDay = [];
        $totalCount = [];
        $finalCount = [];
        $dataUntilToday = array_fill(1, $date->copy()->format('d'), '0');

        $dataTomorrow = [];
        if (($date->copy()->addDay()->format('d') != $daysInMonth) && !$requestedDate->isPast()) {
            $dataTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), '0');
        } else {
            $dataTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), '0');
        }
        $totalDay[] = array_replace($dataUntilToday, $dataTomorrow);

        foreach ($ccReadiness as $key => $value) {
            $report[$value] = array_replace($dataUntilToday, $dataTomorrow);

            foreach ($totalDay[0] as $key2 => $value2) {

                // Calculate Date
                $date = Carbon::createFromFormat('Y-m-d', $year . '-' . $month . '-' . $key2)->format('Y-m-d');

                $count = DailyCcReadiness::where('date', $date)->where('cc_readiness_id', $key)->count();
                $report[$value][$key2] = $count;
                $totalCount[][$key2] = $count;
                $report['ready'][$key2] = count($trailers) - array_sum(array_column($totalCount, $key2));
            }
        }
        foreach ($totalDay[0] as $key2 => $value2) {
            $date = Carbon::createFromFormat('Y-m-d', $year . '-' . $month . '-' . $key2)->format('Y-m-d');
            $finalCount[$key2] = ((count($trailers) - array_sum(array_column($totalCount, $key2))) / count($trailers)) * 100;
        }

        $data['readinessCount'] = $report;
        $data['final'] = $final;
        $data['head'] = $head;
        $data['count'] = $finalCount;
        return $data;
    }
}
