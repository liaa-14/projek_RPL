# FindCampus (PHP + MySQL)

Sistem pelaporan barang hilang/temuan dan klaim untuk civitas kampus. Aplikasi menggunakan PHP 8.1+, PDO, dan MySQL/MariaDB.

## Instalasi baru (XAMPP/Laragon)
1. Jalankan Apache dan MySQL.
2. Buat database `unila_id` atau import `database/database.sql` melalui phpMyAdmin. File tersebut membuat tabel dan akun admin bawaan tanpa mengganti akun yang sudah memakai email admin. Jika admin belum ada, aplikasi juga membuat akun bawaan saat koneksi pertama.
3. Periksa kredensial MySQL di `config/database.php` (default: `root` tanpa password).
4. Letakkan folder proyek di `htdocs` (XAMPP) atau `www` (Laragon), lalu buka `http://localhost/projek_RPL/` atau virtual host Laragon proyek.
   Untuk server PHP bawaan, jalankan `php -S localhost:8000` dari root proyek dan buka `http://localhost:8000/`.
5. Login admin: `admin@unila.ac.id` / `admin123`. Belum tersedia halaman ganti password; sebelum aplikasi dipublikasikan, lakukan reset terkontrol dengan `password_hash()` dan perbarui kolom `users.password_hash`. Untuk database lama, jalankan `install.php` hanya jika akun admin belum ada, lalu hapus file tersebut dari server.

## Deploy ke InfinityFree
1. Buat database MySQL dari panel akun InfinityFree. Catat host MySQL, nama database lengkap, username, dan password yang ditampilkan panel. Jangan gunakan `localhost` kecuali panel menyatakannya.
2. Salin `config/database.infinityfree.example.php` menjadi `config/database.infinityfree.php`, lalu isi empat nilai tersebut. File konfigurasi aktif ini diabaikan Git dan folder `config` sudah dibatasi dari akses web.
3. Unggah file proyek ke folder `htdocs` melalui FTP. Unggah juga `config/database.infinityfree.php` yang sudah diisi secara terpisah; jangan unggah file example sebagai konfigurasi aktif.
4. Pilih database hosting di phpMyAdmin InfinityFree lalu import ekspor SQL dari phpMyAdmin lokal Anda. Pastikan ekspor berasal dari database proyek yang benar.
5. Gunakan PHP 8.1+ dengan ekstensi `pdo_mysql` dan `fileinfo`. Pastikan folder `uploads` dapat ditulis oleh PHP. Foto kartu identitas disimpan di luar document root, sehingga PHP juga perlu izin membuat/menulis direktori privat di folder akun.
6. Setelah situs dapat dibuka, ganti password admin bawaan sebelum membagikan situs dan hapus `install.php` dari hosting. Gunakan HTTPS jika domain sudah mendukungnya.

## Memperbarui database lama
1. Cadangkan database terlebih dahulu; jangan hapus database lama.
2. Saat aplikasi dibuka, FindCampus otomatis menambahkan tabel/index fitur yang belum ada dan mempertahankan data lama. Pengguna database harus memiliki izin `CREATE` dan `ALTER`.
3. Jika muncul pesan bahwa pembaruan otomatis gagal, pilih database `unila_id` di phpMyAdmin lalu jalankan `database/migration.sql` menggunakan akun database yang memiliki izin tersebut. Skrip ini juga menambahkan laporan dan contoh percakapan untuk akun demo `penemu@gmail.com` dan `pencari@gmail.com` jika akun tersebut tersedia.
4. Tabel `civitas`, `kartu_identitas`, pengguna, laporan, dan klaim yang sudah ada tidak dihapus atau ditimpa.

## Alur aplikasi
- Pengguna mendaftar dengan foto kartu identitas JPG/PNG; akun dan kartu berstatus menunggu. Admin dapat melihat foto secara privat lalu menyetujui atau menolak melalui Verifikasi Pengguna.
- Pengguna yang disetujui dapat membuat laporan. Tanggal, panjang input, dan file gambar diperiksa di server; laporan menunggu verifikasi admin.
- Pengguna lain dapat mengajukan klaim aktif satu kali untuk laporan yang sama. Admin menerima/menolak klaim dalam transaksi; penerimaan menutup laporan dan menolak klaim lain yang masih menunggu.
- Notifikasi tersimpan per akun. Chat disimpan per percakapan dan laporan, dan hanya dapat dibuka oleh dua peserta.
- Laporan non-menunggu dapat diarsipkan pemilik/admin sesuai kewenangan. Klaim yang masih menunggu pada laporan yang diarsipkan ditolak dengan notifikasi; arsip dapat dikembalikan tanpa menghapus riwayat klaim atau pesan.

## Struktur kode
- `actions/` berisi pengendali permintaan dan alur fitur.
- `config/database.php` berisi konfigurasi koneksi database.
- `core/` berisi bootstrap, helper umum, dan penanganan unggah berkas.
- `database/` berisi skrip SQL, koneksi PDO, dan pembaruan skema.
- `models/` berisi akses data pengguna dan laporan.
- `views/` berisi template halaman, dikelompokkan menurut fitur.
- `admin/`, `pengguna/`, dan file PHP di root adalah URL kompatibilitas yang meneruskan ke `actions/`.
- `assets/` berisi stylesheet aplikasi.
- Folder `unila_id/` lama mengarahkan request ke root aplikasi agar URL terdahulu tetap berfungsi di Apache.

## Keamanan dan konfigurasi
- Ubah kredensial database di `config/database.php` sesuai instalasi Anda, gunakan HTTPS untuk deployment publik, dan hapus `install.php` setelah instalasi.
- Password disimpan dengan `password_hash()`. Formulir yang mengubah data memakai token CSRF; query data memakai PDO prepared statements.
- Pastikan ekstensi PHP `pdo_mysql` dan `fileinfo` aktif serta folder `uploads` dapat ditulis oleh web server.
- Foto kartu disimpan di direktori privat di luar document root; pastikan proses PHP dapat membuat dan membaca direktori tersebut.
