# Sepens

Sepens adalah web menfess komunitas mahasiswa PENS. Pengunjung dapat membaca timeline. Mahasiswa mendaftar dengan nama samaran dan mengunggah KTM untuk diperiksa admin. Akun yang disetujui dapat mengirim menfess, memberi like, berkomentar, dan melapor.

## 1. Siapkan XAMPP dan Composer

- Gunakan XAMPP dengan PHP 8.2 atau lebih baru. Laravel 12 dan ekstensi `pdo_mysql`, `fileinfo`, `mbstring`, serta `openssl` digunakan proyek ini.
- Install Composer dari https://getcomposer.org/download/ jika perintah `composer --version` belum tersedia. Saat installer meminta lokasi PHP, pilih `C:\xampp\php\php.exe`. Buka ulang PowerShell setelah instalasi.
- Ekstrak proyek ke folder yang kamu miliki, misalnya `C:\Users\nama\Documents\sepens`. Folder tersebut harus langsung berisi `artisan` dan `composer.json`.
- Di panel XAMPP, klik **Start MySQL** dan **Start Apache**. Apache berguna untuk membuka phpMyAdmin. Aplikasi akan dijalankan dengan server lokal Laravel pada langkah 3.

## 2. Buat database

Buka http://localhost/phpmyadmin/ lalu buka tab **SQL** dan jalankan perintah berikut.

```sql
CREATE DATABASE IF NOT EXISTS sepens CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## 3. Pasang dependensi dan jalankan aplikasi

Buka PowerShell di folder berisi `artisan`. Tambahkan PHP XAMPP ke PATH untuk terminal tersebut.

```powershell
$env:Path = "C:\xampp\php;$env:Path"
php -v
composer install
Copy-Item .env.example .env
```

Jalankan `Copy-Item` hanya pada pemasangan pertama. Jika Composer sudah tersedia sebagai PHAR di komputer, `php path\ke\composer.phar install` dapat menggantikan `composer install`.

Buka `.env` dan sesuaikan pengaturan database. Ini contoh bawaan XAMPP lokal yang memakai port 3306 dengan akun root tanpa password.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sepens
DB_USERNAME=root
DB_PASSWORD=
```

Selanjutnya jalankan perintah berikut. Masukkan password admin pilihanmu saat diminta. Buat password minimal 12 karakter.

```powershell
php artisan key:generate
php artisan migrate
php artisan sepens:admin pengelola
php artisan serve --host=127.0.0.1 --port=8000
```

Buka http://127.0.0.1:8000/. Halaman admin ada di http://127.0.0.1:8000/admin setelah login menggunakan nama pengguna `pengelola`. CSS dan JavaScript berada di `public`, jadi npm tidak diperlukan. Biarkan terminal server tetap terbuka selama pengujian.

## 4. Coba alur mahasiswa dan admin

1. Dari jendela biasa, daftar dengan nama asli, nama samaran, password, dan contoh KTM JPG, PNG, atau PDF. Gunakan data dummy untuk mencoba fitur.
2. Buka jendela privat untuk login sebagai admin. Pilih **Verifikasi KTM**. Buka file KTM, lalu klik **Setujui**. Untuk menguji penolakan, tulis alasannya, klik **Tolak**, dan coba unggah ulang dari akun mahasiswa.
3. Muat ulang timeline mahasiswa. Isi tujuan, kategori, dan pesan. Pilih **Tampil sebagai Anonim** bila ingin menyembunyikan alias dari pembaca.
4. Dari panel admin, buka **Menfess** lalu klik **Tayangkan**. Mode awal adalah persetujuan manual. Di **Pengaturan**, pilih **Tayang otomatis** jika kiriman baru perlu langsung muncul.
5. Coba cari menfess, beri like, buka komentar, dan kirim laporan. Tab **Laporan** menampilkan laporan untuk ditinjau. Pakai tab **Menfess** atau **Komentar** untuk menyembunyikan atau menghapus konten.

Batas awal adalah 10–500 karakter. Pengiriman dibatasi tiga kiriman per akun dan IP dalam sepuluh menit, dengan batas per akun per jam yang dapat diubah. Pengguna yang berbagi IP juga berbagi kuota IP. Kamus bawaan merupakan contoh dan bisa ditambah dari panel pengaturan. Laporan pengguna dan antrean manual membantu menangani konteks yang luput dari kamus.

## Opsional · Layani Sepens langsung melalui Apache XAMPP

Setelah instalasi di atas selesai, tambahkan contoh berikut ke bagian akhir `C:\xampp\apache\conf\extra\httpd-vhosts.conf`. Ganti lokasi dengan folder proyek sebenarnya. Gunakan garis miring ke depan. Port 8081 bisa disesuaikan bila sudah dipakai.

```apache
Listen 127.0.0.1:8081
<VirtualHost 127.0.0.1:8081>
    ServerName localhost
    DocumentRoot "C:/Users/nama/Documents/sepens/public"
    <Directory "C:/Users/nama/Documents/sepens/public">
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
```

Pastikan `httpd.conf` memuat `conf/extra/httpd-vhosts.conf` dan mengaktifkan `mod_rewrite`. Ubah `APP_URL=http://127.0.0.1:8081` di `.env` lalu jalankan `php artisan config:clear`. Restart Apache dan buka http://127.0.0.1:8081/. Pada opsi ini, kamu dapat menghentikan `artisan serve`. Direktori yang disajikan Apache harus `public` supaya `.env` dan file KTM berada di luar akar web.

## Deploy ke hosting

1. Pilih PHP 8.2 atau lebih baru dengan dukungan Laravel 12, `pdo_mysql`, dan `fileinfo`. Arahkan document root domain ke direktori `public/` proyek. Beri proses PHP izin tulis ke `storage/` dan `bootstrap/cache/`.
2. Dari direktori proyek di hosting, gunakan `.env.example` sebagai dasar `.env` untuk instalasi baru. Atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke URL HTTPS domain, dan kredensial MySQL hosting. Untuk situs yang sudah berjalan, cadangkan database dan `storage/app/private` sebelum pembaruan.
3. Pasang dependensi dari lock file dengan `composer install --no-dev --optimize-autoloader`. Hanya jika `APP_KEY` kosong pada instalasi baru, jalankan `php artisan key:generate`. Pertahankan kunci yang sudah digunakan situs.
4. Jalankan `php artisan config:clear`, `php artisan migrate --force`, lalu `php artisan config:cache`. Untuk instalasi baru, buat akun pengelola dengan `php artisan sepens:admin pengelola` dan masukkan sandi saat diminta.
5. Atur PHP web ke `upload_max_filesize=50M` dan `post_max_size=52M` untuk mendukung lampiran 50 MB. Pastikan batas request web server juga mengizinkan ukuran tersebut. Jadwalkan `php artisan schedule:run` setiap menit dari direktori proyek agar Laravel menjalankan pembersihan otomatis sesuai jadwal.
6. Buka halaman utama dan `/admin/masuk`, lalu uji login, avatar, dan unggahan dengan data dummy.

## Struktur source code

| Lokasi | Fungsi |
| --- | --- |
| `routes/web.php` | Rute timeline, akun, interaksi, dan admin |
| `routes/console.php` | Perintah membuat admin dan reset password manual |
| `app/Http/Controllers/` | Validasi, autentikasi, unggahan, timeline, dan moderasi |
| `app/Http/Middleware/Role.php` | Pembatas akses admin dan mahasiswa terverifikasi |
| `app/Models/` | Model pengguna, menfess, reaksi, dan pengaturan |
| `database/migrations/` | Struktur tabel database |
| `resources/views/` | Tampilan Blade |
| `public/sepens.css`, `public/sepens.js` | Tampilan responsif, tema, dan interaksi |
| `storage/app/private/ktm/` | Penyimpanan privat KTM setelah ada unggahan |

## Jika muncul kendala

- **Could not find driver** · Aktifkan `extension=pdo_mysql` di `C:\xampp\php\php.ini` dan mulai ulang server.
- **Unknown database** atau **Connection refused** · Nyalakan MySQL di XAMPP dan cek nama database, port, serta kredensial di `.env`.
- **KTM 3 MB gagal diunggah** · Periksa `upload_max_filesize` minimal `3M` dan `post_max_size` minimal `8M` pada `php.ini`, lalu restart server yang dipakai.
- **Lampiran menfess atau komentar gagal diunggah** · Untuk menerima file hingga 50 MB, gunakan `upload_max_filesize = 50M` dan `post_max_size = 52M` pada `C:\xampp\php\php.ini`, lalu restart server PHP atau Apache yang melayani Sepens. Ukuran permintaan perlu ruang tambahan untuk data form.
- **Bootstrap cache / storage must be writable** · Jalankan dari folder hasil ekstrak yang dapat ditulis akun Windows yang menjalankan PHP. Pastikan `bootstrap/cache` dan `storage` tersedia.
- **Port 8000 terpakai** · Ganti port di perintah `serve` sekaligus URL pada `.env`, lalu jalankan `php artisan config:clear`.
- **Reset sandi** · Admin server bisa menjalankan `php artisan sepens:admin nama_samaran --reset` untuk akun yang sudah ada. Atur kontak yang tampil pada menu bantuan melalui `SEPENS_ADMIN_CONTACT` di `.env`.

## Privasi

Admin memeriksa KTM secara manual. Nama asli dan dokumen tidak dirender pada timeline. KTM disimpan privat dan hanya dilayani oleh rute berotorisasi admin. Jika pendaftar mengunggah ulang setelah ditolak, berkas sebelumnya dihapus setelah unggahan baru berhasil dicatat. Mode Anonim menyembunyikan alias dari pembaca. Relasi akun dengan kiriman tetap tersimpan untuk moderasi. Sebelum menggunakan KTM asli, tetapkan siapa yang dapat mengaksesnya dan berapa lama berkas disimpan.

Rujukan versi Laravel dan pengaturan direktori publik tersedia di https://laravel.com/docs/12.x/deployment.
