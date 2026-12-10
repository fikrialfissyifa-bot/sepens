<?php

use App\Http\Controllers\AccountController as Account;
use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\AvatarController as Avatar;
use App\Http\Controllers\AvatarCatalogController as AvatarCatalog;
use App\Http\Controllers\FeedController as Feed;
use App\Http\Controllers\MessageAttachmentController as Attachment;
use Illuminate\Support\Facades\Route;

Route::get('/', [Feed::class, 'index'])->name('feed');
Route::get('/menfess/{post}', [Feed::class, 'show'])->whereNumber('post')->name('post');
Route::view('/aturan', 'rules')->name('rules');
Route::get('/lampiran/{attachment}', [Attachment::class, 'show'])->whereUuid('attachment')->name('attachment.show');
Route::get('/avatar/ekspresi/{expression}/{file}', [Avatar::class, 'image'])
    ->whereNumber('expression')->name('avatar.image');

Route::middleware('guest:web')->group(function () {
    Route::view('/masuk', 'account', ['mode' => 'login'])->name('login');
    Route::post('/masuk', [Account::class, 'login']);
    Route::view('/daftar', 'account', ['mode' => 'register'])->name('register');
    Route::post('/daftar', [Account::class, 'register'])->middleware('throttle:8,1');
    Route::post('/cek-alias', [Account::class, 'alias'])->middleware('throttle:60,1')->name('alias');
});
Route::middleware('auth:web')->group(function () {
    Route::get('/verifikasi', [Account::class, 'status'])->name('status');
    Route::post('/verifikasi', [Account::class, 'retry'])->middleware('throttle:5,10');
    Route::post('/keluar', [Account::class, 'logout'])->name('logout');
    Route::middleware('role:approved-member')->group(function () {
        Route::get('/sambutan', [Avatar::class, 'welcome'])->name('welcome');
        Route::post('/sambutan/lewati', [Avatar::class, 'skip'])->name('welcome.skip');
        Route::get('/avatar', [Avatar::class, 'edit'])->name('avatar.edit');
        Route::post('/avatar', [Avatar::class, 'save'])->name('avatar.save');
    });
    Route::middleware('role:community')->group(function () {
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
        Route::get('/lampiran/{attachment}', [Attachment::class, 'moderate'])->whereUuid('attachment')->name('admin.attachment.show');
        Route::post('/lampiran/{attachment}/hapus', [Attachment::class, 'remove'])->whereUuid('attachment')->name('admin.attachment.remove');
        Route::get('/', [Admin::class, 'index'])->name('admin');
        Route::post('/keluar', [Account::class, 'logout'])->name('admin.logout');
        Route::get('/ktm/{user}', [Admin::class, 'ktm'])->name('admin.ktm');
        Route::post('/akun/{user}', [Admin::class, 'account'])->name('admin.account');
        Route::post('/akun/{user}/tag', [Admin::class, 'assignTag'])->name('admin.account.tag');
        Route::get('/akun/{user}/avatar', [Avatar::class, 'editMember'])->name('admin.account.avatar');
        Route::post('/akun/{user}/avatar', [Avatar::class, 'saveMember'])->name('admin.account.avatar.save');
        Route::post('/akun/{user}/avatar/reset', [Avatar::class, 'resetMember'])->name('admin.account.avatar.reset');
        Route::prefix('avatar/{kind}')->where(['kind' => 'expression|color'])->group(function () {
            Route::get('/{id?}', [AvatarCatalog::class, 'form'])->whereNumber('id')->name('admin.avatar.form');
            Route::post('/{id?}', [AvatarCatalog::class, 'save'])->whereNumber('id')->name('admin.avatar.save');
            Route::get('/{id}/hapus', [AvatarCatalog::class, 'confirmDelete'])->whereNumber('id')->name('admin.avatar.confirm');
            Route::post('/{id}/hapus', [AvatarCatalog::class, 'delete'])->whereNumber('id')->name('admin.avatar.delete');
        });
        Route::post('/tag/{tag?}', [Admin::class, 'saveTag'])->name('admin.tag.save');
        Route::post('/pengaturan/warna-moderator', [Admin::class, 'saveModeratorColor'])->name('admin.tag.moderator-color');
        Route::post('/menfess/{post}', [Admin::class, 'post'])->name('admin.post');
        Route::post('/komentar/{id}', [Admin::class, 'comment'])->name('admin.comment');
        Route::post('/laporan/{id}', [Admin::class, 'report'])->name('admin.report');
        Route::post('/pengaturan', [Admin::class, 'settings'])->name('admin.settings');
        Route::post('/kamus/{id?}', [Admin::class, 'word'])->name('admin.word');
    });
});
