# NETZONE – Internet Café Management System

Aplikasi manajemen warnet berbasis PHP Native + MySQL + PDO. UI menggunakan Bootstrap 5, Bootstrap Icons, Chart.js, dan JavaScript.

## Kebutuhan
- Laragon (Apache + MySQL)
- PHP 8.1+ (disarankan 8.2)
- MySQL 8.0+ atau MariaDB versi kompatibel
- Browser modern

## Instalasi di Laragon
1. Ekstrak folder `warnet-management` ke `C:/laragon/www/`.
2. Jalankan Apache dan MySQL melalui Laragon.
3. Buka `http://localhost/phpmyadmin`.
4. Import file `database/warnet_management.sql`. File ini membuat database `warnet_management`.
5. Periksa `config/database.php`. Konfigurasi default Laragon: host `127.0.0.1`, user `root`, password kosong.
6. Buka `http://localhost/warnet-management/install.php` atau klik tombol **Daftar Admin** pada halaman Login Admin.
7. Isi nama, username, email, dan password untuk membuat akun administrator pertama.
8. Setelah pendaftaran berhasil, aplikasi otomatis masuk ke Dashboard Admin.

Tidak ada username/password default. Kredensial admin dibuat sendiri saat pendaftaran pertama.

**Keamanan:** Pendaftaran admin publik hanya dibuka selama belum ada akun admin. Setelah admin pertama dibuat, pendaftaran otomatis ditutup.

## Alur penggunaan (mode dashboard publik)
1. Pengunjung membuka `http://localhost/warnet-management/` dan langsung masuk ke Dashboard Pelanggan tanpa login.
2. Dashboard menampilkan status komputer dan paket internet aktif.
3. Pelanggan menekan **Mulai Penggunaan**, mengisi nama, memilih komputer, lalu mengonfirmasi billing.
4. Sistem membuat catatan pelanggan walk-in secara otomatis, memulai sesi, dan mengubah status komputer menjadi `in_use`.
5. Admin masuk melalui tombol kecil **Login Admin** pada dashboard pelanggan. Hanya akun ber-role `admin` yang dapat login.
6. Metode pembayaran dipilih pelanggan saat konfirmasi mulai sesi: Tunai atau QRIS.
7. Admin membuka menu **Billing / Sesi** untuk memantau timer dan menghentikan sesi. Invoice sudah tercatat sejak sesi dimulai.
8. Setelah sesi dihentikan, aplikasi menghitung durasi dari waktu server dan mengembalikan status komputer menjadi tersedia. Tunai dicatat lunas; QRIS menunggu verifikasi petugas di menu Transaksi.

## Catatan perhitungan billing
- Tarif reguler dihitung proporsional berdasarkan detik aktual: `tarif_per_jam × durasi_detik / 3600`, dibulatkan ke rupiah terdekat.
- Jika paket dipilih ketika sesi dimulai, harga paket yang tersimpan menjadi biaya tetap sesi; durasi aktual tetap dicatat.
- Waktu aplikasi memakai waktu server MySQL/PHP. Atur timezone server PHP ke `Asia/Jakarta` untuk konsistensi.
- PHP web tidak mengunci atau membuka desktop Windows. Hal tersebut memerlukan aplikasi agent/client lokal terpisah.

## Keamanan dan batasan
- Password disimpan dengan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Query database menggunakan PDO prepared statements.
- Form perubahan data menggunakan token CSRF.
- Output dinamis di-escape dengan `htmlspecialchars()`.
- Seluruh halaman administrasi dan endpoint pengelolaan dilindungi pemeriksaan role admin di sisi server.
- Dashboard pelanggan bersifat publik (tanpa login). Pelanggan walk-in otomatis dicatat di tabel `users` dengan username/email internal acak; akun ini bukan kredensial login pelanggan.
- Registrasi/login pelanggan, profil pelanggan, dan riwayat mandiri tidak digunakan dalam alur dashboard publik. Riwayat transaksi/sesi dapat dilihat petugas melalui dashboard admin.
- Upload avatar, reset password email, notifikasi realtime, export Excel/PDF, dan integrasi agent PC belum diaktifkan pada versi dasar ini.
- Booking mencegah benturan jadwal melalui pemeriksaan interval di aplikasi. Untuk penggunaan multi-admin dengan trafik tinggi, tingkatkan isolasi/locking database dan pertimbangkan tabel slot atau mekanisme lock khusus.
- Setelah mengimpor ulang SQL, data awal akan di-reset karena skrip SQL memakai `DROP TABLE`.

## Struktur utama
```text
warnet-management/
├── admin/
│   ├── bookings/
│   ├── computers/
│   ├── customers/
│   ├── packages/
│   ├── reports/
│   ├── sessions/
│   ├── transactions/
│   └── dashboard.php
├── assets/css/
├── assets/js/
├── auth/
├── config/
├── customer/
├── database/
└── includes/
```

## Pengujian manual yang disarankan
1. Import database, jalankan `install.php`, lalu hapus file `install.php`.
2. Buka halaman utama. Pastikan dashboard pelanggan tampil tanpa meminta login.
3. Klik **Pilih** pada komputer, isi nama, pilih paket (opsional), dan pilih Tunai atau QRIS.
4. Pastikan komputer berubah menjadi `in_use`, timer tampil di menu Billing / Sesi, dan invoice pending muncul di dashboard admin serta Transaksi.
5. Klik **Login Admin** pada dashboard pelanggan dan login dengan akun administrator.
6. Hentikan sesi melalui menu Billing / Sesi. Tunai otomatis dicatat lunas; QRIS akan berstatus menunggu verifikasi.
7. Untuk QRIS, buka menu Transaksi dan tekan tombol konfirmasi lunas setelah petugas memeriksa pembayaran.
8. Periksa laporan dan cetak struk.
8. Uji bahwa username/password pelanggan biasa tidak dapat digunakan pada halaman Login Admin.
9. Pastikan pelanggan tidak dapat membuka URL admin tanpa sesi administrator.


## Revisi dashboard publik, booking, dan metode pembayaran

Jika Anda memperbarui instalasi NETZONE yang sudah memiliki data:
1. Backup database `warnet_management` terlebih dahulu melalui phpMyAdmin (Export).
2. Timpa file project lama dengan isi ZIP revisi ini.
3. Buka phpMyAdmin, pilih database `warnet_management`, menu Import, lalu import `database/migration_dashboard_billing_booking.sql` **satu kali**. Migrasi ini tidak menghapus data.
4. Refresh browser dengan Ctrl+F5.

Jika memasang dari database baru, cukup import `database/warnet_management.sql` yang sudah mencakup kolom dan metode pembayaran baru. Jangan menjalankan file migrasi lagi setelah import database baru.

### Perubahan
- URL utama selalu membuka dashboard pelanggan tanpa login. Login admin tetap terpisah melalui tombol Login Admin.
- Dashboard pelanggan diperbarui dengan hero, kartu status PC, pencarian komputer, kartu paket, formulir booking, daftar booking sesi browser, dan modal billing yang memilih Tunai atau QRIS.
- Booking publik tercatat sebagai pelanggan walk-in. Daftar booking yang tampil di dashboard publik hanya booking yang dibuat dari sesi browser yang sama; admin tetap melihat semua booking.
- Transaksi dibuat sebagai invoice pending saat billing dimulai, sehingga langsung terlihat di halaman Transaksi dan dashboard admin. Saat sesi dihentikan, nominal final dihitung dan invoice diperbarui.
- Pembayaran Tunai ditandai lunas saat petugas menghentikan sesi. Pembayaran QRIS tetap pending sampai petugas memverifikasi penerimaan QRIS lalu menekan tombol konfirmasi lunas di menu Transaksi.
- QRIS pada versi ini adalah pencatatan metode pembayaran, belum terhubung ke payment gateway dan belum membuat QR dinamis.
- Grafik admin selalu menampilkan rentang 7 hari dan 6 bulan (termasuk nilai nol), dan dua grafik Pertumbuhan Pelanggan serta Jumlah Sesi per Komputer dihapus dari dashboard utama.
- Laporan penggunaan komputer menghitung sesi selesai dan sesi yang masih berjalan.
- Form Tambah Data Baru di Manajemen Pelanggan dihilangkan; daftar pelanggan tetap dapat diedit/nonaktifkan.

### Catatan booking
Booking dapat diajukan langsung dari dashboard pelanggan tanpa login. Daftar booking pada dashboard publik hanya menampilkan booking yang dibuat dari sesi browser yang sama; admin tetap melihat semua booking. Booking dicek terhadap booking lain dan sesi komputer yang sudah tercatat. Admin menyetujui/menolak booking di menu Booking. Saat petugas memulai billing untuk pelanggan dan komputer yang memiliki booking approved yang sedang berlaku, sistem menandai booking tersebut selesai.

### Catatan QRIS
Pilihan QRIS pada versi ini menyimpan metode pembayaran dan membuat transaksi berstatus menunggu sampai petugas menekan konfirmasi lunas. Belum ada integrasi payment gateway, QR dinamis, atau verifikasi otomatis dari bank/e-wallet. Tampilkan QRIS merchant milik usaha melalui proses kasir yang sudah digunakan di lokasi.


## Pendaftaran administrator pertama
- Buka tombol **Login Admin** dari dashboard pelanggan.
- Klik **Daftar Admin** jika belum ada akun administrator.
- Isi nama lengkap, username, email, dan password (minimal 8 karakter).
- Password disimpan dengan `password_hash()`.
- Setelah pendaftaran sukses, pengguna otomatis masuk ke Dashboard Admin.
- Jika akun admin sudah ada, pendaftaran publik otomatis ditutup untuk mencegah pengunjung membuat akun administrator baru.
- `install.php` hanya mengarahkan ke halaman pendaftaran pertama; tidak lagi membuat kredensial default.

## Pengaturan akun administrator
Admin dapat membuka menu **Akun Admin** untuk mengubah username dan/atau password. Password saat ini wajib diverifikasi; password baru disimpan menggunakan `password_hash()`.
