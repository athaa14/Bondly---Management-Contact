# Bondly (Laragon + PHP JSON API + MySQL + FPDF)

## Cara Menjalankan di Laragon
1. Buka **Laragon** lalu klik **Start All** (pastikan Apache dan MySQL 8.0+ berjalan).
2. Import database:
   - Klik tombol **Database** di Laragon (HeidiSQL) atau buka terminal Laragon, lalu jalankan isi file `sql/schema.sql`.
3. Cek konfigurasi koneksi database di `config/database.php` (default Laragon: host `127.0.0.1`, port `3306`, user `root`, password kosong `''`, database `sistem_manajemen_kontak`).
4. Pastikan library **FPDF** tersedia di `lib/fpdf/fpdf.php` beserta folder `lib/fpdf/font/`.
5. Buka di browser:
   - `http://sistem-manajemen-kontak.test/` (jika Auto Virtual Hosts Laragon aktif), atau
   - `http://localhost/sistem-manajemen-kontak/`

## Tampilan
Halaman menggunakan Tailwind CSS melalui Play CDN, sehingga tidak perlu menjalankan proses build untuk penggunaan lokal. Koneksi internet diperlukan agar utility Tailwind termuat. Untuk deployment produksi, gunakan Tailwind CLI untuk menghasilkan CSS statis yang hanya berisi class yang dipakai aplikasi.

Navigasi **Direktori kontak** dan **Tambah kontak** tersedia di sidebar. Tombol **Kontak baru** dan **Tambah kontak** membuka halaman formulir khusus, bukan popup. Antarmuka menggunakan palet krem dan biru dengan garis tegas serta aksen pixel.
