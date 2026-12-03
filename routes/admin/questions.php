<?php

use App\Http\Controllers\Question\Question\TraillerQuestionController;
use App\Http\Controllers\Question\Title\TraillerTitleQuestionController;
use Illuminate\Support\Facades\Route;

Route::prefix('questions')->name('questions.')->group(function () {
    Route::prefix('title')->name('title.')->middleware('can:view_trailer_question_title')->group(function () {
        Route::controller(TraillerTitleQuestionController::class)->group(function () {
            Route::get('/', 'traillerTitleQuestionIndex')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::post('create', 'createData')->name('create');
            Route::post('{id}/update', 'updateData')->name('update');
            Route::delete('{id}/delete', 'deleteData')->name('delete');
        });
    });

    Route::prefix('question')->name('question.')->middleware('can:view_trailer_question')->group(function () {
        Route::controller(TraillerQuestionController::class)->group(function () {
            Route::get('/', 'traillerQuestionIndex')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::post('create', 'createData')->name('create');
            Route::post('{id}/update', 'updateData')->name('update');
            Route::delete('{id}/delete', 'deleteData')->name('delete');
        });
    });
});
