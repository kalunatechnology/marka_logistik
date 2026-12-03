<table style="border: 1px solid #dddddd;">
    <thead>
        <tr>
            <td class="title" colspan="4" style="border: 1px solid #dddddd;">
                BSP Tracking Daily CC Readiness Report
            </td>
        </tr>
        <tr>
            <td class="title" colspan="4" style="border: 1px solid #dddddd;">
                Bulan {{ $month }} Tahun {{ $year }}
            </td>
        </tr>
        <tr>
            <td style="border: 1px solid #dddddd;">O</td>
            <td style="border: 1px solid #dddddd;">Ready</td>
        </tr>
        @foreach ($ccReadiness as $ccReadi)
            <tr>
                <td style="border: 1px solid #dddddd;">
                    {{ $ccReadi->code }}
                </td>
                <td style="border: 1px solid #dddddd;">
                    {{ $ccReadi->field_name }}
                </td>
            </tr>
        @endforeach
    </thead>
</table>
<table style="border: 1px solid #dddddd;">
    <thead>
        <tr>
            @foreach ($data['head'] as $dt)
                <th style="border: 1px solid #dddddd;">{{ $dt }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        <tr>
            <td style="border: 1px solid #dddddd;">Presentase</td>
            @foreach ($data['count'] as $count)
                <td style="border: 1px solid #dddddd;">{{ $count }} %</td>
            @endforeach
        </tr>
        @foreach ($data['final'] as $final)
            <tr>
                <td style="border: 1px solid #dddddd;">{{ $final['name'] }}</td>
                @foreach ($final['date'] as $date)
                    <td style="border: 1px solid #dddddd;">{{ $date }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

<table style="border: 1px solid #dddddd;">
    <thead>
        <tr>
            <th>Recap Daily CC Readiness</th>
        </tr>
        <tr>
            @foreach ($data['head'] as $dt)
                <th style="border: 1px solid #dddddd;">{{ $dt }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($data['readinessCount'] as $index => $qr)
            <tr>
                <td class="w-56 px-4 font-bold capitalize bg-white whitespace-nowrap fixed-left"> {{ $index }}
                </td>
                @foreach ($qr as $index2 => $report)
                    <td class="w-56 h-16 px-4 bg-white whitespace-nowrap"> {{ $report }} </td>
                @endforeach
            </tr>
        @endforeach

    </tbody>
</table>
