<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route; 
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\PropertyController;

// We use these directly in the dashboard route below
use App\Models\Property;
use App\Models\Document;
use App\Models\User;

Route::prefix('v1')->group(function () {
    
    // 1. PUBLIC ROUTES (No login needed)
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);

    // 2. PROTECTED ROUTES (Must be logged in)
    Route::middleware('auth:sanctum')->group(function () {
        
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);

        // Properties
        Route::get('/properties', [PropertyController::class, 'index']);
        Route::post('/properties', [PropertyController::class, 'store']);
        Route::get('/properties/{id}', [PropertyController::class, 'show']);

        // Documents
        Route::get('/documents', [DocumentController::class, 'index']);
        Route::get('/documents/{id}', [DocumentController::class, 'show']);
        Route::get('/documents/{id}/download', [DocumentController::class, 'download']);

        
        Route::get('/dashboard-stats', function() {
            return response()->json([
                'properties' => Property::count(),
                'documents' => Document::count(),
                'users' => User::count(),
            ]);
        });

        
        Route::middleware('auth:sanctum')->group(function() {
            Route::post('/documents', [DocumentController::class, 'store']);
            Route::patch('/documents/{id}', [DocumentController::class, 'update']);
            Route::delete('/documents/{id}', [DocumentController::class, 'destroy']);
        });
    });
});