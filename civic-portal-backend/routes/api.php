<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\LikeController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Comments (public read)
Route::get('/complaints/{id}/comments', [CommentController::class, 'index']);

// Likes (public read)
Route::get('/complaints/{id}/likes', [LikeController::class, 'count']);

// Feed — all complaints public feed
Route::get('/feed', [ComplaintController::class, 'feed']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/complaints', [ComplaintController::class, 'index']);
    Route::post('/complaints', [ComplaintController::class, 'store']);
    Route::get('/complaints/{id}', [ComplaintController::class, 'show']);

    Route::post('/complaints/{id}/comments', [CommentController::class, 'store']);
    Route::post('/complaints/{id}/like', [LikeController::class, 'toggle']);

    Route::middleware('admin')->group(function () {
        Route::get('/admin/complaints', [AdminController::class, 'allComplaints']);
        Route::patch('/admin/complaints/{id}/assign', [AdminController::class, 'assign']);
        Route::patch('/admin/complaints/{id}/status', [AdminController::class, 'updateStatus']);
        Route::get('/admin/stats', [AdminController::class, 'stats']);
        Route::delete('/admin/complaints/{id}', [AdminController::class, 'destroy']);
    });

    Route::get('/categories', function () {
        return \App\Models\Category::all();
    });

    Route::post('/locations', function (\Illuminate\Http\Request $request) {
        $validated = $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'area_name' => 'nullable|string|max:255',
            'pincode'   => 'nullable|string|max:20',
        ]);

        $location = \App\Models\Location::firstOrCreate(
            [
                'latitude'  => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ],
            [
                'area_name' => $validated['area_name'] ?? null,
                'pincode'   => $validated['pincode'] ?? null,
            ]
        );

        return response()->json($location);
    });
});


