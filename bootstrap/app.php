<?php

use App\Http\Middleware\Role;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => Role::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => route(
            $request->is('admin', 'admin/*') ? 'admin.login' : 'login'
        ));
        $middleware->redirectUsersTo(fn (Request $request) => route(
            $request->is('admin/*') ? 'admin' : 'feed'
        ));
    })->withExceptions(function (Illuminate\Foundation\Configuration\Exceptions $exceptions): void {
        $exceptions->dontFlash(['real_name', 'nrp', 'email']);
        $exceptions->render(function (PostTooLargeException $error, Request $request) {
            if ($request->isMethod('POST') && $request->is('menfess', 'menfess/*/komentar')) {
                $message = 'Unggahan melebihi batas permintaan server. Ukuran lampiran maksimal 50 MB.';
                return $request->expectsJson() ? response()->json(['message' => $message], 413)
                    : response($message, 413, ['Content-Type' => 'text/plain; charset=UTF-8']);
            }
        });
        $exceptions->render(function (HttpException $error, Request $request) {
            if ($error->getStatusCode() !== 419 || $request->expectsJson() || !$request->isMethod('POST')) {
                return null;
            }
            $destination = match ($request->path()) {
                'daftar' => auth('web')->check() ? 'status' : 'register',
                'verifikasi' => 'status',
                'masuk' => 'login',
                'admin/masuk' => 'admin.login',
                'avatar' => 'avatar.edit',
                'sambutan/lewati' => 'welcome',
                default => $request->is('admin/*') ? 'admin' : 'feed',
            };
            return redirect()->route($destination)->with(
                'notice',
                'Sesi formulir sudah berubah. Periksa halaman ini, lalu ulangi tindakan jika diperlukan.'
            );
        });
    })->create();
