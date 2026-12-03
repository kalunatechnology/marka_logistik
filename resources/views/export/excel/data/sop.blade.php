<table style="border: 1px solid black;">
    <thead>
        <tr>
            <th class="title" colspan="4" style="border: 1px solid #dddddd;">
                BSP Tracking Data Pengecekan SOP Loading dan Unloading
            </th>
        </tr>
    </thead>
</table>
<table>
    <thead>
        <tr>
            <th>No</th>
            <th>No Pengiriman</th>
            <th>Nama Pengiriman</th>
            <th>Jenis Driver</th>
            <th>Seragam atau Perlengkapan </th>
            <th>Proses Loading atau Unloading</th>
            <th>Komunikatif kepada petugas koordinator area</th>
            <th>Kepedulian quality Unit yang dibawa</th>
            <th>SOP dalam area lingkup tempat Loading dan Unloading</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($data['data'] as $dt)
            {{-- @dd($dt['delivery_number']) --}}
            <tr style="vertical-align: top">
                <td style="vertical-align: top">{{ $loop->iteration }}</td>
                <td style="vertical-align: top">{{ $dt['delivery_number'] }}</td>
                <td style="vertical-align: top">{{ $dt['driver']['name'] }} <br> {{ $dt['assistant']['name'] }}</td>
                <td style="vertical-align: top">{{ $dt['driver']['type'] }} <br> {{ $dt['assistant']['type'] }}</td>
                <td style="vertical-align: top">

                    @if (isset($dt['driver']['loading']['uniform_driver']))
                        <p>Loading {{ $dt['driver']['loading']['location'] }}</p>
                        <p
                            style="{{ $dt['driver']['loading']['uniform_driver']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['loading']['uniform_driver']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['loading']['uniform_driver']['answer'] == false)
                            @foreach ($dt['driver']['loading']['uniform_driver']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif

                    @if (isset($dt['assistant']['loading']['uniform_driver']))
                        <p
                            style="{{ $dt['assistant']['loading']['uniform_driver']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['loading']['uniform_driver']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['loading']['uniform_driver']['answer'] == false)
                            @foreach ($dt['assistant']['loading']['uniform_driver']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading0']['uniform_driver']))
                        <p>Unloading {{ $dt['driver']['unloading0']['location'] }}</p>


                        <p
                            style="{{ $dt['driver']['unloading0']['uniform_driver']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading0']['uniform_driver']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading0']['uniform_driver']['answer'] == false)
                            @foreach ($dt['driver']['unloading0']['uniform_driver']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif
                    @if (isset($dt['assistant']['unloading0']['uniform_driver']))
                        <p
                            style="{{ $dt['assistant']['unloading0']['uniform_driver']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading0']['uniform_driver']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading0']['uniform_driver']['answer'] == false)
                            @foreach ($dt['assistant']['unloading0']['uniform_driver']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading1']['uniform_driver']))
                        <p>Unloading {{ $dt['driver']['unloading1']['location'] }}</p>


                        <p
                            style="{{ $dt['driver']['unloading1']['uniform_driver']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading1']['uniform_driver']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading1']['uniform_driver']['answer'] == false)
                            @foreach ($dt['driver']['unloading1']['uniform_driver']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red"></p>
                    @endif
                    @if (isset($dt['assistant']['unloading1']['uniform_driver']))
                        <p
                            style="{{ $dt['assistant']['unloading1']['uniform_driver']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading1']['uniform_driver']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading1']['uniform_driver']['answer'] == false)
                            @foreach ($dt['assistant']['unloading1']['uniform_driver']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                </td>

                <td style="vertical-align: top">
                    @if (isset($dt['driver']['loading']['process_loading_unloading']))
                        <p>Loading {{ $dt['driver']['loading']['location'] }}</p>
                        <p
                            style="{{ $dt['driver']['loading']['process_loading_unloading']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['loading']['process_loading_unloading']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['loading']['process_loading_unloading']['answer'] == false)
                            @foreach ($dt['driver']['loading']['process_loading_unloading']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif

                    @if (isset($dt['assistant']['loading']['process_loading_unloading']))
                        <p
                            style="{{ $dt['assistant']['loading']['process_loading_unloading']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['loading']['process_loading_unloading']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['loading']['process_loading_unloading']['answer'] == false)
                            @foreach ($dt['assistant']['loading']['process_loading_unloading']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading0']['process_loading_unloading']))
                        <p>Unloading {{ $dt['driver']['unloading0']['location'] }}</p>

                        <p
                            style="{{ $dt['driver']['unloading0']['process_loading_unloading']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading0']['process_loading_unloading']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading0']['process_loading_unloading']['answer'] == false)
                            @foreach ($dt['driver']['unloading0']['process_loading_unloading']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif
                    @if (isset($dt['assistant']['unloading0']['process_loading_unloading']))
                        <p
                            style="{{ $dt['assistant']['unloading0']['process_loading_unloading']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading0']['process_loading_unloading']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading0']['process_loading_unloading']['answer'] == false)
                            @foreach ($dt['assistant']['unloading0']['process_loading_unloading']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading1']['process_loading_unloading']))
                        <p>Unloading {{ $dt['driver']['unloading1']['location'] }}</p>
                        <p
                            style="{{ $dt['driver']['unloading1']['process_loading_unloading']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading1']['process_loading_unloading']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading1']['process_loading_unloading']['answer'] == false)
                            @foreach ($dt['driver']['unloading1']['process_loading_unloading']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red"></p>
                    @endif
                    @if (isset($dt['assistant']['unloading1']['process_loading_unloading']))
                        <p
                            style="{{ $dt['assistant']['unloading1']['process_loading_unloading']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading1']['process_loading_unloading']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading1']['process_loading_unloading']['answer'] == false)
                            @foreach ($dt['assistant']['unloading1']['process_loading_unloading']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                </td>

                <td style="vertical-align: top">
                    @if (isset($dt['driver']['loading']['comuniation_with_operator']))
                        <p>Loading {{ $dt['driver']['loading']['location'] }}</p>
                        <p
                            style="{{ $dt['driver']['loading']['comuniation_with_operator']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['loading']['comuniation_with_operator']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['loading']['comuniation_with_operator']['answer'] == false)
                            @foreach ($dt['driver']['loading']['comuniation_with_operator']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif

                    @if (isset($dt['assistant']['loading']['comuniation_with_operator']))
                        <p
                            style="{{ $dt['assistant']['loading']['comuniation_with_operator']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['loading']['comuniation_with_operator']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['loading']['comuniation_with_operator']['answer'] == false)
                            @foreach ($dt['assistant']['loading']['comuniation_with_operator']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading0']['comuniation_with_operator']))
                        <p>Unloading {{ $dt['driver']['unloading0']['location'] }}</p>

                        <p
                            style="{{ $dt['driver']['unloading0']['comuniation_with_operator']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading0']['comuniation_with_operator']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading0']['comuniation_with_operator']['answer'] == false)
                            @foreach ($dt['driver']['unloading0']['comuniation_with_operator']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif
                    @if (isset($dt['assistant']['unloading0']['comuniation_with_operator']))
                        <p
                            style="{{ $dt['assistant']['unloading0']['comuniation_with_operator']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading0']['comuniation_with_operator']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading0']['comuniation_with_operator']['answer'] == false)
                            @foreach ($dt['assistant']['unloading0']['comuniation_with_operator']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading1']['comuniation_with_operator']))
                        <p>Unloading {{ $dt['driver']['unloading1']['location'] }}</p>
                        <p
                            style="{{ $dt['driver']['unloading1']['comuniation_with_operator']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading1']['comuniation_with_operator']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading1']['comuniation_with_operator']['answer'] == false)
                            @foreach ($dt['driver']['unloading1']['comuniation_with_operator']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red"></p>
                    @endif
                    @if (isset($dt['assistant']['unloading1']['comuniation_with_operator']))
                        <p
                            style="{{ $dt['assistant']['unloading1']['comuniation_with_operator']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading1']['comuniation_with_operator']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading1']['comuniation_with_operator']['answer'] == false)
                            @foreach ($dt['assistant']['unloading1']['comuniation_with_operator']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                </td>


                <td style="vertical-align: top">
                    @if (isset($dt['driver']['loading']['sop_in_loading_unloading_area']))
                        <p>Loading {{ $dt['driver']['loading']['location'] }}</p>
                        <p
                            style="{{ $dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['driver']['loading']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif

                    @if (isset($dt['assistant']['loading']['sop_in_loading_unloading_area']))
                        <p
                            style="{{ $dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['assistant']['loading']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading0']['sop_in_loading_unloading_area']))
                        <p>Unloading {{ $dt['driver']['unloading0']['location'] }}</p>

                        <p
                            style="{{ $dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['driver']['unloading0']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif
                    @if (isset($dt['assistant']['unloading0']['sop_in_loading_unloading_area']))
                        <p
                            style="{{ $dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading1']['sop_in_loading_unloading_area']))
                        <p>Unloading {{ $dt['driver']['unloading1']['location'] }}</p>
                        <p
                            style="{{ $dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['driver']['unloading1']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red"></p>
                    @endif
                    @if (isset($dt['assistant']['unloading1']['sop_in_loading_unloading_area']))
                        <p
                            style="{{ $dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                </td>


                <td style="vertical-align: top">
                    @if (isset($dt['driver']['loading']['sop_in_loading_unloading_area']))
                        <p>Loading {{ $dt['driver']['loading']['location'] }}</p>
                        <p
                            style="{{ $dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['loading']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['driver']['loading']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif

                    @if (isset($dt['assistant']['loading']['sop_in_loading_unloading_area']))
                        <p
                            style="{{ $dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['loading']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['assistant']['loading']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading0']['sop_in_loading_unloading_area']))
                        <p>Unloading {{ $dt['driver']['unloading0']['location'] }}</p>

                        <p
                            style="{{ $dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading0']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['driver']['unloading0']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red">Belum diisi</p>
                    @endif
                    @if (isset($dt['assistant']['unloading0']['sop_in_loading_unloading_area']))
                        <p
                            style="{{ $dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['assistant']['unloading0']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                    <br>
                    @if (isset($dt['driver']['unloading1']['sop_in_loading_unloading_area']))
                        <p>Unloading {{ $dt['driver']['unloading1']['location'] }}</p>
                        <p
                            style="{{ $dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Driver :
                            {{ $dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['driver']['unloading1']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['driver']['unloading1']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @else
                        <p style="color: red"></p>
                    @endif
                    @if (isset($dt['assistant']['unloading1']['sop_in_loading_unloading_area']))
                        <p
                            style="{{ $dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] == true ? 'color:green' : 'color:red' }}">
                            Asisten :
                            {{ $dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] == true ? 'Good' : 'Not Good' }}
                        </p>
                        @if ($dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answer'] == false)
                            @foreach ($dt['assistant']['unloading1']['sop_in_loading_unloading_area']['answerFalseValue'] as $key => $item)
                                <p> • {{ $item }}</p>
                            @endforeach
                        @endif
                    @endif
                </td>
            </tr>
        @endforeach

    </tbody>
</table>
