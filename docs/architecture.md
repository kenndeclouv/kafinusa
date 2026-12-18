# Arsitektur Sistem

## 1. Tech Stack

- **Backend:** Laravel (PHP 8.x)
- **Frontend:** Livewire 3 + Alpine.js + Tailwind CSS
- **UI Component Library:** Flux UI v2 (`<flux:*>`) dengan komponen kustom tambahan (`<x-date-picker>`, `<x-switch>`, `<x-tabs>`, `<x-stepper>`, `<x-mobile-bottom-nav>`, dll.)
- **Database:** MySQL / MariaDB
- **PWA & Notifikasi:** Service Worker (`public/sw.js`) + OneSignal Push Notification (`App\Services\PushNotification`)

---

## 2. Struktur Model & Domain Data (`app/Models/`)

| Domain | Model Utama |
| :--- | :--- |
| **Autentikasi & Tim** | `User`, `Employee`, `Team`, `SalesSchedule` |
| **Master Data** | `Market`, `Customer`, `CustomerCategory`, `Item`, `ItemCategory`, `Warehouse` |
| **Order & Pengiriman** | `OrderBook`, `Order`, `OrderItem`, `ShipmentPlan`, `ShipmentPlanItem`, `ShipmentBatch`, `ShipmentPetisReturn` |
| **Stok & Gudang** | `WarehouseStock`, `StockMutation`, `StockOpname`, `StockOpnameConfirmation` |
| **Produksi Harian** | `Production`, `ProductionResult` |
| **Divisi Petis** | `PetisProduction`, `PetisProductionCooker`, `PetisCooker`, `PetisSale`, `PetisOpname`, `PetisRawMaterialEntry`, `PetisRawMaterialInitialStock` |
| **Sistem & Arsip** | `MonthlyBackup` |

---

## 3. Service Layer (`app/Services/`)

- `BackupService` — Menjalankan backup penuh (`.zip` berisi `database.sql` + `storage/app/public`) atau database saja, serta sinkronisasi dan pembersihan otomatis ke Google Drive.
- `PushNotification` — Mengirim notifikasi push terpusat via OneSignal ke seluruh pengguna atau per `userIds` tertentu.
- `LogService` & `SystemMonitorService` — Pemantauan log aplikasi dan kesehatan sistem.

---

## 4. Integritas Data Stok (Banking-Grade ACID)

Setiap mutasi persediaan gudang (`WarehouseStock` dan `StockMutation`) diperlakukan setara dengan transaksi saldo keuangan:
- **Atomik (`DB::transaction`):** Semua perubahan stok dan pencatatan mutasi dibungkus dalam transaksi database agar tidak ada *partial update*.
- **Pessimistic Locking (`lockForUpdate()`):** Record `WarehouseStock` dikunci saat dibaca sebelum penambahan/pengurangan untuk mencegah *race condition* ketika beberapa user melakukan input bersamaan.

---

## 5. Strategi Caching (Real-Time Cache Busting)

Sistem tidak menggunakan `Cache::remember()` dengan TTL statis (yang berisiko menampilkan data basi). Sebagai gantinya:
- Model utama menggunakan trait `BustsDashboardCache` untuk menaikkan `dashboard_cache_version` setiap kali ada perubahan data.
- Komponen Livewire membaca versi terbaru tersebut dan menyimpan hasil agregat berat dengan `Cache::rememberForever("..._v{$v}", ...)`.

---

## 6. Standar UI/UX & Anti-Double-Tap

- **Global Loading Overlay (`@persist('global-loading')`):** Terpasang di `resources/views/layouts/app/sidebar.blade.php`. Langsung aktif seketika saat link `wire:navigate` diklik maupun saat aksi Livewire (`Livewire.hook('commit')`) berjalan, memblokir klik berulang pada jaringan lambat.
- **Mobile Bottom Sheet & Custom Inputs:** Modal menggunakan `scroll="body"` agar otomatis menjadi *bottom sheet* di perangkat mobile. Semua input tanggal/bulan menggunakan `<x-date-picker variant="ios" />`.
- **Command Menu (Spotlight):** Tekan `Ctrl+K` di desktop untuk lompat cepat antar modul.
