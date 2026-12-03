<?php

use App\Http\Controllers\IncidentReport\IncidentReportController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Drivers Routes
|--------------------------------------------------------------------------
|
| Here is where you can register setting related routes for your application.
|
*/



Route::prefix('incidents')->name('incidents.')->middleware('can:view_incident_report_management')->group(function () {
    Route::controller(IncidentReportController::class)->group(function () {
        Route::get('/', 'incidentIndex')->name('index');
        Route::get('get-data', 'getData')->name('getdata');
        Route::get('detail/{id}', 'incidentDetail')->name('detail');
        Route::get('export', 'exportExcel')->name('export');
        Route::post('resolved/{id}', 'resolved')->name('resolved');
        Route::delete('{id}/delete', 'delete')->name('delete');
    });
});
