# FindCampus (PHP + MySQL)
Layanan laporan barang hilang/temuan dan klaim barang di lingkungan kampus. Dua peran: **admin** dan **pengguna**.

## Cara menjalankan
1. Aktifkan MySQL (XAMPP/Laragon) dan install PHP 8.1+.
2. Import `database.sql` (phpMyAdmin > Import). Jika database sudah pernah dibuat, import ulang file ini agar tabel laporan dan klaim ikut dibuat. Data kartu identitas lama tetap dipertahankan; FindCampus memakai data civitas untuk verifikasi identitas pengguna.
3. Cek `config.php` (user MySQL default `root`, tanpa password).
4. Buka folder ini di VS Code, tekan `Ctrl+Shift+B` (menjalankan `php -S localhost:8000`).
   Atau taruh folder di `htdocs` XAMPP dan buka `http://localhost/unila_id/`.
5. Buka `http://localhost:8000/install.php` sekali untuk membuat admin, lalu **hapus install.php**.
   Login admin: `admin@unila.ac.id` / `admin123` (segera ganti).

## Alur
- Pengguna: daftar dengan email dan nomor induk kampus > menunggu persetujuan akun > laporkan barang hilang/temuan > pantau status > ajukan klaim.
- Admin: setujui/tolak akun, laporan, dan klaim; lihat statistik dan riwayat; cari/filter aktivitas.
