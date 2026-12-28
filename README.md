# Our Shop

Aplikasi Point of Sale (POS) dan manajemen toko sembako berbasis Laravel, Inertia.js, Vue 3, dan Tailwind CSS.

Our Shop membantu toko mengelola transaksi kasir, produk, stok, pembelian, supplier, laporan penjualan, pengeluaran, pengguna, dan pengaturan toko dalam satu aplikasi.

## Fitur

- Autentikasi pengguna dan status akun aktif/nonaktif
- Dashboard ringkasan penjualan, produk, kategori, dan stok menipis
- Kasir POS dengan pembayaran tunai, QRIS, dan transfer
- Nomor transaksi otomatis: `TRX-YYYYMMDD-NN`
- Manajemen produk, kategori, harga, barcode, dan stok
- Mutasi stok masuk, keluar, penyesuaian, penjualan, dan pembelian
- Manajemen pembelian dan supplier
- Riwayat transaksi dengan filter tanggal, nomor transaksi, dan kasir
- Detail transaksi dan cetak ulang struk thermal 58mm
- Laporan harian, mingguan, dan bulanan
- Ekspor laporan ke PDF dan CSV
- Pencatatan pengeluaran operasional
- Manajemen pengguna dan role
- Pengaturan nama toko, alamat, kontak, dan footer struk
- Riwayat aktivitas pengguna
- Responsive UI dengan keyboard focus dan empty/loading/error state

## Teknologi

- PHP 8.2+
- Laravel 13
- Inertia.js
- Vue 3 Composition API
- Tailwind CSS 3
- Vite
- SQLite untuk development
- PHPUnit

## Persyaratan

Pastikan sudah terpasang:

- PHP 8.2 atau lebih baru
- Composer
- Node.js 20+ dan npm
- SQLite atau database kompatibel Laravel

## Instalasi

Clone repository:

```bash
git clone https://github.com/fadhlanel/our-shop.git
cd our-shop
```

Install dependency:

```bash
composer install
npm install
```

Buat file environment:

```bash
cp .env.example .env
php artisan key:generate
```

Siapkan database SQLite:

```bash
mkdir -p database
touch database/database.sqlite
```

Jalankan migration:

```bash
php artisan migrate
```

Opsional: isi data demo lokal:

```bash
php artisan db:seed --class=DemoSeeder
```

Build asset frontend:

```bash
npm run build
```

Jalankan aplikasi:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000).

Untuk development dengan hot reload, jalankan Vite di terminal terpisah:

```bash
npm run dev
```

## Akun Demo

Semua akun demo menggunakan password `password`.

| Username | Role |
|---|---|
| `owner` | Owner |
| `rina.owner` | Owner |
| `budi.admin` | Admin |
| `dewi.kasir` | Kasir |

Seeder demo hanya untuk development lokal. Jangan gunakan password demo di production.

## Testing

Jalankan seluruh test:

```bash
php artisan test
```

Test mencakup autentikasi, halaman utama, produk, kategori, stok, penjualan, pembelian, supplier, laporan, pengeluaran, struk, pengguna, dan pengaturan toko.

## Struktur Utama

```text
app/
├── Http/Controllers/       # Controller aplikasi
├── Http/Requests/          # Validasi request
├── Models/                 # Model Eloquent
├── Services/               # Logika stok, penjualan, pembelian, aktivitas
└── Support/                # Formatter dan helper domain

resources/js/
├── components/             # Komponen Vue reusable
├── layouts/                # Layout aplikasi
├── pages/                  # Halaman Inertia/Vue
└── lib/                    # Utility frontend

database/
├── migrations/             # Struktur database
└── seeders/                # Data demo lokal
```

## Catatan Produksi

- Salin `.env.example` ke environment production, lalu isi secret sendiri.
- Jangan commit file `.env` atau database berisi data pelanggan.
- Ganti seluruh password akun demo.
- Jalankan `php artisan migrate --force` saat deploy.
- Jalankan `npm run build` sebelum aplikasi dilayani.
- Konfigurasikan `APP_DEBUG=false`.

## Lisensi

Proyek ini menggunakan lisensi MIT.
