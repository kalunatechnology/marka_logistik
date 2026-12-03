<table style="border: 1px solid black;">
    <thead>
        <tr>
            <td class="title" colspan="4" style="border: 1px solid #dddddd;">
                BSP Tracking Data Pengecekan Armada Gagal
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
            <td>Pengecekan</td>
            <td></td>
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
                        @php
                            $hasFalseAnswer = false;
                        @endphp

                        @foreach ($question->trailerCheckAnswers as $dtc)
                            @if (!$dtc->trailerQuestionChoice->value)
                                @php
                                    $hasFalseAnswer = true;

                                @endphp
                            @endif
                        @endforeach

                        @php
                            if ($hasFalseAnswer == false) {
                                continue;
                            }
                        @endphp


                        <h3>
                            Keberangkatan
                        </h3>

                        <h3>

                            {{ $question->trailerTitleQuestion->name }}
                        </h3>
                        <p> Catatan Temuan : {{ $question->trailerTitleQuestion->note ?? '-' }}</p>
                        @foreach ($question->trailerCheckAnswers as $dtc)
                            @if (!$dtc->trailerQuestionChoice->value)
                                <p><strong> · {{ $dtc->trailerQuestion->question }}</strong></p>
                                @if ($dtc->trailerQuestionChoice->value)
                                    <p style="color: green">{{ $dtc->trailerQuestionChoice->text }}</p>
                                @else
                                    <p style="color: red">{{ $dtc->trailerQuestionChoice->text }}</p>
                                @endif
                            @endif
                        @endforeach
                    @endforeach


                </td>

                @foreach ($delivery->deliveryPools as $deliveryPool)
                    @php
                        $hasFalseAnswer = false;
                    @endphp

                    @if ($deliveryPool->deliveryTrailerCheck != null)
                        @foreach ($deliveryPool->deliveryTrailerCheck->deliveryTrailerCheckQuestions as $question)
                            @foreach ($question->deliveryTrailerCheckAnswer as $dtc)
                                @if (!$dtc->trailerQuestionChoice->value)
                                    @php
                                        $hasFalseAnswer = true;
                                        break 2;
                                    @endphp
                                @endif
                            @endforeach
                        @endforeach
                    @endif

                    {{-- // Jika ada jawaban false, tampilkan data $deliveryPool --}}
                    @if ($hasFalseAnswer)
                        <td>
                            <h3>{{ $deliveryPool->locationPool->name }}</h3>
                            @foreach ($deliveryPool->deliveryTrailerCheck->deliveryTrailerCheckQuestions as $question)
                                <h3>
                                    {{ $question->trailerTitleQuestion->name }}
                                </h3>
                                <p> Catatan Temuan : {{ $question->trailerTitleQuestion->note ?? '-' }}</p>
                                @foreach ($question->deliveryTrailerCheckAnswer as $dtc)
                                    @if (!$dtc->trailerQuestionChoice->value)
                                        <p><strong> · {{ $dtc->trailerQuestion->question }}</strong></p>
                                        @if ($dtc->trailerQuestionChoice->value)
                                            <p style="color: green">{{ $dtc->trailerQuestionChoice->text }}</p>
                                        @else
                                            <p style="color: red">{{ $dtc->trailerQuestionChoice->text }}</p>
                                        @endif
                                    @endif
                                @endforeach
                            @endforeach
                        </td>
                    @endif
                @endforeach

                {{-- @endif --}}
            </tr>
        @endforeach

    </tbody>
</table>
