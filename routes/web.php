<?php

use App\Http\Controllers\SharedAssetDownloadController;
use App\Http\Middleware\AuthenticateSharedAssetDownload;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin/shared-assets/{sharedAsset}/download', SharedAssetDownloadController::class)
    ->middleware(AuthenticateSharedAssetDownload::class)
    ->name('shared-assets.download');
