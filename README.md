# SPK Cabang Dealer

Aplikasi kantor pusat untuk membandingkan kinerja cabang dengan SAW dan TOPSIS. Cabang dinilai berdasarkan data transaksi. Admin Pusat membuat seluruh akun melalui menu **Kelola pengguna**.

| Fitur | Admin Pusat | Pimpinan Pusat |
| --- | --- | --- |
| Dasbor, peringkat, perbandingan, dan PDF | Ya | Ya |
| Uji sensitivitas dan simulasi sementara | Ya | Ya |
| Impor Excel, simpan kriteria dan bobot, hitung ulang | Ya | — |
| Kelola pengguna dan riwayat perhitungan | Ya | — |

## Menjalankan

1. Siapkan PHP 8.2+, Composer, Node.js, dan Python. Aktifkan pdo_sqlite untuk SQLite atau pdo_mysql untuk MySQL.
2. Salin .env.example menjadi .env. Isi SPK_ADMIN_EMAIL, SPK_ADMIN_PASSWORD, SPK_PIMPINAN_EMAIL, dan SPK_PIMPINAN_PASSWORD. Gunakan dua email berbeda dan kata sandi 12–72 byte. Isi MAIL_* agar tautan reset bisa dikirim melalui email.
3. Jalankan dari folder proyek.

```sh
composer install
python -m pip install -r python-service/requirements.txt
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

4. Buka http://127.0.0.1:8000. Masuk sebagai Admin Pusat dan buka **Impor** untuk mengunggah workbook .xlsx dengan data transaksi di Sheet1. Gunakan SPK_PYTHON untuk menunjuk executable Python yang memuat openpyxl jika Python bawaan terminal berbeda.
5. Jalankan `php artisan test` untuk memeriksa hak akses, simulasi, dan unduhan PDF.

Untuk proyek yang sudah berjalan, jalankan `composer install` dan `php artisan migrate`. Migrasi mempertahankan akun admin lama dan riwayat perhitungan. Akun lama selain admin dinonaktifkan dengan peran Pimpinan Pusat. Admin Pusat dapat mengaktifkan kembali akun yang memang milik kantor pusat.

## Penilaian

Pembinaan mengikuti tiga peringkat terbawah SAW. Ringkasan kriteria terkuat dan terlemah membandingkan nilai dengan rata-rata cabang, mengoreksi arah penilaian dan membaginya dengan rentang nilai kriteria agar satuan berbeda bisa dibandingkan.

Admin Pusat dapat mengubah nama, arah penilaian, dan bobot enam kriteria. Metrik mengikuti definisi C1–C6. Total bobot harus 100%. Perubahan bobot berlaku saat impor atau hitung ulang berikutnya. Riwayat menyimpan bobot yang dipakai dan akun pembuat perhitungan. Simulasi sensitivitas hanya berlaku pada hasil yang ditampilkan di halaman tersebut.

Evaluasi juga dapat dijalankan dari terminal dengan email Admin Pusat aktif.

```sh
php artisan spk:evaluate-workbook ../showroom_mobil_10cabang_10k.xlsx --user=admin@spk.test
```

Gunakan opsi `--python` untuk mengganti executable Python khusus perintah tersebut.
