<?php

use App\Models\User;
use App\Services\MessageCleanup;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('sepens:admin {username} {--reset}', function () {
    $username = strtolower($this->argument('username'));
    $existing = User::whereUsername($username)->first();
    if ($this->option('reset') && !$existing) {
        $this->error('Akun tidak ditemukan.');
        return 1;
    }
    if (!$this->option('reset') && $existing) {
        $this->error('Nama sudah digunakan.');
        return 1;
    }
    $password = $this->secret('Kata sandi baru');
    $validator = Validator::make(compact('username', 'password'), [
        'username' => ['required', 'regex:/^[a-z0-9_]{3,24}$/D'],
        'password' => ['required', 'string', 'min:12', fn ($a, $v, $fail) => strlen($v) > 72 ? $fail('Password maksimal 72 byte.') : null],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());
        return 1;
    }
    if ($existing) {
        $existing->update(['password' => $password, 'remember_token' => null]);
    } else {
        User::create([
            'username' => $username, 'password' => $password, 'real_name' => 'Admin Sepens',
            'is_admin' => true, 'status' => 'approved',
        ]);
    }
    $this->info('Kata sandi disimpan.');
    return 0;
});

Artisan::command('sepens:cleanup-messages {--dry-run : Tampilkan perkiraan tanpa menghapus}', function (MessageCleanup $cleanup) {
    $dryRun = (bool) $this->option('dry-run');
    $count = $cleanup->run($dryRun);
    $label = $dryRun ? 'Perkiraan penghapusan' : 'Penghapusan selesai';
    $this->info("{$label}. Menfess: {$count['posts']}. Komentar: {$count['comments']}.");
})->purpose('Bersihkan menfess dan komentar sesuai umur dan batas jumlah');

Schedule::command('sepens:cleanup-messages')->hourly();
