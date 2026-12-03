{{-- resources/views/emails/delivery.blade.php --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trailer Check Notification Notification</title>
</head>

<body>
    <h1>
        Pengecekan Armada {{ $trailerCheck->trailer->plate_number }} Tanggal
        {{ $trailerCheck->created_at->format('d-m-Y H:i') }}
    </h1>

    <p><strong>Armada:</strong> {{ $trailerCheck->trailer->plate_number }} - {{ $trailerCheck->trailer->name }}</p>
    <p><strong>Tanggal Pengecekan:</strong> {{ $trailerCheck->created_at->format('d-m-Y H:i') }}</p>
    <p><strong>Nama Lokasi:</strong> Semarang</p>


    <h2>Informasi Pengecekan</h2>
    <p><strong>Total Temuan {{ $count_trouble }} dari {{ $questions }} Pengecekan</strong></p>
    @foreach ($trailerCheck->trailerCheckQuestions as $question)
        {{-- @php
            $img1 = $question->image_1_path ? config('app.file_upload_endpoint') . $question->image_1_path : null;
            $img2 = $question->image_2_path ? config('app.file_upload_endpoint') . $question->image_2_path : null;
        @endphp --}}
        <hr>
        <h3>
            {{ $question->trailerTitleQuestion->name }}
        </h3>
        <hr>
        <p> Catatan Temuan : {{ $question->trailerTitleQuestion->note ?? '-' }}</p>

        {{-- <p></p> --}}

        {{-- Total Temuan :
        {{ $question->deliveryTrailerCheckAnswer->count() }} dari {{ $question->deliveryTrailerCheckAnswer->count() }} --}}

        @foreach ($question->trailerCheckAnswers as $dtc)
            <p><strong>{{ $dtc->trailerQuestion->question }}</strong></p>
            @if ($dtc->trailerQuestionChoice->value)
                <p style="color: green">{{ $dtc->trailerQuestionChoice->text }}</p>
            @else
                <p style="color: red">{{ $dtc->trailerQuestionChoice->text }}</p>
            @endif
        @endforeach
    @endforeach
</body>

</html>
