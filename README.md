# Dawend Coffee — Website CRUD Fase 4

Aplikasi web sederhana untuk **proses bisnis transaksi pemesanan dan penjualan** Dawend Coffee. Dibangun menggunakan PHP Native (PDO) dan PostgreSQL, mengikuti struktur fisik Fase 3.

## Fitur

- Dashboard: jumlah pesanan hari ini, omzet hari ini, pesanan diproses, dan pesanan disajikan.
- Read: daftar transaksi, pencarian berdasarkan ID/kasir/cabang, filter status, dan detail transaksi.
- Create: membuat pesanan dengan satu atau lebih item; validasi shift, kasir, cabang, meja, tipe pesanan, dan harga aktif.
- Update: memperbarui status pesanan, metode pembayaran, diskon, pajak, dan service charge. Waktu saji otomatis dicatat ketika status menjadi `DISAJIKAN`.
- Delete: menghapus pesanan dengan konfirmasi; detail ikut terhapus melalui FK `ON DELETE CASCADE` dari Fase 3.
- Menggunakan prepared statements melalui PDO.

## Kesesuaian dengan database Fase 3

Aplikasi memanfaatkan tabel `PESANAN`, `DETAIL_PESANAN`, `SHIFT`, `CABANG`, `PEGAWAI`, `MEJA`, `MENU`, dan `RIWAYAT_HARGA`. Tidak membuat skema baru dan tidak memerlukan tabel tambahan. Query ditulis menggunakan nama identifier PostgreSQL tanpa tanda kutip (sehingga mengikuti perilaku PostgreSQL yang melipat nama identifier menjadi huruf kecil).

> Catatan: Fase 2 dan Fase 3 memakai proyek **Dawend Coffee**, sedangkan dokumen Fase 1 yang diberikan berjudul **Cafe Senja**. Website ini mengikuti skema Dawend Coffee pada Fase 2/3 karena Fase 4 mensyaratkan penggunaan database Fase 3.

## Persiapan

1. Pastikan PostgreSQL aktif dan database `dawend_coffee` sudah dibuat.
2. Jalankan skrip CREATE TABLE dan INSERT dari **Lampiran Fase 3** pada database tersebut. Aplikasi mengharapkan data master seperti cabang, pegawai berkategori kasir, shift, meja, menu, dan harga aktif sudah tersedia.
3. Pastikan PHP memiliki ekstensi `pdo_pgsql` aktif. Pada `php.ini`, aktifkan (hapus `;` di depan) jika tersedia:
   ```ini
   extension=pdo_pgsql
   extension=pgsql
   ```
   Restart Apache/PHP setelah mengubah `php.ini`.
4. Edit `config/database.php`:
   ```php
   $host = '127.0.0.1';
   $port = '5432';
   $dbname = 'dawend_coffee';
   $user = 'postgres';
   $password = 'password_postgresql_anda';
   ```
5. Letakkan folder `dawend-coffee-web` di document root web server, misalnya `C:\xampp\htdocs\`.
6. Jalankan Apache dari XAMPP, lalu buka:
   `http://localhost/dawend-coffee-web/`

### Alternatif menjalankan dengan PHP built-in server

Dari terminal pada folder proyek:

```bash
php -S localhost:8000
```

Lalu buka `http://localhost:8000`.

## Skenario demo

1. Buka Dashboard.
2. Pilih **Buat Pesanan**.
3. Pilih shift dan kasir dari cabang yang sama.
4. Pilih tipe `DINE_IN` lalu pilih meja, atau pilih `TAKEAWAY`/`ONLINE`.
5. Tambahkan item menu. Pilih varian menu dan ukuran akan terisi otomatis; harga aktual divalidasi dari `RIWAYAT_HARGA` saat transaksi disimpan.
6. Simpan pesanan. Aplikasi membuat satu record `PESANAN` dan beberapa record `DETAIL_PESANAN` dalam satu transaksi database.
7. Dari halaman detail, pilih **Edit Pesanan** dan ubah status menjadi `DIPROSES`, lalu `DISAJIKAN`.
8. Kembali ke daftar transaksi untuk mencoba pencarian, filter, dan Delete.

## Catatan implementasi

- Kode pesanan dan pembayaran dibuat otomatis dalam format `PSNxx` dan `PAYxxxxx`, sesuai panjang kolom Fase 3. Untuk penggunaan produksi, sebaiknya ganti generator ini dengan PostgreSQL sequence agar lebih kuat untuk transaksi serentak.
- Aplikasi ini merupakan demonstrator CRUD untuk kebutuhan tugas, belum memiliki autentikasi/login dan pembatasan hak akses per peran.
- Total dihitung dari detail item (`jumlah × hargaSatuan`) dikurangi diskon lalu ditambah pajak dan service charge. Nilai harga satuan disalin ke detail agar riwayat transaksi tidak berubah ketika harga menu diperbarui.
- Jika dropdown kosong, periksa apakah skrip INSERT Fase 3 sudah dijalankan dan apakah ada shift/kasir/menu/harga yang tersedia.
