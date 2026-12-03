<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\AuthenticationController;
use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\Profile\ProfileController;
use App\Http\Controllers\Api\V1\SOS\SOSController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Models\Role;
use App\Notifications\SendWACNotification;
use App\Notifications\TestNotification;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::get('', function () {
    return response()->json(['message' => 'Welcome to Marka Logistik API']);
});

Route::post('geofence/tile38-webhook', function (Request $request) {
    $secret = config('services.tile38.webhook_secret');
    $provided = $request->header('X-Webhook-Secret');

    if (empty($secret) || empty($provided) || !hash_equals((string) $secret, (string) $provided)) {
        return response()->json([
            'meta' => ['success' => false, 'message' => 'Unauthorized webhook secret'],
        ], 401);
    }

    $geo = new \App\Services\Routing\OpenSourceGeoService();
    return response()->json(['data' => $geo->handleTile38Webhook($request->all())]);
});

require __DIR__ . '/api/v2_movements.php';

Route::prefix('authentication')->group(function () {
    Route::controller(ForgotPasswordController::class)->group(function () {
        Route::post('/password/email', 'sendResetLinkEmail');
    });
    Route::post('/password/reset', [ResetPasswordController::class, 'reset'])->name('api.reset.password');
    Route::controller(AuthenticationController::class)->group(function () {
        Route::post('login', 'login')->middleware('throttle:10,1');

        Route::middleware(['JwtMiddleware'])->group(function () {
            Route::get('logout', 'logout');
            Route::post('refresh', 'refresh');
        });
    });
});

Route::middleware(['JwtMiddleware'])->group(function () {

    require __DIR__ . '/api/trailer_check.php';
    require __DIR__ . '/api/delivery.php';
    require __DIR__ . '/api/incident.php';
    require __DIR__ . '/api/trailers.php';
    require __DIR__ . '/api/car_unit.php';
    require __DIR__ . '/api/users.php';

    Route::controller(AuthenticationController::class)->group(function () {
        Route::put('fcm-token', 'updateFCM');
    });
    Route::prefix('profile')->group(function () {
        Route::controller(ProfileController::class)->group(function () {
            Route::get('/', 'getProfile');
            Route::put('update', 'updateProfile');
            Route::post('update/photo', 'updateProfilePhoto');
            Route::post('update/password', 'updatePassword');
        });
    });
    Route::post('sos', [SOSController::class, 'create']);
});
Route::get('attachment', [FileController::class, 'get'])->name('api.get.attachment');
