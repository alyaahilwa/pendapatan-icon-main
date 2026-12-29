# Pendapatan Icon+

Dashboard pendapatan dan penjualan PT PLN Icon Plus SBU Regional Sumbagsel.

## Persyaratan

- PHP 8.3 atau lebih baru dan Composer
- MySQL
- Node.js dan npm

## Menjalankan aplikasi

1. Salin `.env.example` menjadi `.env`, lalu sesuaikan kredensial MySQL. Database default: `db_pendapatan_icon`.
2. Instal dependensi dan buat application key:

   ```powershell
   composer install
   php artisan key:generate
   npm install
   ```

3. Jalankan migrasi dan build aset:

   ```powershell
   php artisan migrate
   npm run build
   ```

4. Jalankan server lokal:

   ```powershell
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`.

## Workbook sumber

Halaman `/admin/upload-excel` menerima file `.xlsx` atau `.xls` maksimal 100 MB. Keenam sheet data berikut wajib ada:

| Sheet sumber | Tabel |
| --- | --- |
| `LK Jan-Nov` | `lk_transactions` |
| `PLN Aktif` | `pln_aktifs` |
| `Publik Aktif` | `publik_aktifs` |
| `List BAA Open` | `baa_opens` |
| `SO Open` | `so_opens` |
| `Potensi Publik` | `potensi_publiks` |

Heading Excel asli dipetakan ke kolom terstruktur dan disimpan juga sebagai `raw_data` agar kolom aktif tambahan tidak hilang. Sheet ringkasan `Pivot`, `Summary Publik`, `MARDONI`, dan `Picture` dilewati. Setiap sheet diproses dengan chunk dan batch sampai 1.000 baris; upload mengganti data sumber dalam satu transaksi. Jika proses gagal, data sebelumnya tetap utuh.

Nama segmen dinormalisasi menjadi `PLN` atau `PUBLIK`; nama sales menjadi uppercase dan alias `ELIO CAESAR` disatukan dengan `ELIO CESAR HUTAGAOL`. Target awal 2026 disediakan melalui migration dan tidak menimpa nilai target yang sudah ada.

Dashboard menghitung realisasi Jan sampai bulan yang dipilih (maksimum November), recurring Desember dari layanan aktif yang masih berlaku pada akhir Desember 2026, BAA/SO Open dari kolom `SELISIH`, AS IS, prognosa, dan persentase target. Data prognosa BAA/SO mengikuti nilai `SELISIH` dari workbook.

## Validasi

Jalankan pengujian dengan `php artisan test`.

## Validasi

Jalankan pengujian dengan `php artisan test`.
