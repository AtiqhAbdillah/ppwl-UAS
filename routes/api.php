<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\JoinUsController;
use App\Http\Controllers\Api\MediaPartnerController;
use App\Http\Controllers\Api\PublicationController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\UserController;
use App\Models\Book;
use App\Models\Event;
use App\Models\MediaPartner;
use App\Models\Publication;
use Illuminate\Support\Facades\Route;

// 1. PUBLIC AUTH
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('throttle:api')->group(function () {
    // 2. PUBLIC ENDPOINTS (Read-Only)
    Route::get('/home', [HomeController::class, 'index']);
    Route::get('/about', [HomeController::class, 'about']);
    Route::get('/settings', [SettingController::class, 'index']);

    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{slug}', [BookController::class, 'show'])->name('api.books.show');

    Route::get('/genres', [BookController::class, 'genres']);
    Route::get('/publishers', [BookController::class, 'publishers']);
    Route::get('/categories', [BookController::class, 'genres']);
    Route::get('/tags', [BookController::class, 'publishers']);

    Route::get('/publications', [PublicationController::class, 'index']);
    Route::get('/publications/{slug}', [PublicationController::class, 'show'])->name('api.publications.show');

    Route::get('/media-partners', [MediaPartnerController::class, 'index']);

    Route::get('/join-us', [JoinUsController::class, 'index']);
    Route::post('/join-us', [JoinUsController::class, 'storeApplication'])->middleware('throttle:contact');
    Route::get('/events', [JoinUsController::class, 'events']);
    Route::get('/events/{slug}', [JoinUsController::class, 'showEvent']);

    // 3. PROTECTED ADMIN ENDPOINTS
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::prefix('admin')->group(function () {
            Route::get('/dashboard', function () {
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Ringkasan dashboard admin berhasil diambil.',
                    'data'    => [
                        'total_books'          => Book::count(),
                        'total_publications'   => Publication::count(),
                        'published_articles'   => Publication::where('status', 'published')->count(),
                        'total_media_partners' => MediaPartner::count(),
                        'total_events'         => Event::count(),
                        'open_events'          => Event::where('registration_status', 'Buka')->count(),
                    ],
                ]);
            });

            Route::get('/books', [BookController::class, 'indexAdmin']);
            Route::post('/books', [BookController::class, 'store']);
            Route::put('/books/{id}', [BookController::class, 'update']);
            Route::delete('/books/{id}', [BookController::class, 'destroy']);

            Route::get('/publications', [PublicationController::class, 'indexAdmin']);
            Route::post('/publications', [PublicationController::class, 'store']);
            Route::put('/publications/{id}', [PublicationController::class, 'update']);
            Route::delete('/publications/{id}', [PublicationController::class, 'destroy']);

            Route::post('/media-partners', [MediaPartnerController::class, 'store']);
            Route::put('/media-partners/{id}', [MediaPartnerController::class, 'update']);
            Route::delete('/media-partners/{id}', [MediaPartnerController::class, 'destroy']);

            Route::put('/join-us', [JoinUsController::class, 'updateSettings']);
            Route::post('/events', [JoinUsController::class, 'storeEvent']);
            Route::put('/events/{id}', [JoinUsController::class, 'updateEvent']);
            Route::delete('/events/{id}', [JoinUsController::class, 'destroyEvent']);

            Route::put('/settings', [SettingController::class, 'update']);

            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::get('/users/{username}', [UserController::class, 'show']);
            Route::put('/users/{username}', [UserController::class, 'update']);
            Route::patch('/users/{username}/deactivate', [UserController::class, 'deactivate']);
            Route::patch('/users/{username}/restore', [UserController::class, 'restore']);
            Route::delete('/users/{username}/force-delete', [UserController::class, 'forceDestroy']);
            Route::post('/users/{username}/transfer-super-admin', [UserController::class, 'transferSuperAdmin']);
        });
    });
});