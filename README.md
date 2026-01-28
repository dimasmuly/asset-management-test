# ABG Asset Management

Aplikasi internal sederhana untuk mengelola aset perusahaan (inventaris perangkat dan perlengkapan operasional) dengan arsitektur:

- Backend: Laravel (API only)
- Frontend: Vue 3 + Vite + Tailwind CSS
- Database: MySQL (disarankan MySQL 8.0)

## 1. Requirement Sistem

- PHP ≥ 8.0 (disarankan 8.2 untuk Laravel terbaru)
- Composer
- MySQL 8.0
- Node.js ≥ 20
- NPM ≥ 10

Struktur folder:

- `backend/` – Laravel API (asset, kategori, lokasi, log)
- `frontend/` – Vue 3 SPA untuk CRUD aset via API

## 2. Setup Backend (Laravel API)

```bash
cd backend
cp .env.example .env  # jika belum ada .env
```

Edit konfigurasi database di `.env` agar mengarah ke MySQL Anda:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=asset_management
DB_USERNAME=root
DB_PASSWORD=your_password
```

Install dependency dan generate APP_KEY (jika belum):

```bash
composer install
php artisan key:generate
```

Jalankan migrasi dan seeder:

```bash
php artisan migrate --seed
```

Menjalankan server lokal:

```bash
php artisan serve
```

Secara default API akan tersedia di `http://localhost:8000/api`.

### 2.1. Endpoint Utama

Semua response menggunakan JSON dan pagination bawaan Laravel Resource.

- Kategori Aset
  - `GET /api/asset-categories`
  - `POST /api/asset-categories`
  - `GET /api/asset-categories/{id}`
  - `PUT /api/asset-categories/{id}`
  - `DELETE /api/asset-categories/{id}`

- Lokasi
  - `GET /api/locations`
  - `POST /api/locations`
  - `GET /api/locations/{id}`
  - `PUT /api/locations/{id}`
  - `DELETE /api/locations/{id}`

- Aset
  - `GET /api/assets`
    - Query:
      - `search` – cari nama / kode
      - `category_id` – filter berdasarkan kategori
      - `location_id` – filter berdasarkan lokasi
      - `status` – `available|in_use|maintenance|retired`
      - `page` – nomor halaman
  - `POST /api/assets`
  - `GET /api/assets/{id}` – termasuk riwayat log
  - `PUT /api/assets/{id}` – perubahan lokasi/status otomatis membuat log
  - `DELETE /api/assets/{id}` – soft delete

### 2.2. Validasi dan Keamanan

- Semua input divalidasi menggunakan Form Request
- Proteksi mass assignment melalui properti `$fillable` pada model
- Menggunakan relasi Eloquent dan query builder (tanpa raw query tanpa binding)
- Error API konsisten dalam format JSON:
  - Error validasi: kode `422` dengan field `errors`
  - Resource tidak ditemukan: kode `404`
  - Error lain: pesan generik tanpa stack trace

## 3. Setup Frontend (Vue 3 + Tailwind)

```bash
cd frontend
npm install
```

Menjalankan dev server:

```bash
npm run dev
```

Secara default aplikasi akan berjalan di `http://localhost:5173`.

Vite sudah dikonfigurasi proxy ke backend:

- Request ke `/api/*` dari frontend akan diteruskan ke `http://localhost:8000`.

Pastikan backend (`php artisan serve`) sudah berjalan sebelum mengakses frontend.

## 4. Fitur Frontend

- List asset dengan:
  - Pagination
  - Pencarian (nama / kode)
  - Filter kategori, lokasi, status
- CRUD asset via API:
  - Tambah asset
  - Edit asset
  - Hapus asset (soft delete di backend)
- Detail asset:
  - Informasi lengkap aset
  - Riwayat perubahan lokasi dan status (asset log)
- Validasi form dasar di sisi frontend
- Penanganan error dari API:
  - Menampilkan pesan error umum
  - Menampilkan error per field jika ada error validasi dari backend

## 5. Testing

### Backend

Jalankan feature/unit test Laravel:

```bash
cd backend
php artisan test
```

### Frontend

Saat ini fokus pada fungsionalitas CRUD dan integrasi dengan API. Build production:

```bash
cd frontend
npm run build
```

## 6. Ringkasan Struktur Project

- Backend (Laravel API)
  - `app/Models/AssetCategory.php` – model kategori aset
  - `app/Models/Location.php` – model lokasi
  - `app/Models/Asset.php` – model aset (soft delete)
  - `app/Models/AssetLog.php` – log perubahan lokasi/status
  - `app/Http/Controllers/Api/` – controller tipis untuk kategori, lokasi, aset
  - `app/Services/` – business logic terpisah dari controller
  - `app/Http/Requests/` – Form Request untuk validasi input
  - `app/Http/Resources/` – API Resource untuk response konsisten
  - `database/migrations/` – migrasi tabel kategori, lokasi, aset, log
  - `database/seeders/DatabaseSeeder.php` – data contoh kategori, lokasi, aset

- Frontend (Vue 3)
  - `src/App.vue` – halaman utama asset management
  - `src/assets/main.css` – integrasi Tailwind CSS
  - `tailwind.config.js` – konfigurasi Tailwind
  - `vite.config.js` – konfigurasi Vite dan proxy `/api`

Dengan struktur ini, aplikasi dapat dijalankan end-to-end untuk memenuhi kebutuhan tes Asset Management sesuai ketentuan yang diberikan.

