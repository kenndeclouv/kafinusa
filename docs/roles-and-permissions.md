# Role & Hak Akses (RBAC)

Sistem menggunakan **Role-Based Access Control (RBAC)** berbasis permission untuk membatasi akses menu, halaman, maupun aksi sensitif (Create, Update, Delete, Konfirmasi).

## 1. Mekanisme Keamanan

- **Backend (Livewire):** Setiap aksi mutasi data dilindungi dengan `Gate::authorize('module:action')` serta pengecekan kepemilikan data (misalnya sales hanya bisa mengakses buku order miliknya jika memiliki permission `order_books:read-self`).
- **Frontend (Blade):** Elemen tombol Tambah, Edit, Hapus, dan menu navigasi disembunyikan secara otomatis menggunakan `@can(...)` / `@canany(...)`.

---

## 2. Pembagian Role Utama

| Role | Fokus Operasional |
| :--- | :--- |
| **Superadmin / Owner** | Akses penuh ke seluruh modul, laporan keuangan/operasional, tutup buku bulanan, manajemen user/role, log sistem, dan backup/restore. |
| **Admin** | Pengelolaan master data (Pasar, Pelanggan, Barang, Pegawai, Gudang), Buku Order, Jadwal Mingguan, Laporan Harian, dan Tutup Buku. |
| **Sales** | Pencatatan **Buku Order** harian per pasar, pemantauan pesanan pelanggan, dan cetak nota/pengambilan barang. |
| **Checker** | Pengelolaan **Stok Gudang** (mutasi masuk/keluar, konfirmasi muatan truk, input retur pasar, dan stok opname). |
| **Produksi / Koki** | Input hasil **Produksi Harian** serta operasional **Divisi Petis** (masakan, bahan baku, penjualan, dan sirkulasi). |

---

## 3. Adaptasi Navigasi Mobile (`mobile-bottom-nav.blade.php`)

Agar penggunaan di HP lebih ergonomis untuk tim lapangan, bar navigasi bawah (*bottom nav*) menyesuaikan isi berdasarkan role:
- **Sales / Admin / Owner:** `Beranda` → `Pesanan` → `Database` → `Lainnya`
- **Checker:** `Beranda` → `Stok` → `Database` → `Lainnya` *(menu Pesanan tetap dapat diakses melalui menu Lainnya/Desktop jika sewaktu-waktu diperlukan).*
