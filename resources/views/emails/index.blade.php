{{-- resources/views/emails/delivery.blade.php --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Notification</title>
</head>

<body>
    <h1>Pengiriman {{ $delivery->delivery_number }} - {{ $delivery->driver->name }} -
        {{ $delivery->trailer->plate_number }} telah sampai di {{ $pool->locationPool->name }}</h1>

    <p><strong>No Pengiriman:</strong> {{ $delivery->delivery_number }}</p>
    <p><strong>Driver:</strong> {{ $delivery->driver->name }}</p>
    <p><strong>Assisten Driver:</strong> {{ $delivery->assistantDriver->name }}</p>
    <p><strong>Armada:</strong> {{ $delivery->trailer->plate_number }} - {{ $delivery->trailer->name }}</p>
    <p><strong>Tanggal WAC:</strong> {{ $pool->checked_date }}</p>
    <p><strong>Nama Lokasi:</strong> {{ $pool->locationPool->name }}</p>
    <p><strong>Link Google Maps:</strong> <a
            href="https://www.google.com/maps/place/{{ $deliveryCheck->latitude }},{{ $deliveryCheck->longitude }}">Lihat
            Lokasi</a></p>


    <h2>Informasi Pengecekan</h2>
    <p><strong>Total Temuan {{ $count_trouble }} dari {{ $questions }} Pengecekan</strong></p>
    @foreach ($trailerResource->deliveryTrailerCheckQuestions as $question)
        @php
            $img1 = $question->image_1_path ? config('app.file_upload_endpoint') . $question->image_1_path : null;
            $img2 = $question->image_2_path ? config('app.file_upload_endpoint') . $question->image_2_path : null;
        @endphp
        <hr>
        <h3>
            {{ $question->trailerTitleQuestion->name }}
        </h3>
        <hr>
        <p> Catatan Temuan : {{ $question->trailerTitleQuestion->note ?? '-' }}</p>

        {{-- Total Temuan : --}}
        {{-- {{ $question->deliveryTrailerCheckAnswer->count() }} dari {{ $question->deliveryTrailerCheckAnswer->count() }} --}}



        @foreach ($question->deliveryTrailerCheckAnswer as $dtc)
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
