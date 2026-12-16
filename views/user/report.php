<?php
head('Laporkan Barang', 'float');
?>

<section class="report-page page-section">

    <div class="report-heading page-heading">
        <h1>Buat Laporan Barang</h1>
        <p>
            Lengkapi Informasi Barang Secara Detail Agar
            Lebih Mudah Ditemukan Dan Diverifikasi.
        </p>
    </div>

    <?php if ($err): ?>
        <div class="err"><?= e($err) ?></div>
    <?php endif; ?>

    <div class="report-panel page-panel">

        <form method="post" enctype="multipart/form-data" id="reportForm">
            <?= csrf_field() ?>

            <div class="report-grid">

                <!-- KOLOM KIRI -->
                <div class="report-left">

                    <div class="report-type">
                        <button
                            type="button"
                            class="report-type-btn <?= $f['jenis'] === 'hilang' ? 'active' : '' ?>"
                            data-type="hilang">
                            Barang Hilang
                        </button>

                        <button
                            type="button"
                            class="report-type-btn <?= $f['jenis'] === 'temuan' ? 'active' : '' ?>"
                            data-type="temuan">
                            Temuan Barang
                        </button>

                        <input
                            type="hidden"
                            name="jenis"
                            id="jenis"
                            value="<?= e($f['jenis']) ?>">
                    </div>

                    <div class="report-field">
                        <label for="nama_barang">Nama Barang<span>*</span></label>
                        <input
                            type="text"
                            id="nama_barang"
                            name="nama_barang"
                            maxlength="120"
                            value="<?= e($f['nama_barang']) ?>"
                            placeholder="Contoh: Tumbler Cokelat, Kunci KTM, atau Kartu Identitas"
                            required>
                    </div>

                    <div class="report-field">
                        <label for="lokasi">Lokasi Kejadian<span>*</span></label>
                        <input
                            type="text"
                            id="lokasi"
                            name="lokasi"
                            maxlength="180"
                            value="<?= e($f['lokasi']) ?>"
                            placeholder="Contoh: Ruang Kelas GIK Lantai 2, Fakultas, atau Parkiran Motor"
                            required>
                    </div>

                    <div class="report-field">
                        <label for="tanggal_kejadian">Tanggal/Perkiraan Waktu<span>*</span></label>
                        <input
                            type="date"
                            id="tanggal_kejadian"
                            name="tanggal_kejadian"
                            value="<?= e($f['tanggal_kejadian']) ?>"
                            max="<?= date('Y-m-d') ?>"
                            required>
                    </div>

                    <div class="report-field">
                        <label for="deskripsi">Deskripsi & Ciri Khusus Barang<span>*</span></label>
                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            rows="5"
                            maxlength="2000"
                            placeholder="Jelaskan warna, bentuk, ukuran, atau ciri khusus lainnya. Semakin detail informasi yang diberikan, semakin mudah barang ditemukan."
                            required><?= e($f['deskripsi']) ?></textarea>
                    </div>

                    <p class="report-note">
                        Hindari mencantumkan informasi sensitif pada
                        barang temuan. Informasi khusus dapat digunakan
                        sebagai bukti verifikasi klaim.
                    </p>

                </div>

                <!-- KOLOM KANAN -->
                <div class="report-right">

                    <div class="report-field">
                        <label for="foto">Unggah Foto Barang<span>*</span></label>

                        <div class="report-upload">
                            <input
                                type="file"
                                id="foto"
                                name="foto"
                                accept=".jpg,.jpeg,.png"
                                required>

                            <span class="upload-symbol">+</span>
                            <strong>Pilih Foto Barang</strong>
                            <small>JPG atau PNG, maksimal 5 MB</small>
                        </div>

                        <p class="upload-info">
                            Format JPG, PNG. Pastikan foto terlihat jelas.
                        </p>
                    </div>

                    <div class="report-field">
                        <label for="kategori">Kategori Barang<span>*</span></label>

                        <select id="kategori" name="kategori" required>
                            <option value="">Pilih Kategori Barang</option>

                            <?php foreach ($kategoriOptions as $value => $label): ?>
                                <option
                                    value="<?= e($value) ?>"
                                    <?= $f['kategori'] === $value ? 'selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="report-preview-section">
                        <label>Pratinjau Gambar<span>*</span></label>

                        <div class="report-preview" id="reportPreview">
                            <span id="previewPlaceholder">
                                Gambar belum dipilih
                            </span>

                            <img
                                id="previewImage"
                                src=""
                                alt="Pratinjau foto barang"
                                hidden>
                        </div>

                        <div class="report-thumbnail" id="reportThumbnail">
                            <div class="thumbnail-empty">Foto 1</div>
                        </div>
                    </div>

                    <div class="report-actions">
                        <a
                            href="<?= BASE ?>/pengguna/index.php"
                            class="report-cancel">
                            Batalkan
                        </a>

                        <button type="submit" class="report-submit">
                            Kirim Laporan
                        </button>
                    </div>

                </div>

            </div>

        </form>

    </div>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const jenisInput = document.getElementById('jenis');
    const typeButtons = document.querySelectorAll('.report-type-btn');

    typeButtons.forEach(function (button) {
        button.addEventListener('click', function () {

            jenisInput.value = this.dataset.type;

            typeButtons.forEach(function (item) {
                item.classList.remove('active');
            });

            this.classList.add('active');
        });
    });

    const fotoInput = document.getElementById('foto');
    const previewImage = document.getElementById('previewImage');
    const placeholder = document.getElementById('previewPlaceholder');
    const thumbnail = document.getElementById('reportThumbnail');

    fotoInput.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) {
            previewImage.hidden = true;
            previewImage.src = '';
            placeholder.hidden = false;
            thumbnail.innerHTML = '<div class="thumbnail-empty">Foto 1</div>';
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/png'];

        if (!allowedTypes.includes(file.type)) {
            alert('Foto harus berformat JPG atau PNG.');
            this.value = '';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('Ukuran foto maksimal 5 MB.');
            this.value = '';
            return;
        }

        const imageUrl = URL.createObjectURL(file);

        previewImage.src = imageUrl;
        previewImage.hidden = false;
        placeholder.hidden = true;

        thumbnail.innerHTML = '';

        const smallImage = document.createElement('img');
        smallImage.src = imageUrl;
        smallImage.alt = 'Foto barang yang dipilih';

        thumbnail.appendChild(smallImage);
    });

});
</script>

<?php foot(); ?>
