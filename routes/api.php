<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PlayerController;
use App\Http\Controllers\Api\PlaylistController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SongController;
use Illuminate\Support\Facades\Route;

// Authentication (Sanctum)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/categories', [SearchController::class, 'storeCategory']);
    Route::post('/songs/{song}/like', [SongController::class, 'toggleLike'])->name('api.songs.like');
    Route::post('/playlists', [PlaylistController::class, 'store']);
    Route::post('/playlists/{playlist}/songs', [PlaylistController::class, 'addSong']);
    Route::delete('/playlists/{playlist}/songs/{song}', [PlaylistController::class, 'removeSong']);
    Route::get('/liked-songs', [SongController::class, 'liked']);
});

// Songs & Player
Route::get('/songs/{song}', [SongController::class, 'show']);
Route::post('/songs/{song}/play', [SongController::class, 'play']);
Route::get('/player/queue', [PlayerController::class, 'queue'])->name('api.player.queue');

// Playlists
Route::get('/playlists', [PlaylistController::class, 'index']);
Route::get('/playlists/{playlist:slug}', [PlaylistController::class, 'show']);

// Live Search
Route::get('/search', [SearchController::class, 'index']);

// Publik
Route::get('/browse', [SearchController::class, 'browse']);
