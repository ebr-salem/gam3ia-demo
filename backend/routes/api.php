<?php

use App\Http\Controllers\Api\AidDistributionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChildController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeathCertificateController;
use App\Http\Controllers\Api\DisbursementSheetController;
use App\Http\Controllers\Api\FamilyController;
use App\Http\Controllers\Api\LookupController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    Route::get('/families', [FamilyController::class, 'index']);
    Route::post('/families', [FamilyController::class, 'store']);
    Route::get('/families/{family}', [FamilyController::class, 'show']);
    Route::put('/families/{family}', [FamilyController::class, 'update']);
    Route::delete('/families/{family}', [FamilyController::class, 'destroy']);
    Route::post('/families/{family}/children', [FamilyController::class, 'addChild']);
    Route::post('/families/{family}/death-certificates', [FamilyController::class, 'addDeathCertificate']);

    Route::put('/children/{child}', [ChildController::class, 'update']);
    Route::delete('/children/{child}', [ChildController::class, 'destroy']);

    Route::put('/death-certificates/{death_certificate}', [DeathCertificateController::class, 'update']);
    Route::delete('/death-certificates/{death_certificate}', [DeathCertificateController::class, 'destroy']);

    Route::get('/settings', [SettingController::class, 'index']);
    Route::put('/settings', [SettingController::class, 'update']);

    Route::get('/disbursement-sheets', [DisbursementSheetController::class, 'index']);
    Route::post('/disbursement-sheets', [DisbursementSheetController::class, 'store']);
    Route::get('/disbursement-sheets/{sheet}', [DisbursementSheetController::class, 'show']);
    Route::patch('/disbursement-sheets/{sheet}', [DisbursementSheetController::class, 'update']);
    Route::patch('/disbursement-sheets/{sheet}/items/{item}', [DisbursementSheetController::class, 'updateItem']);
    Route::delete('/disbursement-sheets/{sheet}/items/{item}', [DisbursementSheetController::class, 'destroyItem']);
    Route::post('/disbursement-sheets/{sheet}/finalize', [DisbursementSheetController::class, 'finalize']);
    Route::delete('/disbursement-sheets/{sheet}', [DisbursementSheetController::class, 'destroy']);

    Route::get('/aid-distributions', [AidDistributionController::class, 'index']);
    Route::post('/aid-distributions', [AidDistributionController::class, 'store']);
    Route::get('/aid-distributions/{distribution}', [AidDistributionController::class, 'show']);
    Route::post('/aid-distributions/{distribution}/items', [AidDistributionController::class, 'storeItem']);
    Route::patch('/aid-distributions/{distribution}/items/{item}', [AidDistributionController::class, 'updateItem']);
    Route::delete('/aid-distributions/{distribution}/items/{item}', [AidDistributionController::class, 'destroyItem']);
    Route::post('/aid-distributions/{distribution}/finalize', [AidDistributionController::class, 'finalize']);
    Route::delete('/aid-distributions/{distribution}', [AidDistributionController::class, 'destroy']);

    Route::get('/lookup/national-id/{nationalId}', [LookupController::class, 'nationalId']);

    Route::apiResource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
});
