# Marka Logistik Web (BSP Tracking Web)

Sistem Web Tracking & ERP Logistik berbasis **Laravel 9**, **Vue 3**, **Inertia.js**, dan **Tailwind CSS**.

---

## 🚀 Cara Menjalankan Aplikasi di Laptop

### Cara 1: Sekali Klik (Rekomendasi)

Cukup **klik dua kali (double-click)** pada file launcher:
👉 **`jalankan-marka-laravel.bat`**

Jendela Command Prompt akan otomatis terbuka dan menyalakan server.  
Setelah itu, buka peramban web di:  
🌐 **`http://127.0.0.1:8000`**

---

### Cara 2: Lewat Terminal (VS Code / CMD / PowerShell)

1. Buka terminal di folder proyek ini:
   ```bash
   cd "D:\projectku\Arsalynt\erp\marka logistik\bsp_tracking_web"
   ```

2. Jalankan server Laravel:
   ```bash
   php -d extension=pdo_sqlite -d extension=sqlite3 artisan serve
   ```

3. (Opsional jika ingin mengubah tampilan Vue/Tailwind secara langsung):
   Buka terminal kedua dan jalankan:
   ```bash
   npm run dev
   ```

4. Buka peramban pada alamat:
   🌐 **`http://127.0.0.1:8000`**

---

## 🔑 Kredensial Login Default

Gunakan akun berikut untuk masuk ke dashboard:

- **Super Admin (Global)**: `superadmin@boilerplate.com` / `rahasia123`
- **3PL Universal Admin**: `admin.marka@marka.id` / `password`
- **Warehouse Dist Admin**: `admin.sinergi@marka.id` / `password`
- **Cold Chain Food Admin**: `admin.food@marka.id` / `password`

---

## 🚦 Perintah Go-Live & Sinkronisasi ERP Outbox

1. **Audit Kesiapan Arsitektur & Keamanan Go-Live**:
   ```bash
   php artisan marka:audit-readiness
   ```
2. **Sinkronisasi Event Outbox ke Marka ERP**:
   ```bash
   # Simulasi pengiriman (dry-run)
   php artisan movements:dispatch-outbox --dry-run

   # Eksekusi pengiriman HTTP nyata
   php artisan movements:dispatch-outbox --limit=50
   ```
3. **Menjalankan Seluruh Pengujian Otomatis (PHPUnit)**:
   ```bash
   php artisan test tests/Feature/Movement
   ```

---

## 🛠️ Informasi Teknis Proyek

- **Framework**: Laravel 9.46.0
- **Frontend Stack**: Vue 3 + Inertia.js + Tailwind CSS
- **Database**: SQLite (`database/database.sqlite`)
- **Aset Terkompilasi**: Tersedia di `public/build` (Vite)
