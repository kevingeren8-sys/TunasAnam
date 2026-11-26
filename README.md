# TokoFlow

Aplikasi kasir (POS) berbasis web untuk **toko grosir sparepart motor**. Dibuat dengan Laravel dan
dijalankan di server sendiri (komputer toko atau server lokal).

## Fitur

- **Login dengan username** dan dua peran:
  - **Admin**: mengelola semuanya.
  - **Kasir**: hanya menjalankan transaksi.
- **Produk**: dibuat cukup dengan SKU (teks, boleh diawali 0) dan nama. **HET** (harga pricelist), stok
  dan modal terisi lewat Barang Masuk. Harga jual umum diatur terpisah.
- **Supplier & Barang Masuk**:
  - Satu faktur supplier diinput sebagai satu transaksi.
  - Harga beli bisa diisi langsung atau sebagai **HET − diskon supplier** (boleh koma, misalnya 32,5%).
  - Mode PPN per faktur: belum termasuk, sudah termasuk, atau tanpa PPN.
  - HET baru di faktur otomatis memperbarui HET produk.
  - Barang yang belum ada di sistem bisa langsung dibuat dari baris faktur (**+ Produk baru**).
- **Stok FIFO**:
  - Setiap barang masuk menjadi satu batch dengan modalnya sendiri.
  - Penjualan mengambil batch tertua, dan HPP tercatat per item.
  - Void mengembalikan stok ke batch asalnya.
- **Penyesuaian stok** (rusak, hilang, selisih hitung) dengan alasan wajib diisi.
- **Customer**:
  - Punya diskon default.
  - Harga terakhir per barang diingat dan otomatis mengikuti kenaikan HET.
- **Kasir**:
  - Pilih pembeli (Umum atau customer).
  - Diskon per baris bisa dipilih dari daftar atau diisi sendiri.
  - Harga manual (khusus admin).
  - Tombol "Bulatkan" ke atas ke Rp 1.000.
  - Pengaman harga: kasir tidak bisa menjual terlalu murah tanpa persetujuan admin.
  - Struk.
- **Riwayat penjualan**: kasir hanya melihat penjualannya sendiri, admin melihat semua. Bisa dicari per no. struk atau nama pembeli. Void khusus admin.
- **Dashboard admin**:
  - Omzet, laba kotor, dan margin untuk hari ini, minggu ini, bulan ini, dan tahun ini.
  - Grafik harian.
  - Ringkasan PPN keluaran vs masukan.
- **Laporan PPN Masukan** per bulan.

## Teknologi

- Laravel 13, PHP 8.3+ (dikembangkan di 8.5), PostgreSQL.
- Tampilan Blade (server-rendered) dengan template **Vuexy** versi ramping (Bootstrap 5 + SCSS, di-build dengan Vite).
- Test memakai PHPUnit (SQLite in-memory).

> **Lisensi Vuexy:** CSS, JS, dan desain Vuexy di `resources/assets` berlisensi komersial (Envato).
> Simpan repository ini sebagai **private**, dan jangan sebarkan aset tersebut.

## Instalasi

Yang dibutuhkan: PHP 8.3+, Composer, Node.js 20+, dan PostgreSQL.

```bash
git clone <url-repo> TokoFlow && cd TokoFlow
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Lalu atur `.env`:

```dotenv
APP_NAME=TokoFlow
APP_ENV=production
APP_DEBUG=false
APP_URL=http://alamat-server-toko

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=tokoflow
DB_USERNAME=...
DB_PASSWORD=...
```

Setelah itu jalankan:

```bash
php artisan migrate
npm run build
php artisan app:create-admin
```

`app:create-admin` menanyakan username dan password admin pertama. Password diketik tersembunyi dan
tidak pernah disimpan di `.env`. Akun kasir dibuat dari menu **Pengguna** setelah login sebagai admin.

Kalau ingin mencoba dengan data contoh (sparepart, supplier, customer, dan faktur barang masuk):

```bash
php artisan db:seed --class=SampleSparepartSeeder
```

## Perintah harian

| Perintah | Fungsi |
|---|---|
| `php artisan serve` | Menjalankan server pengembangan (http://localhost:8000) |
| `npm run dev` / `npm run build` | Build aset tampilan |
| `php artisan migrate` | Menjalankan migration database |
| `php artisan test` | Menjalankan semua test |
| `vendor/bin/pint` | Merapikan format kode |
| `php artisan app:create-admin` | Membuat akun admin baru |

## Struktur singkat

- `app/Services`: logika bisnis (`StockService`, `PurchaseService`, `PricingService`, `SaleService`, `SalesReportService`, …)
- `app/Http/Controllers`: controller tipis
- `app/Http/Requests`: semua validasi
- `app/Enums`: role, status, jenis pergerakan stok, mode PPN, dan lainnya
- `config/pos.php`: tarif PPN, pilihan diskon, dan kelipatan pembulatan
- `resources/views`: tampilan Blade, dengan komponen di `resources/views/components`
- `tests/Feature`: test per alur utama

Aturan bisnis lengkap (FIFO, PPN, urutan prioritas harga, dan lainnya) ada di [CLAUDE.md](CLAUDE.md).

## Aturan penting

- Uang selalu disimpan sebagai bilangan bulat Rupiah. Diskon disimpan dalam basis poin (37,5% = 3750).
- Stok hanya berubah lewat `StockService`, di dalam satu transaksi database, dan selalu tercatat di riwayat stok.
- Penjualan yang sudah selesai tidak pernah diubah atau dihapus. Pembatalan dilakukan lewat **void**.
- Jangan pernah commit `.env` atau backup database (`storage/app/private/backups`).
