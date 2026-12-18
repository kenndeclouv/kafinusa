# Fitur & Alur Bisnis Utama

## 1. Buku Order & Jadwal Mingguan (`OrderBooks`, `SalesSchedules`)
- **Jadwal Mingguan:** Mengatur rute pasar dan penugasan sales per hari (libur operasional di hari **Jumat**).
- **Buku Order:** Mencatat pesanan pelanggan per pasar dan tanggal. Dilengkapi fitur *Generate dari Jadwal*, pencarian pelanggan, estimasi tonase/harga, serta daftar pelanggan yang tidak membeli (*unordered customers*).

---

## 2. Pengiriman & Retur Dua Tahap (`ManageShipments`, `PrintShipments`, `PrintDeliveries`, `PrintNotas`)
Alur pengiriman dirancang dengan pelacakan dua tahap (*Two-Stage Tracking*):
1. **Tahap 1 — Muat Truk (Load-up):** Saat muatan dinaikkan ke truk dan dikonfirmasi kirim, stok gudang (`WarehouseStock`) dipotong **penuh** sesuai jumlah muatan fisik dan dicatat sebagai mutasi `out` (*Pengiriman*).
2. **Tahap 2 — Retur Pasar:** Saat armada kembali, checker/admin menginput jumlah barang retur. Sistem otomatis **menambah kembali** stok gudang dan mencatat mutasi `in` (*Retur*). Jika ada koreksi retur yang diperkecil, selisihnya otomatis memotong kembali stok dengan mutasi *Koreksi Retur*.
3. **Kaleng & Tutup Petis:** Pada lembar *Daftar Pengambilan Barang Pasar* (`print-shipments`), baris khusus **KALENG** dan **TUTUP** selalu tersedia di bagian bawah untuk mencatat retur wadah ke gudang petis.
4. **Cetak Dokumen:** Mendukung cetak & unduh PNG untuk *Daftar Pengambilan Barang*, *Daftar Pengiriman*, dan *Nota Pelanggan*.

---

## 3. Stok Gudang & Opname (`StockMutations`)
- Kartu stok real-time per gudang (`WarehouseStock`) dan riwayat mutasi lengkap (`StockMutation`).
- Mendukung input mutasi manual, transfer/penyesuaian, serta **Stok Opname** beserta konfirmasinya.

---

## 4. Produksi Harian (`Productions`)
- Pencatatan hasil produksi harian per gudang/kategori dalam format *spreadsheet* dengan auto-save saat input kehilangan fokus (*unfocus/blur*).
- Satuan berat ditampilkan akurat dalam **kg** tanpa pembulatan desimal yang membingungkan.

---

## 5. Divisi Petis (`Petis`)
- **Bahan Baku (`RawMaterials`):** Input harian & rekap 1 bulan pemakaian bahan baku, pembelian masuk, penjualan, dan opname.
- **Proses Masakan (`Cookings`):** Pencatatan hasil masakan per koki (`PetisCooker`).
- **Sirkulasi Petis (`Circulation`):** Rekap stok buku, hasil masakan (IN), penjualan bersih (OUT), dan selisih opname fisik.

---

## 6. Laporan, Tutup Buku & Dashboard
- **Dashboard:** Statistik real-time (Total Pasar, Pelanggan Aktif, Pesanan & Tonase Hari Ini) serta grafik tren transaksi yang mendukung filter rentang waktu (7 hari, 14 hari, 30 hari, semua waktu).
- **Laporan Harian & Rekap:** Laporan produksi harian dan rekapitulasi distribusi siap cetak.
- **Tutup Buku Bulanan:** Mengunci arsip transaksi bulanan agar data historis tetap aman dan konsisten.
