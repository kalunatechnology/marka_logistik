<?php

use App\Http\Controllers\Companies\CompanyManagementController;
use Illuminate\Support\Facades\Route;

Route::controller(CompanyManagementController::class)
    ->prefix('companies')
    ->name('companies.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/switch', 'switchCompany')->name('switch');
        Route::post('/store', 'storeCompany')->name('store');
        Route::post('/{id}/update', 'updateCompany')->name('update');
        Route::post('/team/invite', 'inviteTeamMember')->name('team.invite');
        Route::post('/team/{userId}/access', 'updateTeamMemberAccess')->name('team.access');
        Route::post('/beyond-users/store', 'storeBeyondUser')->name('beyond-users.store');
        Route::post('/beyond-users/{userId}/update', 'updateBeyondUser')->name('beyond-users.update');
        Route::post('/beyond-users/{userId}/delete', 'deleteBeyondUser')->name('beyond-users.delete');
        Route::post('/org-unit', 'addOrgUnit')->name('org-unit');
        Route::post('/org-unit/remove', 'removeOrgUnit')->name('org-unit.remove');
    });
