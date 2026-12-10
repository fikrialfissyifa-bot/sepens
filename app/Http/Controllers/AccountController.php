<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;

class AccountController
{
    private const KTM = 'required|file|mimes:jpg,jpeg,png,pdf|max:3072';

    private function aliasError(string $name, string $alias): ?string
    {
        $normalize = fn ($value) => preg_replace('/[^a-z0-9]/', '', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value));
        $aliasKey = $normalize($alias);
        foreach (preg_split('/[^\p{L}\p{N}]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) as $part) {
            $key = $normalize($part);
            if ($key !== '' && ($key === $aliasKey || (strlen($key) >= 2 && str_contains($aliasKey, $key)))) {
                return 'Pilih samaran yang tidak mengandung bagian nama asli.';
            }
        }
        return User::whereUsername($alias)->exists() ? 'Nama samaran sudah digunakan.' : null;
    }

    public function alias(Request $request)
    {
        $data = $request->validate(['real_name' => 'required|string|max:100', 'username' => ['required', 'regex:/^[a-z0-9_]{3,24}$/D']]);
        $error = $this->aliasError($data['real_name'], $data['username']);
        return response()->json(['ok' => $error === null, 'message' => $error ?? 'Nama samaran tersedia.']);
    }

    public function register(Request $request)
    {
        $request->merge([
            'username' => is_string($request->username) ? strtolower($request->username) : $request->username,
            'email' => is_string($request->email) ? strtolower($request->email) : $request->email,
        ]);
        $data = $request->validate([
            'real_name' => 'required|string|max:100|regex:/\pL/u',
            'username' => ['required', 'regex:/^[a-z0-9_]{3,24}$/D'],
            'email' => 'nullable|email|max:190|ends_with:.pens.ac.id,@pens.ac.id|unique:users',
            'nrp' => 'nullable|digits_between:4,30|unique:users',
            'password' => ['required', 'confirmed', Password::min(8), fn ($a, $v, $fail) => strlen($v) > 72 ? $fail('Password maksimal 72 byte.') : null],
            'ktm' => self::KTM,
            'rules' => 'accepted',
        ]);
        if ($error = $this->aliasError($data['real_name'], $data['username'])) {
            throw ValidationException::withMessages(['username' => $error]);
        }
        $path = $request->file('ktm')->store('ktm', 'local');
        abort_unless($path, 500, 'KTM gagal disimpan.');
        $data['ktm'] = $path;
        unset($data['rules']);
        try {
            $user = User::create($data);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['username' => 'Nama samaran, email, atau NRP sudah digunakan.']);
            }
            throw $error;
        }
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('status');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['identity' => 'required|string|max:190', 'password' => 'required|string|max:72']);
        $identity = strtolower($data['identity']);
        $key = 'login:'.hash('sha256', $identity.'|'.$request->ip());
        $ipKey = 'login-ip:'.hash('sha256', $request->ip());
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 35)) {
            $seconds = max(RateLimiter::availableIn($key), RateLimiter::availableIn($ipKey));
            throw ValidationException::withMessages(['identity' => "Coba lagi dalam {$seconds} detik."]);
        }
        $field = str_contains($identity, '@') ? 'email' : 'username';
        $panelLogin = $request->routeIs('admin.login.submit');
        $guard = Auth::guard($panelLogin ? 'admin' : 'web');
        $credentials = [$field => $identity, 'password' => $data['password']];
        if ($panelLogin) {
            $credentials['is_admin'] = true;
        }
        if (!$guard->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 120);
            RateLimiter::hit($ipKey, 120);
            throw ValidationException::withMessages(['identity' => 'Identitas atau password salah.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user = $guard->user();
        if ($panelLogin) {
            return redirect()->route('admin');
        }
        if ($user->needsWelcome()) {
            return redirect()->route('welcome');
        }
        return redirect()->route($user->canParticipate() ? 'feed' : 'status');
    }

    public function logout(Request $request)
    {
        $isAdmin = $request->routeIs('admin.logout');
        Auth::guard($isAdmin ? 'admin' : 'web')->logout();
        $request->session()->regenerate(true);
        return redirect()->route($isAdmin ? 'admin.login' : 'feed');
    }

    public function status(Request $request)
    {
        return $request->user()->needsWelcome() ? redirect()->route('welcome') : view('status');
    }

    public function retry(Request $request)
    {
        abort_unless($request->user()->status === 'rejected', 403);
        $request->validate(['ktm' => self::KTM]);
        $path = $request->file('ktm')->store('ktm', 'local');
        abort_unless($path, 500);
        try {
            $old = DB::transaction(function () use ($request, $path) {
                $user = User::lockForUpdate()->findOrFail($request->user()->id);
                abort_unless($user->status === 'rejected', 403);
                $old = $user->ktm;
                $user->update(['ktm' => $path, 'status' => 'pending', 'reason' => null]);
                return $old;
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
        if ($old) {
            Storage::disk('local')->delete($old);
        }
        return back()->with('notice', 'KTM baru masuk antrean verifikasi.');
    }
}
