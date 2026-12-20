<?php

use App\Http\Controllers\Api\IngestController;
use App\Http\Middleware\VerifyIngestSignature;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['ok' => true, 'service' => 'tempmail']));

Route::post('/ingest', [IngestController::class, 'store'])
    ->middleware(VerifyIngestSignature::class)
    ->name('api.ingest');
