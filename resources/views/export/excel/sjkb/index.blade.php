<table style="width: 100%; border-collapse: collapse;">
    <thead>
        <tr>
            <td colspan="4" style="font-weight: bold; text-align: center; border: 1px solid black; padding: 8px;">
                BSP Tracking SJKB Unit Report
            </td>
        </tr>
    </thead>
</table>

<table style="width: 100%; border-collapse: collapse;">
    <thead>
        <tr>
            <td rowspan="2" style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">
                No</td>
            <td rowspan="2" style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">
                No Pengiriman</td>
            <td rowspan="2" style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">
                No SJKB</td>

            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Status
                Pengiriman</td>
            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Status
                Unloading</td>
            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Tujuan
                Loading</td>

            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">PIC
                Loading</td>
            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Tujuan
                Unloading</td>

            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">PIC
                Unloading</td>

            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Waktu
                Pengiriman</td>
            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Waktu Loading
            </td>
            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Waktu
                Unloading</td>
            <td colspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Armada</td>
            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Driver</td>
            <td rowspan="2"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Asisten
                Driver</td>
            <td colspan="6"
                style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Car Unit</td>
        </tr>
        <tr>
            <td style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Nomor Polisi
            </td>
            <td style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Tipe</td>
            <td style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Nomor Rangka
            </td>
            <td style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Merk</td>
            <td style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Jenis</td>
            <td style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Tipe</td>
            <td style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Warna</td>
            <td style="border: 1px solid black; padding: 8px; text-align: center; vertical-align: middle;">Posisi Unit
            </td>
        </tr>
    </thead>
    <tbody>
        @foreach ($loadingDetails as $data)
            @php
                $carUnits = $data->carUnits;
                $firstCarUnit = $carUnits->first();
                $otherCarUnit = $carUnits->slice(1);
                $countCarUnit = $carUnits->count();
            @endphp
            <tr>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $loop->iteration }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->loading->delivery->delivery_number }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->travel_letter_number }}</td>


                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->loading->delivery->status }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->unloading ? 'completed' : 'not completed' }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->loading->delivery?->destinationLoading?->name }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->loading->coordinator->name }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->destinationUnloading?->locationPool?->name }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->unloading ? $data->unloading?->coordinator?->name : '-' }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ Carbon\Carbon::parse($data->loading->delivery->delivery_date)->format('d F Y H:i') }}
                </td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ isset($data->loading) && $data->loading->loading_in != null ? Carbon\Carbon::parse($data->loading->loading_in)->format('d F Y H:i') : null }}
                </td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->unloading ? Carbon\Carbon::parse($data->unloading?->unloading_in)->format('d F Y H:i') : '-' }}
                </td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->loading->delivery->trailer->plate_number }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->loading->delivery->trailer->type }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->loading->delivery->driver->name }}</td>
                <td rowspan="{{ $countCarUnit }}" style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $data->loading->delivery->assistantDriver->name }}</td>
                <td style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $firstCarUnit->chassis_number }}</td>
                <td style="border: 1px solid black; padding: 8px; text-align: left;">{{ $firstCarUnit->car->merk }}
                </td>
                <td style="border: 1px solid black; padding: 8px; text-align: left;">{{ $firstCarUnit->car->name }}
                </td>
                <td style="border: 1px solid black; padding: 8px; text-align: left;">{{ $firstCarUnit->carType->type }}
                </td>
                <td style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $firstCarUnit->carColor->color }}</td>
                <td style="border: 1px solid black; padding: 8px; text-align: left;">
                    {{ $firstCarUnit->unit_position }}</td>
            </tr>
            @foreach ($otherCarUnit as $carUnit)
                <tr>
                    <td style="border: 1px solid black; padding: 8px; text-align: left;">{{ $carUnit->chassis_number }}
                    </td>
                    <td style="border: 1px solid black; padding: 8px; text-align: left;">{{ $carUnit->car->merk }}</td>
                    <td style="border: 1px solid black; padding: 8px; text-align: left;">{{ $carUnit->car->name }}</td>
                    <td style="border: 1px solid black; padding: 8px; text-align: left;">{{ $carUnit->carType->type }}
                    </td>
                    <td style="border: 1px solid black; padding: 8px; text-align: left;">
                        {{ $carUnit->carColor->color }}</td>
                    <td style="border: 1px solid black; padding: 8px; text-align: left;">
                        {{ $carUnit->unit_position }}</td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>
