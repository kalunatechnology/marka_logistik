<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\ColdChain\PublicColdChainAuditController;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Public Cold Chain Audit Portal (CDOB / HACCP Verified)
Route::middleware(['throttle:60,1'])->group(function () {
    Route::get('/cold-audit/{token}', [PublicColdChainAuditController::class, 'show'])->name('cold-audit.show');
    Route::get('/cold-audit/{token}/certificate', [PublicColdChainAuditController::class, 'certificate'])->name('cold-audit.certificate');
});

Route::get('/', function () {
    return redirect(route('dashboard.index'));
});

// ROUTE HEALTHCHECK
Route::get('/up', function () {
    // database connection
    $mysql = false;

    try {
        DB::connection()->getPdo();
        $mysql = true;
    } catch (\Exception $e) {
        $mysql = false;
    }

    return response()->json([
        'status' => 'up',
        'db' => $mysql,
    ]);
});

Route::prefix('admin')->group(function () {
    Route::controller(LoginController::class)->group(function () {
        Route::get('login', 'showLoginForm')->name('login');
        Route::get('success-reset', 'showSuccessResetPassword')->name('successreset');
        Route::post('login', 'login');
        Route::middleware(['auth'])->group(function () {
            Route::post('logout', 'logout')->name('logout');
        });
    });

    Route::controller(ResetPasswordController::class)->group(function () {
        Route::get('password/reset/{token}', 'showResetForm')->name('showResetForm');
        Route::post('password/reset', 'reset')->name('resetpassword');
    });

    Route::controller(ForgotPasswordController::class)->group(function () {
        Route::get('password/reset', 'showLinkRequestForm')->name('showlinkrequestform');
        Route::post('password/email', 'sendResetLinkToEmail')->name('sendresetlinkemail');
    });

    Route::middleware(['auth'])->group(function () {
        Route::get('/', function () {
            return redirect(route('dashboard.index'));
        });

        require __DIR__ . '/admin/dashboard.php';
        require __DIR__ . '/admin/notifications.php';
        require __DIR__ . '/admin/settings.php';
        require __DIR__ . '/admin/audits.php';
        require __DIR__ . '/admin/drivers.php';
        require __DIR__ . '/admin/users.php';
        require __DIR__ . '/admin/trailers.php';
        require __DIR__ . '/admin/unitequipment.php';
        require __DIR__ . '/admin/questions.php';
        // require __DIR__ . '/admin/trailer_check.php'; // deprecated
        require __DIR__ . '/admin/deliveries.php';
        require __DIR__ . '/admin/incidents.php';
        require __DIR__ . '/admin/cars.php';
        require __DIR__ . '/admin/location_pool.php';
        require __DIR__ . '/admin/onroads.php';
        require __DIR__ . '/admin/readiness.php';
        require __DIR__ . '/admin/profiles.php';
        require __DIR__ . '/admin/data.php';
        require __DIR__ . '/admin/companies.php';
        require __DIR__ . '/admin/movements.php';
        require __DIR__ . '/admin/cold_chain.php';

        // require __DIR__ . '/admin/wac_trailer_check.php'; // deprecated
    });
});

require __DIR__ . '/test.php';
