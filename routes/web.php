<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MaintenanceController;

if (config('app.app_sync')) {
    Route::get('/', 'LandingController@index')->name('/');
}

// Daraja STK callback. Public, no session/auth. The per-school token in the
// URL and the pending transaction record tie the callback to one school.
Route::post('mpesa/callback/{token}', 'MpesaController@callback')->name('mpesa.callback');

Route::group(['middleware' => ['subdomain']], function ($routes) {
    require 'tenant.php';
});

Route::get('migrate', [MaintenanceController::class, 'migrate']);

Route::post('editor/upload-file', 'UploadFileController@upload_image');
// Route::get('hide-routes',[HomeController::class,'hideRoute']);

Route::get('route-gen', 'MenuGenerateController@routeGen');
Route::get('aora14', 'TestController@index');


