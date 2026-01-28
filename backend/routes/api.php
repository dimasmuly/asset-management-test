<?php

use App\Http\Controllers\Api\AssetCategoryController;
use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\LocationController;
use Illuminate\Support\Facades\Route;

Route::apiResource('asset-categories', AssetCategoryController::class);
Route::apiResource('locations', LocationController::class);
Route::apiResource('assets', AssetController::class);
