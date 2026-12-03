<?php

namespace App\Services\Readiness;

use App\Models\DailyMpReadiness;
use App\Models\Driver;
use App\Models\MpReadiness;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class MPReadinessService
{
    public function getAllMPReadiness()
    {
        return MpReadiness::all();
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

        $drivers = Driver::all();

        $final = [];

        foreach ($drivers as $driver) {

            $dataTillToday = array_fill(1, $date->copy()->format('d'), 'ready');

            $dataFromTomorrow = [];
            if (($date->copy()->addDay()->format('d') != $daysInMonth) && !$requestedDate->isPast()) {
                $dataFromTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), 'ready');
            } else {
                $dataFromTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), 'ready');
            }
            $final[$driver->id]['date'] = array_replace($dataTillToday, $dataFromTomorrow);

            $dailyMP = DailyMpReadiness::where('driver_id', $driver->id)->whereMonth('date', $month)->whereYear('date', $year)->get();
            foreach ($dailyMP as $mp) {
                $status = $mp->mpReadiness->id;
                if ($final[$driver->id]['date'][Carbon::parse($mp->date)->day] == 'ready' && $mp->driver_id == $driver->id) {
                    $final[$driver->id]['date'][Carbon::parse($mp->date)->timezone(config('app.timezone'))->day] = $status;
                }
            }


            $driverName = $driver->name;
            $final[$driver->id]['name'] = $driverName;
        }

        // testing
        $reportReadiness = [
            0 => 'ready'
        ];
        $mpDropdown = MpReadiness::pluck('field_name', 'id')->toArray();
        foreach ($mpDropdown as $key => $value) {
            $reportReadiness[$key] = $value;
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

        foreach ($reportReadiness as $key => $value) {
            $reportRReady[$value] = array_replace($dataUntilToday, $dataTomorrow);

            foreach ($totalDay[0] as $key2 => $value2) {

                $date = Carbon::createFromFormat('Y-m-d', $year . '-' . $month . '-' . $key2)->format('Y-m-d');
                $count = DailyMpReadiness::where('date', $date)->where('mp_readiness_id', $key)->count();
                $reportRReady[$value][$key2] = $count;
                $totalCount[][$key2] = $count;
                $reportRReady['ready'][$key2] = count($drivers) - array_sum(array_column($totalCount, $key2));
            }
        }

        foreach ($totalDay[0] as $key2 => $value2) {
            $date = Carbon::createFromFormat('Y-m-d', $year . '-' . $month . '-' . $key2)->format('Y-m-d');
            $dataCount = ((count($drivers) - array_sum(array_column($totalCount, $key2))) / count($drivers)) * 100;
            // ubahlah
            $finalCount[$key2] = number_format($dataCount, 2);
        }
        $data['final'] = $final;
        $data['head'] = $head;
        $data['readinessCount'] = $reportRReady;
        $data['count'] = $finalCount;

        return $data;
    }

    public function updateDaily($driver_id, $request)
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
            $input['mp_readiness_id'] = $request->type;
            $input['updated_by'] = Auth::user()->id;
        } else {
            $input['cc_readiness_id'] = null;
            $input['updated_by'] = null;
        }
        $dailyMPReadiness = DailyMpReadiness::where('driver_id', $driver_id)->where('date', $date)->first();
        // $schedule = Schedule::where('user_id', $user_id)->where('date', $date)->first();
        // $attendance = Attendance::where('user_id', $user_id)->where('date_clock', $date)->exists();
        if ($request->type == 'ready' || $request->type == 1) {
            $input['is_ready'] = 1;
        } else {
            $input['is_ready'] = 0;
        }

        if ($request->type == 'ready' && $dailyMPReadiness != null) {
            DailyMpReadiness::findOrFail($dailyMPReadiness->id)->delete();
        } elseif ($dailyMPReadiness != null) {
            DailyMpReadiness::findOrFail($dailyMPReadiness->id)->update($input);
        } elseif ($dailyMPReadiness == null) {
            $input['date'] = $date;
            $input['driver_id'] = $driver_id;

            DailyMpReadiness::create($input);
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

        $drivers = Driver::all();

        $final = [];

        foreach ($drivers as $driver) {

            $dataTillToday = array_fill(1, $date->copy()->format('d'), 'O');

            $dataFromTomorrow = [];
            if (($date->copy()->addDay()->format('d') != $daysInMonth) && !$requestedDate->isPast()) {
                $dataFromTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), 'O');
            } else {
                $dataFromTomorrow = array_fill($date->copy()->addDay()->format('d'), ($daysInMonth - $date->copy()->format('d')), 'O');
            }
            $final[$driver->id]['date'] = array_replace($dataTillToday, $dataFromTomorrow);

            $dailyMP = DailyMpReadiness::where('driver_id', $driver->id)->whereMonth('date', $month)->whereYear('date', $year)->get();
            foreach ($dailyMP as $mp) {
                $status = $mp->mpReadiness->code;
                if ($final[$driver->id]['date'][Carbon::parse($mp->date)->day] == 'O' && $mp->driver_id == $driver->id) {
                    $final[$driver->id]['date'][Carbon::parse($mp->date)->timezone(config('app.timezone'))->day] = $status;
                }
            }


            $driverName = $driver->name;
            $final[$driver->id]['name'] = $driverName;
        }

        // testing
        $reportReadiness = [
            0 => 'ready'
        ];
        $mpDropdown = MpReadiness::pluck('field_name', 'id')->toArray();
        foreach ($mpDropdown as $key => $value) {
            $reportReadiness[$key] = $value;
        }

        $drivers = Driver::all();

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

        foreach ($reportReadiness as $key => $value) {
            $reportRReady[$value] = array_replace($dataUntilToday, $dataTomorrow);

            foreach ($totalDay[0] as $key2 => $value2) {

                $date = Carbon::createFromFormat('Y-m-d', $year . '-' . $month . '-' . $key2)->format('Y-m-d');
                $count = DailyMpReadiness::where('date', $date)->where('mp_readiness_id', $key)->count();
                $reportRReady[$value][$key2] = $count;
                $totalCount[][$key2] = $count;
                $reportRReady['ready'][$key2] = count($drivers) - array_sum(array_column($totalCount, $key2));
            }
        }

        foreach ($totalDay[0] as $key2 => $value2) {
            $date = Carbon::createFromFormat('Y-m-d', $year . '-' . $month . '-' . $key2)->format('Y-m-d');
            $finalCount[$key2] = ((count($drivers) - array_sum(array_column($totalCount, $key2))) / count($drivers)) * 100;
        }
        $data['final'] = $final;
        $data['head'] = $head;
        $data['readinessCount'] = $reportRReady;
        $data['count'] = $finalCount;
        return $data;
    }
}
