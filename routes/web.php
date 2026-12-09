<?php

use App\Http\Controllers\AccountController as Account;
use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\FeedController as Feed;
use Illuminate\Support\Facades\Route;

Route::get('/', [Feed::class, 'index'])->name('feed');
Route::get('/menfess/{post}', [Feed::class, 'show'])->whereNumber('post')->name('post');
Route::view('/aturan', 'rules')->name('rules');

Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'account', ['mode' => 'login'])->name('login');
    Route::post('/masuk', [Account::class, 'login']);
    Route::view('/daftar', 'account', ['mode' => 'register'])->name('register');
    Route::post('/daftar', [Account::class, 'register'])->middleware('throttle:8,1');
    Route::post('/cek-alias', [Account::class, 'alias'])->middleware('throttle:60,1')->name('alias');
});
Route::middleware('auth')->group(function () {
    Route::view('/verifikasi', 'status')->name('status');
    Route::post('/verifikasi', [Account::class, 'retry'])->middleware('throttle:5,10');
    Route::post('/keluar', [Account::class, 'logout'])->name('logout');
    Route::middleware('role:student')->group(function () {
        Route::post('/menfess', [Feed::class, 'send'])->name('send');
        Route::post('/menfess/{post}/like', [Feed::class, 'like'])->whereNumber('post')->middleware('throttle:60,1')->name('like');
        Route::post('/menfess/{post}/komentar', [Feed::class, 'comment'])->whereNumber('post')->middleware('throttle:8,1')->name('comment');
        Route::post('/menfess/{post}/lapor', [Feed::class, 'report'])->whereNumber('post')->middleware('throttle:8,1')->name('report');
    });
});

Route::prefix('admin')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::view('/masuk', 'account', ['mode' => 'admin'])->name('admin.login');
        Route::post('/masuk', [Account::class, 'login'])->name('admin.login.submit');
    });
    Route::middleware(['auth:admin', 'role:admin'])->group(function () {
        Route::get('/', [Admin::class, 'index'])->name('admin');
        Route::post('/keluar', [Account::class, 'logout'])->name('admin.logout');
        Route::get('/ktm/{user}', [Admin::class, 'ktm'])->name('admin.ktm');
        Route::post('/akun/{user}', [Admin::class, 'account'])->name('admin.account');
        Route::post('/menfess/{post}', [Admin::class, 'post'])->name('admin.post');
        Route::post('/komentar/{id}', [Admin::class, 'comment'])->name('admin.comment');
        Route::post('/laporan/{id}', [Admin::class, 'report'])->name('admin.report');
        Route::post('/pengaturan', [Admin::class, 'settings'])->name('admin.settings');
        Route::post('/kamus/{id?}', [Admin::class, 'word'])->name('admin.word');
    });
});