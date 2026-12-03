{{-- <table style="border: 1px solid #dddddd;">
    <thead>
        <tr>
            <td class="title" colspan="4" style="border: 1px solid #dddddd;">
                BSP Tracking Data Delivery Driver Check
            </td>
        </tr>
        <tr>
            <td>
                @if ($filter['end_delivery_date'] != null)
                    Pengiriman Pada Tanggal : {{ $filter['start_delivery_date'] }} - {{ $filter['end_delivery_date'] }}
                @else
                    Semua Pengiriman
                @endif
            </td>

        </tr>
        <tr>
            <td>
                @if ($filter['end_created_at'] != null)
                    Pengecekan Kesehatan dan APD Pada Tanggal : {{ $filter['start_created_at'] }} -
                    {{ $filter['end_created_at'] }}
                @else
                    Semua Pengecekan Kesehatan dan APD
                @endif
            </td>

        </tr>
    </thead>
</table>
<table style="border: 1px solid #dddddd;">
    <thead>
        <tr>
            <th>No</th>
            <th>Nomor Pengiriman</th>
            <th>Tanggal Pengiriman</th>
            <th>Nama</th>
            <th>Status Driver</th>
            <th>Waktu Pengecekan</th>
            <th>Temperatur Suhu</th>
            <th>Tekanan Darah</th>
            <th>Kadar Alkohol</th>
            <th>Ready2Drive</th>
            <th>Status Kesehatan</th>
            <th>Seragam</th>
            <th>Sarung Tangan</th>
            <th>Helm</th>
            <th>Sepatu</th>
            <th>Status APD</th>

        </tr>
    </thead>

    <tbody>
        @foreach ($data as $dt)
            <tr>
                <th>{{ $loop->iteration }}</th>
                <th>{{ $dt->is_assistant == 1 ? $dt->logDeliveryAssistant?->delivery?->delivery_number : $dt->logDeliveryDriver?->delivery?->delivery_number }}
                </th>

                <th>
                    {{ $dt->is_assistant == 1
                        ? \Carbon\Carbon::parse($dt->logDeliveryAssistant?->delivery?->delivery_date)->format('Y-m-d H:i')
                        : \Carbon\Carbon::parse($dt->logDeliveryDriver?->delivery?->delivery_date)->format('Y-m-d H:i') }}
                </th>
                <th>{{ $dt->driver['name'] }}</th>
                <th>{{ $dt->is_assistant == 1 ? 'Asisten Driver' : 'Driver' }}</th>
                <th>{{ $dt->created_at }}</th>
                <th>{{ $dt->temperature }}° C</th>
                <th>{{ $dt->blood_pressure_sistolik }} / {{ $dt->blood_pressure_diastolik }}</th>
                <th>{{ $dt->alcohol }}</th>
                <th>{{ $dt->responsibility }}</th>
                <th>{{ $dt->status_health == 1 ? 'Good' : 'Not Good' }}</th>
                <th>{{ $dt->uniform == 1 ? 'Good' : 'Not Good' }}</th>
                <th>{{ $dt->glove == 1 ? 'Good' : 'Not Good' }}</th>
                <th>{{ $dt->helm == 1 ? 'Good' : 'Not Good' }}</th>
                <th>{{ $dt->shoes == 1 ? 'Good' : 'Not Good' }}</th>
                <th>{{ $dt->status_apd == 1 ? 'Good' : 'Not Good' }}</th>
            </tr>
        @endforeach
    </tbody>
</table> --}}

<table>
    <tr>
        <td>Testing</td>
    </tr>
</table>
