<?php

use App\Http\Controllers\Trailers\Trailer\TrailerController;
use App\Http\Controllers\Trailers\TrailerCheck\TrailerCheckController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Trailers Routes
|--------------------------------------------------------------------------
|
| Here is where you can register setting related routes for your application.
|
*/

Route::prefix('trailers')->name('trailers.')->middleware('blueprint.access:fleet')->group(function () {
    Route::controller(TrailerController::class)->prefix('trailer')->name('trailer.')->middleware('can:view_trailer')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('get-data', 'getData')->name('getdata');
        Route::get('create', 'create')->name('create');
        Route::post('create-data', 'createData')->name('create.data');
        Route::get('/{id}', 'edit')->name('edit');
        Route::post('update-data/{id}', 'updateData')->name('update');
        Route::delete('delete-data/{id}', 'deleteData')->name('delete');
    });

    Route::controller(TrailerCheckController::class)->prefix('check')->name('check.')->group(function () {
        Route::get('get-question-data', 'getQuestionData')->name('get-question-data');

        Route::middleware('can:view_trailer_checks')->group(function () {
            Route::get('/', 'trailerCheckIndex')->name('index');
            Route::get('create', 'trailerCheckCreate')->name('create');
            Route::get('get-data', 'getData')->name('get-data');
            Route::post('create', 'createData')->name('create.data');
            Route::get('{id}/detail', 'detail')->name('detail');
            Route::get('{id}/edit', 'edit')->name('edit');
            Route::post('{id}/update', 'updateData')->name('update');
            Route::delete('{id}/delete', 'deleteData')->name('delete');
        });
    });
});
