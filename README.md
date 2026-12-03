# Masjid Miftahul-Khair

## Login Google, nomor HP, dan pemulihan kata sandi

Autentikasi memakai Firebase Authentication dan memerlukan PHP 8.1+ dengan ekstensi PDO MySQL, cURL, dan OpenSSL. Tanpa konfigurasi Firebase, tombol login baru tetap nonaktif; login pengurus lama tetap tersedia.

1. Buat proyek Firebase dan aplikasi Web, lalu aktifkan penyedia **Google**, **Phone**, dan **Email/Password** di Authentication.
2. Tambahkan domain situs ke **Authorized domains** Firebase. Phone OTP juga memerlukan pengaturan reCAPTCHA dan kuota SMS Firebase.
3. Atur environment server berikut sebelum menjalankan Apache/PHP:
   - `FIREBASE_API_KEY`
   - `FIREBASE_AUTH_DOMAIN`
   - `FIREBASE_PROJECT_ID`
   - `FIREBASE_APP_ID`
   - `FIREBASE_MESSAGING_SENDER_ID`
4. Aktifkan template email verifikasi dan reset kata sandi di Firebase Authentication. Tautan **Lupa sandi?** mengirim email reset Firebase untuk akun email/kata sandi.
5. Untuk mengizinkan login pengurus baru, isi email terverifikasi dan/atau nomor HP terverifikasi pada baris admin yang sesuai di tabel `admin`. Contoh:

   ```sql
   UPDATE admin
   SET email = 'pengurus@example.org', no_hp = '+628123456789'
   WHERE username = 'nama-pengurus';
   ```

   Akun Google atau nomor HP harus sama dengan salah satu kontak tersebut. Pengurus tidak dapat mendaftarkan dirinya sendiri melalui formulir jamaah.
6. Jamaah dapat mendaftar dengan email/password (setelah verifikasi email), Google, atau nomor HP. Data login baru akan ditautkan ke data jamaah yang email/nomor HP-nya cocok; jika belum ada, data jamaah baru dibuat. Jamaah diarahkan ke beranda publik dan tidak mendapat akses ke dashboard pengurus.

`php/koneksi.php` menambahkan kolom Firebase yang diperlukan secara otomatis pada database lama tanpa menghapus data. Alternatifnya, database baru dapat dibuat dari `database.sql`.
