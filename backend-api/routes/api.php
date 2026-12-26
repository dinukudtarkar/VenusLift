<?php

use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\GalleryController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('gallery/image-types', [GalleryController::class, 'indexTypes']);
    Route::get('gallery/image-types/{galleryImageType}', [GalleryController::class, 'showType'])->whereNumber('galleryImageType');
    Route::get('gallery/images', [GalleryController::class, 'indexImages']);

    Route::get('roles', [RoleController::class, 'index']);
    Route::get('roles/{role}', [RoleController::class, 'show'])->whereNumber('role');

    Route::prefix('auth')->middleware('throttle:6,1')->group(function (): void {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:sanctum')->prefix('auth')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::get('sessions', [AuthController::class, 'sessions']);
    });

    Route::middleware(['auth:sanctum', 'role.admin'])->group(function (): void {
        Route::post('gallery/image-types', [GalleryController::class, 'storeType']);
        Route::patch('gallery/image-types/{galleryImageType}', [GalleryController::class, 'updateType'])->whereNumber('galleryImageType');
        Route::delete('gallery/image-types/{galleryImageType}', [GalleryController::class, 'destroyType'])->whereNumber('galleryImageType');
        Route::post('gallery/images', [GalleryController::class, 'storeImage']);
        Route::patch('gallery/images/{galleryImage}/deactivate', [GalleryController::class, 'deactivateImage'])->whereNumber('galleryImage');
        Route::delete('gallery/images/{galleryImage}', [GalleryController::class, 'destroyImage'])->whereNumber('galleryImage');
        Route::get('users/{user}/login-history', [UserController::class, 'loginHistory'])->whereNumber('user');
        Route::apiResource('users', UserController::class)->whereNumber('user');
    });
});
