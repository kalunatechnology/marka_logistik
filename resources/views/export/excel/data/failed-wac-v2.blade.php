<table style="border: 1px solid black;">
    <thead>
        <tr>
            <th class="title" colspan="10" style="border: 1px solid #dddddd;">
                BSP Tracking Data Pengecekan Armada Gagal
            </th>
        </tr>
    </thead>
</table>
<table>
    <thead>
        <tr>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">No</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">No Pengiriman</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">Tanggal Pengiriman</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">No Polisi</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">Tipe Trailer</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">Driver</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">Asisten Driver</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">Lokasi Pengecekan</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">Kategori</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">Pertanyaan</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">Jawaban</th>
            <th style="vertical-align: middle; text-align: center; border: 1px solid #000;">Catatan Temuan</th>
        </tr>
    </thead>
    <tbody>
        @php
            $rowNumber = 1;
        @endphp

        @foreach ($deliveries as $delivery)
            @php
                $logTrailerCheck = $delivery->logTrailerCheck;
                $hasKeberangkatanIssue = false;
            @endphp

            {{-- Check Pengecekan Keberangkatan --}}
            @if ($logTrailerCheck && $logTrailerCheck->trailerCheckQuestions)
                @foreach ($logTrailerCheck->trailerCheckQuestions as $question)
                    @php
                        $questionHasFalseAnswer = false;
                        $falseAnswers = [];
                    @endphp

                    @foreach ($question->trailerCheckAnswers as $dtc)
                        @if (!$dtc->trailerQuestionChoice->value)
                            @php
                                $questionHasFalseAnswer = true;
                                $falseAnswers[] = [
                                    'question' => $dtc->trailerQuestion->question,
                                    'answer' => $dtc->trailerQuestionChoice->text,
                                ];
                            @endphp
                        @endif
                    @endforeach

                    @if ($questionHasFalseAnswer)
                        @php
                            $hasKeberangkatanIssue = true;
                        @endphp

                        @foreach ($falseAnswers as $falseAnswer)
                            <tr>
                                <td style="text-align: center; border: 1px solid #ddd;">{{ $rowNumber++ }}</td>
                                <td style="border: 1px solid #ddd;">{{ $delivery->delivery_number }}</td>
                                <td style="border: 1px solid #ddd;">
                                    {{ Carbon\Carbon::parse($delivery->delivery_date)->format('Y-m-d H:i') }}</td>
                                <td style="border: 1px solid #ddd;">{{ $delivery->trailer->plate_number }}</td>
                                <td style="border: 1px solid #ddd;">{{ $delivery->trailer->type }}</td>
                                <td style="border: 1px solid #ddd;">{{ $delivery->driver->name }}</td>
                                <td style="border: 1px solid #ddd;">{{ $delivery->assistantDriver->name }}</td>
                                <td style="border: 1px solid #ddd;">Keberangkatan</td>
                                <td style="border: 1px solid #ddd;">{{ $question->trailerTitleQuestion->name }}</td>
                                <td style="border: 1px solid #ddd;">{{ $falseAnswer['question'] }}</td>
                                <td style="border: 1px solid #ddd; background-color: #f8d7da; color: #721c24;">
                                    {{ $falseAnswer['answer'] }}</td>
                                <td style="border: 1px solid #ddd;">{{ $question->trailerTitleQuestion->note ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    @endif
                @endforeach
            @endif

            {{-- Check Pengecekan di Setiap Delivery Pool --}}
            @foreach ($delivery->deliveryPools as $deliveryPool)
                @if ($deliveryPool->deliveryTrailerCheck != null)
                    @foreach ($deliveryPool->deliveryTrailerCheck->deliveryTrailerCheckQuestions as $question)
                        @php
                            $questionHasFalseAnswer = false;
                            $falseAnswers = [];
                        @endphp

                        @foreach ($question->deliveryTrailerCheckAnswer as $dtc)
                            @if (!$dtc->trailerQuestionChoice->value)
                                @php
                                    $questionHasFalseAnswer = true;
                                    $falseAnswers[] = [
                                        'question' => $dtc->trailerQuestion->question,
                                        'answer' => $dtc->trailerQuestionChoice->text,
                                    ];
                                @endphp
                            @endif
                        @endforeach

                        @if ($questionHasFalseAnswer)
                            @foreach ($falseAnswers as $falseAnswer)
                                <tr>
                                    <td style="text-align: center; border: 1px solid #ddd;">{{ $rowNumber++ }}</td>
                                    <td style="border: 1px solid #ddd;">{{ $delivery->delivery_number }}</td>
                                    <td style="border: 1px solid #ddd;">
                                        {{ Carbon\Carbon::parse($delivery->delivery_date)->format('Y-m-d H:i') }}</td>
                                    <td style="border: 1px solid #ddd;">{{ $delivery->trailer->plate_number }}</td>
                                    <td style="border: 1px solid #ddd;">{{ $delivery->trailer->type }}</td>
                                    <td style="border: 1px solid #ddd;">{{ $delivery->driver->name }}</td>
                                    <td style="border: 1px solid #ddd;">{{ $delivery->assistantDriver->name }}</td>
                                    <td style="border: 1px solid #ddd;">{{ $deliveryPool->locationPool->name }}</td>
                                    <td style="border: 1px solid #ddd;">{{ $question->trailerTitleQuestion->name }}
                                    </td>
                                    <td style="border: 1px solid #ddd;">{{ $falseAnswer['question'] }}</td>
                                    <td style="border: 1px solid #ddd; background-color: #f8d7da; color: #721c24;">
                                        {{ $falseAnswer['answer'] }}</td>
                                    <td style="border: 1px solid #ddd;">
                                        {{ $question->trailerTitleQuestion->note ?? '-' }}</td>
                                </tr>
                            @endforeach
                        @endif
                    @endforeach
                @endif
            @endforeach
        @endforeach
    </tbody>
</table>
