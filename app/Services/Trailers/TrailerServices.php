<?php

namespace App\Services\Trailers;

use App\Models\Delivery;
use App\Models\Trailer;
use App\Services\FileServices;

class TrailerServices
{
    public function getData($request)
    {
        $search = $request->search;

        $query = Trailer::query();

        $query->when(request('search', false), function ($q) use ($search) {
            $q->where('name', 'like', '%' . $search . '%')->orWhere('plate_number', 'like', '%' . $search . '%');
        });

        return $query->paginate(10);
    }

    public function getById($id)
    {
        $trailer = Trailer::findOrFail($id);

        return $trailer;
    }

    public function createData($request)
    {
        $fileService = new FileServices();
        $inputs = $request->only([
            'name',
            'plate_number',
            'type',
            'brand',
            // 'model',
            'year',
            'chassis_number',
            'engine_number',
            'color',
            'image',
            'stnk_number',
            'stnk_expired',
            'kir_number',
            'kir_expired',
            'bpkb_number',
            'bpkb_expired',
            'cc_assurance_number',
            'cc_assurance_expired',
            'is_active',
            'stnk_file',
            'kir_file',
            'bpkb_file',
            'cc_assurance_file',
            'insurance_type',
            'general_checkup',
        ]);

        $files = [
            'image' => $request->image,
        ];

        $filesPrivate = [
            'stnk_file' => $request->stnk_file,
            'kir_file' => $request->kir_file,
            'bpkb_file' => $request->bpkb_file,
            'cc_assurance_file' => $request->cc_assurance_file
        ];

        foreach ($files as $key => $file) {
            if ($request->hasFile($key)) {
                $file = $fileService->uploadFile($request->file($key), 'trailers/' . $key);
                $inputs[$key] = $file;
            }
        }

        foreach ($filesPrivate as $key => $file) {
            if ($request->hasFile($key)) {
                $file = $fileService->uploadFile($request->file($key), 'trailers/' . $key, 'private');
                $inputs[$key] = $file;
            }
        }

        $trailer = Trailer::create($inputs);

        return $trailer;
    }

    public function updateData($request, $id)
    {
        $trailer = Trailer::find($id);

        if (!$trailer) {
            throw new \Exception('Trailer not found');
        }

        $fileService = new FileServices();

        $inputs = $request->only([
            'name',
            'plate_number',
            'type',
            'brand',
            // 'model',
            'year',
            'chassis_number',
            'engine_number',
            'color',
            'image',
            'stnk_number',
            'stnk_expired',
            'kir_number',
            'kir_expired',
            'bpkb_number',
            'bpkb_expired',
            'cc_assurance_number',
            'cc_assurance_expired',
            'is_active',
            'is_working',
            'stnk_file',
            'kir_file',
            'bpkb_file',
            'cc_assurance_file',
            'insurance_type',
            'general_checkup',
        ]);

        // check status is_working is update or not
        if (isset($request->is_working)) {
            if ($trailer->is_working != $request->is_working) {
                // validate trailer not have delivery assigned & on_the_way

                $delivery = Delivery::without(['driver', 'assistantDriver', 'trailer', 'logDriverCheck', 'deliveryPools', 'destinationLoading', 'destinationUnloading', 'createdBy'])->where('trailer_id', $trailer->id)->whereIn('status', ['on_the_way', 'assigned'])->first();

                if ($delivery) {
                    throw new \Exception('Status working tidak dapat diubah karena trailer masih dalam perjalanan');
                }
            }
        }

        $files = [
            'image' => $request->image,
        ];

        $filesPrivate = [
            'stnk_file' => $request->stnk_file,
            'kir_file' => $request->kir_file,
            'bpkb_file' => $request->bpkb_file,
            'cc_assurance_file' => $request->cc_assurance_file
        ];

        foreach ($files as $key => $file) {
            if ($request->hasFile($key)) {
                $file = $fileService->uploadFile($request->file($key), 'trailers/' . $key);
                $inputs[$key] = $file;

                // remove old file
                if ($trailer->$key) {
                    $fileService->removeFile($trailer->$key);
                }
            }
        }

        foreach ($filesPrivate as $key => $file) {
            if ($request->hasFile($key)) {
                $file = $fileService->uploadFile($request->file($key), 'trailers/' . $key, 'private');
                $inputs[$key] = $file;

                // remove old file
                if ($trailer->$key) {
                    $fileService->removeFile($trailer->$key, 'private');
                }
            }
        }

        $trailer->update($inputs);

        return $trailer;
    }

    public function deleteData($id)
    {
        $trailer = Trailer::find($id);

        $fileService = new FileServices();
        // remove image

        if (!$trailer) {
            throw new \Exception('Trailer not found');
        }

        if ($trailer->is_working) {
            throw new \Exception('Trailer masih dalam perjalanan! tidak dapat dihapus');
        }

        if ($trailer->image) {
            $fileService->removeFile($trailer->image);
        }

        // remove stnk file
        if ($trailer->stnk_file) {
            $fileService->removeFile($trailer->stnk_file, 'private');
        }

        // remove kir file
        if ($trailer->kir_file) {
            $fileService->removeFile($trailer->kir_file, 'private');
        }

        // remove bpkb file
        if ($trailer->bpkb_file) {
            $fileService->removeFile($trailer->bpkb_file, 'private');
        }

        // remove cc assurance file
        if ($trailer->cc_assurance_file) {
            $fileService->removeFile($trailer->cc_assurance_file, 'private');
        }

        // remove record related to trailer

        $trailer = Trailer::find($id);
        $trailer->delete();

        return $trailer;
    }

    public function getGeneralCheckup()
    {
        $trailers = Trailer::whereNotNull('general_checkup')->get();

        foreach ($trailers as $trailer) {
            $trailer->after_3_months = date('Y-m-d', strtotime($trailer->general_checkup . ' +3 months'));
            $trailer->after_3_months_before_1_week = date('Y-m-d', strtotime($trailer->after_3_months . ' -1 week'));
        }

        $filteredTrailers = $trailers->filter(function ($trailer) {
            $oneWeekBefore = $trailer->after_3_months_before_1_week;
            $afterTwoMonths = $trailer->after_3_months;
            $today = date('Y-m-d');

            return ($today >= $oneWeekBefore && $today <= $afterTwoMonths) || ($today > $afterTwoMonths);
        });

        return $filteredTrailers;
    }
}
