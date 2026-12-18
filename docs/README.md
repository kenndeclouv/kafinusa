# Dokumentasi Sistem ERP Kafinusa

Selamat datang di dokumentasi resmi sistem **ERP Distribusi & Produksi Kafinusa**. Sistem ini dirancang untuk mengelola operasional harian perusahaan distribusi dan pabrik—mulai dari pencatatan pesanan pasar, penjadwalan armada, pelacakan pengiriman & retur dua tahap, manajemen stok gudang berstandar ACID, produksi harian tahu/saos, divisi petis, hingga pelaporan dan backup otomatis ke Google Drive.

## Daftar Isi

1. **[Arsitektur Sistem](architecture.md)** — Tech stack, struktur folder, daftar model Eloquent, integritas transaksi stok (ACID), strategi cache busting, serta standar UI/UX.
2. **[Role & Hak Akses (RBAC)](roles-and-permissions.md)** — Pembagian peran pengguna (*superadmin*, *admin*, *sales*, *checker*, *produksi*, dll.), otorisasi Livewire, serta adaptasi navigasi mobile per role.
3. **[Fitur & Alur Bisnis](features.md)** — Penjelasan mendalam setiap modul operasional: Buku Order, Pengiriman & Retur, Stok Gudang, Produksi Harian, Divisi Petis, Laporan, dan Tutup Buku.
4. **[Deployment, Backup & Keamanan](deployment-and-backup.md)** — Panduan deploy ke server produksi, setup Cron Job Laravel Scheduler, integrasi Google Drive OAuth 2.0, serta proteksi indexing & error pages.
