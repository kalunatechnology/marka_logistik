<table style="border: 1px solid black;">
    <thead>
        <tr>
            <td class="title" colspan="4" style="border: 1px solid #dddddd;">
                BSP Tracking Data Pengecekan Armada Keberangkatan dan Kepulangan
            </td>
        </tr>
    </thead>
</table>
<table>
    <thead>
        <tr>
            <td>No</td>
            <td>No Pengiriman</td>
            <td>Tanggal Pengiriman</td>
            <td>No Polisi</td>
            <td>Tipe Trailer</td>
            <td>Driver</td>
            <td>Asisten Driver</td>
            <td>Pengecekan Keberangkatan</td>
            <td>Pengecekan Kepulangan</td>
        </tr>
    </thead>
    <tbody>
        @foreach ($deliveries as $delivery)
            <tr style="vertical-align: top">
                <td>{{ $loop->iteration }}</td>
                <td>{{ $delivery->delivery_number }}</td>
                <td>{{ Carbon\Carbon::parse($delivery->delivery_date)->format('Y-m-d H:i') }}</td>
                <td>{{ $delivery->trailer->plate_number }}</td>
                <td>{{ $delivery->trailer->type }}</td>
                <td>{{ $delivery->driver->name }}</td>
                <td>{{ $delivery->assistantDriver->name }}</td>
                <td>
                    @php
                        $logTrailerCheck = $delivery->logTrailerCheck;
                    @endphp
                    @foreach ($logTrailerCheck->trailerCheckQuestions as $question)
                        <h3>
                            {{ $question->trailerTitleQuestion->name }}
                        </h3>
                        <p> Catatan Temuan : {{ $question->trailerTitleQuestion->note ?? '-' }}</p>
                        @foreach ($question->trailerCheckAnswers as $dtc)
                            <p><strong> · {{ $dtc->trailerQuestion->question }}</strong></p>
                            @if ($dtc->trailerQuestionChoice->value)
                                <p style="color: green">{{ $dtc->trailerQuestionChoice->text }}</p>
                            @else
                                <p style="color: red">{{ $dtc->trailerQuestionChoice->text }}</p>
                            @endif
                        @endforeach
                    @endforeach
                </td>
                <td>
                    @php
                        $pool_type = 'pulang';
                        $poolKepulangan = $delivery->deliveryPools()->where('pool_type', $pool_type)->first();
                        $deliveryTrailerCheck = $poolKepulangan->deliveryTrailerCheck ?? null;
                    @endphp
                    @if ($deliveryTrailerCheck == null)
                        Pengiriman sedang dalam perjalanan
                    @else
                        @foreach ($deliveryTrailerCheck->deliveryTrailerCheckQuestions as $question)
                            <h3>
                                {{ $question->trailerTitleQuestion->name }}
                            </h3>
                            <p> Catatan Temuan : {{ $question->trailerTitleQuestion->note ?? '-' }}</p>
                            @foreach ($question->deliveryTrailerCheckAnswer as $dtc)
                                <p><strong> · {{ $dtc->trailerQuestion->question }}</strong></p>
                                @if ($dtc->trailerQuestionChoice->value)
                                    <p style="color:    green">{{ $dtc->trailerQuestionChoice->text }}</p>
                                @else
                                    <p style="color: red">{{ $dtc->trailerQuestionChoice->text }}</p>
                                @endif
                            @endforeach
                        @endforeach
                    @endif
                </td>
            </tr>
        @endforeach

    </tbody>
</table>
