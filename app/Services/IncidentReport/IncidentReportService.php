<?php

namespace App\Services\IncidentReport;

use App\Models\IncidentReport;
use App\Services\FileServices;
use Illuminate\Support\Facades\Auth;

class IncidentReportService
{
    public function getData($request)
    {
        $start_date = $request->start_date;
        $end_date = $request->end_date;

        $query = IncidentReport::with('delivery', 'trailer', 'createdBy');

        $query->when(request('start_date', false) && request('end_date', false), function ($q) use ($start_date, $end_date) {
            $q->whereBetween('created_at', [$start_date, $end_date]);
        });

        $query->orderBy('created_at', 'desc');

        return $query->paginate(10);
    }

    public function getDataByUserId($request)
    {
        $user = auth('api')->user();
        $search = $request->search;
        $query = IncidentReport::with('delivery', 'trailer', 'createdBy')->where('created_by', $user->id);

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('title', 'like', '%' . $search . '%');
        });

        return $query->get();
    }

    public function resolve($id, $request)
    {
        $incident = IncidentReport::find($id);
        $incident->update([
            'status' => $request->status,
            'resolve_note' => $request->resolve_note,
            'resolved_at' => now(),
            'resolved_by' => Auth::user()->id,
        ]);

        return $incident;
    }

    public function getDataById($id)
    {
        $data = IncidentReport::find($id);
        return $data;
    }

    public function create($request)
    {
        $user = auth('api')->user();

        $fileService = new FileServices();

        $file1 = $request->file('image_1_path');

        if ($file1) {
            $file_1_name = $fileService->uploadFile($file1, 'incident_report');
        }

        $file2 = $request->file('image_2_path');

        if ($file2) {
            $file_2_name = $fileService->uploadFile($file2, 'incident_report');
        }

        $inputs = $request->all();
        $inputs['created_by'] = $user->id;
        $inputs['image_1_path'] = $file_1_name ?? null;
        $inputs['image_2_path'] = $file_2_name ?? null;

        return IncidentReport::create($inputs);
    }

    public function update($request, $id)
    {
        $incidentReport = IncidentReport::find($id);
        $fileService = new FileServices();
        $inputs = $request->all();

        $file1 = $request->file('image_1_path');
        if ($file1) {
            $file_1_name = $fileService->uploadFile($file1, 'incident/img1');
            $inputs['image_1_path'] = $file_1_name;
        }

        $file2 = $request->file('image_2_path');
        if ($file2) {
            $file_2_name = $fileService->uploadFile($file2, 'incident/img2');
            $inputs['image_2_path'] = $file_2_name;
        }

        $incidentReport->update($inputs);
        return $incidentReport;
    }

    public function delete($id)
    {
        $incidentReport = IncidentReport::find($id);

        if(!$incidentReport) {
            throw new \Exception('Data tidak ditemukan', 404);
        }

        if (!$incidentReport) {
            throw new \Exception('Data tidak ditemukan', 404);
        }

        $incidentReport->delete();
        return $incidentReport;
    }

    public function getDashboardData($request)
    {
        $query = IncidentReport::with(['trailer'])
            ->where('status', '!=', 'close')
            ->where('status', '!=', 'resolved')
            ->where('trailer_id', '!=', null)
            ->where('resolved_at', null);

        // Filter berdasarkan tanggal jika parameter start_date dan end_date ada
        $query->when($request->has('start_date') && $request->has('end_date'), function ($q) use ($request) {
            $q->whereBetween('created_at', [$request->start_date, $request->end_date]);
        });

        return $query->get();
    }
}
