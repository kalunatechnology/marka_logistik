<table style="border: 1px solid #dddddd;">
    <thead>
        <tr>
            <td class="title" colspan="4" style="border: 1px solid #dddddd;">
                BSP Tracking Pelaporan Driver Report
            </td>
        </tr>
        <tr>
            <td class="title" colspan="4" style="border: 1px solid #dddddd;">
                @if ($start_date != null)
                    {{ $start_date }} - {{ $end_date }}
                @else
                    Semua Data
                @endif

            </td>
        </tr>
    </thead>
</table>
<table style="border: 1px solid #dddddd;">
    <thead>
        <tr>
            <th>No</th>
            <th>Tanggal Pelaporan</th>
            <th>Nomor Pengiriman</th>
            <th>Nama Driver</th>
            <th>Jenis Laporan</th>
            <th>Judul Laporan</th>
            <th>Isi Laporan</th>
            <th>Resolved By</th>
            <th>Resolved Note</th>
            <th>Status</th>

        </tr>
    </thead>
    <tbody>
        {{-- @dd($data) --}}
        @foreach ($data as $dt)
            <tr>
                <th>{{ $loop->iteration }}</th>
                <th>{{ $dt->created_at }}</th>
                <th>{{ $dt->delivery_number ?? 'Tidak Dalam Pengiriman' }}</th>
                <th>{{ $dt->createdBy->name ?? '-' }}</th>
                <th>{{ $dt->type }}</th>
                <th>{{ $dt->title }}</th>
                <th>{{ $dt->note }}</th>
                <th>{{ $dt->resolvedBy->name ?? '-' }}</th>
                <th>{{ $dt->resolve_note }}</th>
                <th>{{ $dt->status }}</th>
            </tr>
        @endforeach
    </tbody>
</table>
