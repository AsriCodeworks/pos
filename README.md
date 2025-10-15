# POS App 12 🚀

Sistem Point of Sale (POS) modern berbasis Laravel, siap digunakan untuk kebutuhan kasir, penjualan, dan manajemen produk. Dikemas dengan teknologi terkini dan kemudahan instalasi menggunakan Docker!

## Fitur Utama
- Manajemen Produk & Stok
- Transaksi Penjualan & Shift Kasir
- Laporan Penjualan
- Hak Akses Pengguna
- Integrasi dengan PHPMyAdmin

## Instalasi Cepat dengan Docker

### Prasyarat
- [Docker](https://docs.docker.com/get-docker/) & [Docker Compose](https://docs.docker.com/compose/install/) sudah terpasang di server Ubuntu 22.04 Anda.

### Langkah Instalasi

1. **Clone Repository**
   ```bash
   git clone <repo-url> pos-app-12
   cd pos-app-12
   ```

2. **Copy File Environment**
   ```bash
   cp .env.example .env
   ```

3. **Build & Jalankan Docker**
   ```bash
   docker compose up -d --build
   ```

4. **Install Dependency & Generate Key**
   ```bash
   docker exec -it pos-app composer install
   docker exec -it pos-app php artisan key:generate
   docker exec -it pos-app php artisan migrate --seed
   ```

5. **Akses Aplikasi**
   - POS App: [http://localhost:3004](http://localhost:3004)
   - PHPMyAdmin: [http://localhost:3005](http://localhost:3005)

## Konfigurasi Database
Sudah otomatis terhubung ke MySQL di container `pos-db` dengan:
- Host: `pos-db`
- Database: `pos_db`
- User: `pos_user`
- Password: `pos_pass`

## Fitur Docker
- Semua container otomatis restart jika server mati/restart.
- Nama container diawali dengan `pos-` agar mudah dikenali.

## Kontribusi
Pull request dan issue sangat terbuka untuk pengembangan lebih lanjut!

---

**POS App 12** — Solusi kasir modern, mudah, dan scalable.
