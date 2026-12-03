<table style="border: 1px solid black;">
    <thead>
        <tr>
            <th class="title" colspan="14" style="border: 1px solid #dddddd;">
                BSP Tracking Data Pengecekan SOP Loading dan Unloading
            </th>
        </tr>
    </thead>
</table>
<table>
    <thead>
        <tr>
            <th rowspan="2" style="vertical-align: middle; text-align: center; border: 1px solid #000;">No</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center; border: 1px solid #000;">No Pengiriman
            </th>
            <th rowspan="2" style="vertical-align: middle; text-align: center; border: 1px solid #000;">Tipe Proses
            </th>
            <th rowspan="2" style="vertical-align: middle; text-align: center; border: 1px solid #000;">Lokasi</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center; border: 1px solid #000;">Nama</th>
            <th rowspan="2" style="vertical-align: middle; text-align: center; border: 1px solid #000;">Jenis</th>
            <th colspan="2" style="text-align: center; border: 1px solid #000;">Seragam/Perlengkapan</th>
            <th colspan="2" style="text-align: center; border: 1px solid #000;">Proses Loading/Unloading</th>
            <th colspan="2" style="text-align: center; border: 1px solid #000;">Komunikasi dengan Operator</th>
            <th colspan="2" style="text-align: center; border: 1px solid #000;">Kepedulian Quality Unit</th>
            <th colspan="2" style="text-align: center; border: 1px solid #000;">SOP Area Loading/Unloading</th>
        </tr>
        <tr>
            <th style="text-align: center; border: 1px solid #000;">Status</th>
            <th style="text-align: center; border: 1px solid #000;">Keterangan</th>
            <th style="text-align: center; border: 1px solid #000;">Status</th>
            <th style="text-align: center; border: 1px solid #000;">Keterangan</th>
            <th style="text-align: center; border: 1px solid #000;">Status</th>
            <th style="text-align: center; border: 1px solid #000;">Keterangan</th>
            <th style="text-align: center; border: 1px solid #000;">Status</th>
            <th style="text-align: center; border: 1px solid #000;">Keterangan</th>
            <th style="text-align: center; border: 1px solid #000;">Status</th>
            <th style="text-align: center; border: 1px solid #000;">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        @php
            $rowNumber = 1;
        @endphp
        @foreach ($data['data'] as $dt)
            {{-- Loading - Driver --}}
            @if (isset($dt['driver']['loading']))
                <tr>
                    <td style="text-align: center; border: 1px solid #ddd;">{{ $rowNumber++ }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['delivery_number'] }}</td>
                    <td style="border: 1px solid #ddd;">Loading</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['driver']['loading']['location'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['driver']['name'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['driver']['type'] ?? '-' }}</td>

                    {{-- Uniform Driver --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['loading']['uniform_driver']) ? ($dt['driver']['loading']['uniform_driver']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['loading']['uniform_driver']) ? ($dt['driver']['loading']['uniform_driver']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['loading']['uniform_driver']) && $dt['driver']['loading']['uniform_driver']['answer'] == false)
                            {{ implode(', ', $dt['driver']['loading']['uniform_driver']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Process Loading Unloading --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['loading']['process_loading_unloading']) ? ($dt['driver']['loading']['process_loading_unloading']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['loading']['process_loading_unloading']) ? ($dt['driver']['loading']['process_loading_unloading']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['loading']['process_loading_unloading']) &&
                                $dt['driver']['loading']['process_loading_unloading']['answer'] == false)
                            {{ implode(', ', $dt['driver']['loading']['process_loading_unloading']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Communication with Operator --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['loading']['comuniation_with_operator']) ? ($dt['driver']['loading']['comuniation_with_operator']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['loading']['comuniation_with_operator']) ? ($dt['driver']['loading']['comuniation_with_operator']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['loading']['comuniation_with_operator']) &&
                                $dt['driver']['loading']['comuniation_with_operator']['answer'] == false)
                            {{ implode(', ', $dt['driver']['loading']['comuniation_with_operator']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Quality Unit Care (using same as sop_in_loading_unloading_area as per original template) --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['loading']['sop_in_loading_unloading_area']) ? ($dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['loading']['sop_in_loading_unloading_area']) ? ($dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['loading']['sop_in_loading_unloading_area']) &&
                                $dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['driver']['loading']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- SOP in Loading Unloading Area --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['loading']['sop_in_loading_unloading_area']) ? ($dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['loading']['sop_in_loading_unloading_area']) ? ($dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['loading']['sop_in_loading_unloading_area']) &&
                                $dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['driver']['loading']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endif

            {{-- Loading - Assistant --}}
            @if (isset($dt['assistant']['loading']))
                <tr>
                    <td style="text-align: center; border: 1px solid #ddd;">{{ $rowNumber++ }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['delivery_number'] }}</td>
                    <td style="border: 1px solid #ddd;">Loading</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['assistant']['loading']['location'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['assistant']['name'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['assistant']['type'] ?? '-' }}</td>

                    {{-- Uniform Driver --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['loading']['uniform_driver']) ? ($dt['assistant']['loading']['uniform_driver']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['loading']['uniform_driver']) ? ($dt['assistant']['loading']['uniform_driver']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['loading']['uniform_driver']) &&
                                $dt['assistant']['loading']['uniform_driver']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['loading']['uniform_driver']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Process Loading Unloading --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['loading']['process_loading_unloading']) ? ($dt['assistant']['loading']['process_loading_unloading']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['loading']['process_loading_unloading']) ? ($dt['assistant']['loading']['process_loading_unloading']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['loading']['process_loading_unloading']) &&
                                $dt['assistant']['loading']['process_loading_unloading']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['loading']['process_loading_unloading']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Communication with Operator --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['loading']['comuniation_with_operator']) ? ($dt['assistant']['loading']['comuniation_with_operator']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['loading']['comuniation_with_operator']) ? ($dt['assistant']['loading']['comuniation_with_operator']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['loading']['comuniation_with_operator']) &&
                                $dt['assistant']['loading']['comuniation_with_operator']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['loading']['comuniation_with_operator']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Quality Unit Care --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['loading']['sop_in_loading_unloading_area']) ? ($dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['loading']['sop_in_loading_unloading_area']) ? ($dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['loading']['sop_in_loading_unloading_area']) &&
                                $dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['loading']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- SOP in Loading Unloading Area --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['loading']['sop_in_loading_unloading_area']) ? ($dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['loading']['sop_in_loading_unloading_area']) ? ($dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['loading']['sop_in_loading_unloading_area']) &&
                                $dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['loading']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endif

            {{-- Unloading 0 - Driver --}}
            @if (isset($dt['driver']['unloading0']))
                <tr>
                    <td style="text-align: center; border: 1px solid #ddd;">{{ $rowNumber++ }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['delivery_number'] }}</td>
                    <td style="border: 1px solid #ddd;">Unloading</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['driver']['unloading0']['location'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['driver']['name'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['driver']['type'] ?? '-' }}</td>

                    {{-- Uniform Driver --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading0']['uniform_driver']) ? ($dt['driver']['unloading0']['uniform_driver']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading0']['uniform_driver']) ? ($dt['driver']['unloading0']['uniform_driver']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading0']['uniform_driver']) &&
                                $dt['driver']['unloading0']['uniform_driver']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading0']['uniform_driver']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Process Loading Unloading --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading0']['process_loading_unloading']) ? ($dt['driver']['unloading0']['process_loading_unloading']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading0']['process_loading_unloading']) ? ($dt['driver']['unloading0']['process_loading_unloading']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading0']['process_loading_unloading']) &&
                                $dt['driver']['unloading0']['process_loading_unloading']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading0']['process_loading_unloading']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Communication with Operator --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading0']['comuniation_with_operator']) ? ($dt['driver']['unloading0']['comuniation_with_operator']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading0']['comuniation_with_operator']) ? ($dt['driver']['unloading0']['comuniation_with_operator']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading0']['comuniation_with_operator']) &&
                                $dt['driver']['unloading0']['comuniation_with_operator']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading0']['comuniation_with_operator']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Quality Unit Care --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading0']['sop_in_loading_unloading_area']) ? ($dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading0']['sop_in_loading_unloading_area']) ? ($dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading0']['sop_in_loading_unloading_area']) &&
                                $dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading0']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- SOP in Loading Unloading Area --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading0']['sop_in_loading_unloading_area']) ? ($dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading0']['sop_in_loading_unloading_area']) ? ($dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading0']['sop_in_loading_unloading_area']) &&
                                $dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading0']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endif

            {{-- Unloading 0 - Assistant --}}
            @if (isset($dt['assistant']['unloading0']))
                <tr>
                    <td style="text-align: center; border: 1px solid #ddd;">{{ $rowNumber++ }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['delivery_number'] }}</td>
                    <td style="border: 1px solid #ddd;">Unloading</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['assistant']['unloading0']['location'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['assistant']['name'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['assistant']['type'] ?? '-' }}</td>

                    {{-- Uniform Driver --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading0']['uniform_driver']) ? ($dt['assistant']['unloading0']['uniform_driver']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading0']['uniform_driver']) ? ($dt['assistant']['unloading0']['uniform_driver']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading0']['uniform_driver']) &&
                                $dt['assistant']['unloading0']['uniform_driver']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading0']['uniform_driver']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Process Loading Unloading --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading0']['process_loading_unloading']) ? ($dt['assistant']['unloading0']['process_loading_unloading']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading0']['process_loading_unloading']) ? ($dt['assistant']['unloading0']['process_loading_unloading']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading0']['process_loading_unloading']) &&
                                $dt['assistant']['unloading0']['process_loading_unloading']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading0']['process_loading_unloading']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Communication with Operator --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading0']['comuniation_with_operator']) ? ($dt['assistant']['unloading0']['comuniation_with_operator']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading0']['comuniation_with_operator']) ? ($dt['assistant']['unloading0']['comuniation_with_operator']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading0']['comuniation_with_operator']) &&
                                $dt['assistant']['unloading0']['comuniation_with_operator']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading0']['comuniation_with_operator']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Quality Unit Care --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading0']['sop_in_loading_unloading_area']) ? ($dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading0']['sop_in_loading_unloading_area']) ? ($dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading0']['sop_in_loading_unloading_area']) &&
                                $dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- SOP in Loading Unloading Area --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading0']['sop_in_loading_unloading_area']) ? ($dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading0']['sop_in_loading_unloading_area']) ? ($dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : 'Belum diisi' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading0']['sop_in_loading_unloading_area']) &&
                                $dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endif

            {{-- Unloading 1 - Driver --}}
            @if (isset($dt['driver']['unloading1']))
                <tr>
                    <td style="text-align: center; border: 1px solid #ddd;">{{ $rowNumber++ }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['delivery_number'] }}</td>
                    <td style="border: 1px solid #ddd;">Unloading</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['driver']['unloading1']['location'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['driver']['name'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['driver']['type'] ?? '-' }}</td>

                    {{-- Uniform Driver --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading1']['uniform_driver']) ? ($dt['driver']['unloading1']['uniform_driver']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading1']['uniform_driver']) ? ($dt['driver']['unloading1']['uniform_driver']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading1']['uniform_driver']) &&
                                $dt['driver']['unloading1']['uniform_driver']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading1']['uniform_driver']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Process Loading Unloading --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading1']['process_loading_unloading']) ? ($dt['driver']['unloading1']['process_loading_unloading']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading1']['process_loading_unloading']) ? ($dt['driver']['unloading1']['process_loading_unloading']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading1']['process_loading_unloading']) &&
                                $dt['driver']['unloading1']['process_loading_unloading']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading1']['process_loading_unloading']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Communication with Operator --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading1']['comuniation_with_operator']) ? ($dt['driver']['unloading1']['comuniation_with_operator']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading1']['comuniation_with_operator']) ? ($dt['driver']['unloading1']['comuniation_with_operator']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading1']['comuniation_with_operator']) &&
                                $dt['driver']['unloading1']['comuniation_with_operator']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading1']['comuniation_with_operator']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Quality Unit Care --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading1']['sop_in_loading_unloading_area']) ? ($dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading1']['sop_in_loading_unloading_area']) ? ($dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading1']['sop_in_loading_unloading_area']) &&
                                $dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading1']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- SOP in Loading Unloading Area --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['driver']['unloading1']['sop_in_loading_unloading_area']) ? ($dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['driver']['unloading1']['sop_in_loading_unloading_area']) ? ($dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['driver']['unloading1']['sop_in_loading_unloading_area']) &&
                                $dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['driver']['unloading1']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endif

            {{-- Unloading 1 - Assistant --}}
            @if (isset($dt['assistant']['unloading1']))
                <tr>
                    <td style="text-align: center; border: 1px solid #ddd;">{{ $rowNumber++ }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['delivery_number'] }}</td>
                    <td style="border: 1px solid #ddd;">Unloading</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['assistant']['unloading1']['location'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['assistant']['name'] ?? '-' }}</td>
                    <td style="border: 1px solid #ddd;">{{ $dt['assistant']['type'] ?? '-' }}</td>

                    {{-- Uniform Driver --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading1']['uniform_driver']) ? ($dt['assistant']['unloading1']['uniform_driver']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading1']['uniform_driver']) ? ($dt['assistant']['unloading1']['uniform_driver']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading1']['uniform_driver']) &&
                                $dt['assistant']['unloading1']['uniform_driver']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading1']['uniform_driver']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Process Loading Unloading --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading1']['process_loading_unloading']) ? ($dt['assistant']['unloading1']['process_loading_unloading']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading1']['process_loading_unloading']) ? ($dt['assistant']['unloading1']['process_loading_unloading']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading1']['process_loading_unloading']) &&
                                $dt['assistant']['unloading1']['process_loading_unloading']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading1']['process_loading_unloading']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Communication with Operator --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading1']['comuniation_with_operator']) ? ($dt['assistant']['unloading1']['comuniation_with_operator']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading1']['comuniation_with_operator']) ? ($dt['assistant']['unloading1']['comuniation_with_operator']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading1']['comuniation_with_operator']) &&
                                $dt['assistant']['unloading1']['comuniation_with_operator']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading1']['comuniation_with_operator']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- Quality Unit Care --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading1']['sop_in_loading_unloading_area']) ? ($dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading1']['sop_in_loading_unloading_area']) ? ($dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading1']['sop_in_loading_unloading_area']) &&
                                $dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>

                    {{-- SOP in Loading Unloading Area --}}
                    <td
                        style="text-align: center; border: 1px solid #ddd; {{ isset($dt['assistant']['unloading1']['sop_in_loading_unloading_area']) ? ($dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] ? 'background-color: #d4edda;' : 'background-color: #f8d7da;') : 'background-color: #fff3cd;' }}">
                        {{ isset($dt['assistant']['unloading1']['sop_in_loading_unloading_area']) ? ($dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] ? 'Good' : 'Not Good') : '-' }}
                    </td>
                    <td style="border: 1px solid #ddd;">
                        @if (isset($dt['assistant']['unloading1']['sop_in_loading_unloading_area']) &&
                                $dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] == false)
                            {{ implode(', ', $dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answerFalseValue']) }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endif
        @endforeach
    </tbody>
</table>
