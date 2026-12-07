# ID Civitas Unila (PHP + MySQL)
Penyimpanan KTM dan tanda pengenal dosen/karyawan/mahasiswa. Dua peran: **admin** dan **pengguna**.

## Cara menjalankan
1. Aktifkan MySQL (XAMPP/Laragon) dan install PHP 8.1+.
2. Import `database.sql` (phpMyAdmin > Import).
3. Cek `config.php` (user MySQL default `root`, tanpa password).
4. Buka folder ini di VS Code, tekan `Ctrl+Shift+B` (menjalankan `php -S localhost:8000`).
   Atau taruh folder di `htdocs` XAMPP dan buka `http://localhost/unila_id/`.
5. Buka `http://localhost:8000/install.php` sekali untuk membuat admin, lalu **hapus install.php**.
   Login admin: `admin@unila.ac.id` / `admin123` (segera ganti).

## Alur
- Pengguna: daftar > ajukan kartu + upload scan > menunggu verifikasi > bisa ubah selama belum disetujui.
- Admin: lihat semua kartu, cari/filter, setujui/tolak, tambah, ubah, hapus.
