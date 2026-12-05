<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AlbumController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArtistController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\SearchPageController;
use App\Http\Controllers\Api\SongController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/home/content', [HomeController::class, 'content'])->name('home.content');
Route::get('/liked-songs', [HomeController::class, 'likedSongs'])->middleware('auth')->name('liked-songs');
Route::get('/ui-kit', [HomeController::class, 'uiKit'])->name('ui-kit');
Route::get('/search', [SearchPageController::class, 'index'])->name('search');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/songs/{song}/like', [SongController::class, 'toggleLike'])->name('songs.like');
});

// Halaman Detail Album & Artis
Route::get('/albums/{album:slug}', [AlbumController::class, 'show'])->name('albums.show');
Route::get('/artists/{artist:slug}', [ArtistController::class, 'show'])->name('artists.show');

// Halaman Detail Playlist (bisa diakses publik jika is_public = true)
Route::get('/playlists/{playlist:slug}', [PlaylistController::class, 'show'])
    ->name('playlists.show');

// Aksi CRUD Playlist & Kelola Lagu (wajib login)
Route::middleware('auth')->group(function () {
    Route::post('/playlists', [PlaylistController::class, 'store'])
        ->name('playlists.store');

    Route::put('/playlists/{playlist:slug}', [PlaylistController::class, 'update'])
        ->name('playlists.update');

    Route::delete('/playlists/{playlist:slug}', [PlaylistController::class, 'destroy'])
        ->name('playlists.destroy');

    Route::post('/playlists/{playlist:slug}/songs', [PlaylistController::class, 'addSong'])
        ->name('playlists.songs.store');

    Route::delete('/playlists/{playlist:slug}/songs/{song}', [PlaylistController::class, 'removeSong'])
        ->name('playlists.songs.destroy');

    Route::post('/artists/{artist:slug}/follow', [LibraryController::class, 'toggleArtist'])
        ->name('artists.follow');

    Route::post('/albums/{album:slug}/save', [LibraryController::class, 'toggleAlbum'])
        ->name('albums.save');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', Admin\SearchController::class)->name('search');

    Route::post('/songs/bulk', [Admin\SongController::class, 'bulk'])->name('songs.bulk');
    Route::resource('songs', Admin\SongController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('albums', Admin\AlbumController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('artists', Admin\ArtistController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('genres', Admin\GenreController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::patch('/users/{user}/suspend', [Admin\UserController::class, 'toggleSuspend'])->name('users.suspend');
    Route::resource('users', Admin\UserController::class)->only(['index', 'store', 'update', 'destroy']);
});
