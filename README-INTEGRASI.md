# SIA PT MULIA BOGA RAYA TBK — MuliaFlow Terintegrasi

Paket portal terintegrasi untuk:
- Siklus Pendapatan
- Siklus Pengeluaran
- Siklus Produksi
- SDM & Penggajian
- Jurnal & Laporan Akuntansi

## Menjalankan di XAMPP

1. Ekstrak folder `SIA-Mulia-Flow` ke `C:/xampp/htdocs/`.
2. Jalankan Apache dan MySQL/MariaDB.
3. Buat schema `sia_mulia_flow` (utf8mb4 / utf8mb4_general_ci) menggunakan `database/00_create_database.sql`.
4. Pilih schema `sia_mulia_flow`, lalu import **hanya** `database/sia_mulia_flow.sql`.
5. Salin `.env.example` menjadi `.env` bila memakai loader environment; samakan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` di seluruh modul.
6. Jalankan `database/99_verify_integrated_database.sql` dan `database/audit_integrasi_lintas_siklus.sql` untuk pemeriksaan.
7. Buka `http://localhost/SIA-Mulia-Flow/`.

## Database runtime

Database pusat `sia_mulia_flow` menyimpan seluruh tabel runtime siklus ber-prefix (`ak_*`, `pd_*`, `pg_*`, `pr_*`, `pay_*`) dan tabel audit `sia_*`. Login portal menggunakan `ak_pengguna`. Semua koneksi runtime diarahkan ke schema yang sama. File SQL lama per modul dan `sia_mayora_terpadu.sql` adalah arsip/referensi; jangan diimpor ke schema runtime.

## Akun demo portal

Gunakan akun sesuai siklus yang dipilih:
- Produksi: `ppic`, `gudang`, `qc`, `manager`, `finance`
- Pengeluaran: `purchasing`, `gudang`, `qc`, `finance`, `manager`
- Pendapatan: `penjualan`, `gudang`, `finance`, `manager`
- SDM & Penggajian: `hr`, `finance`, `manager`
- Akuntansi: `finance`, `manager`
- Semua siklus: `admin`

Password demo: `password` untuk akun modul; `admin123` untuk `admin`. Segera ganti password sebelum dipublikasikan.

## Konfigurasi database

Seluruh modul runtime harus terhubung ke satu schema `sia_mulia_flow`. Gunakan satu set environment variable saja:

- `DB_HOST`
- `DB_PORT`
- `DB_NAME` (harus `sia_mulia_flow`)
- `DB_USER`
- `DB_PASS`
- `DB_SSL` (opsional)

Jangan mengatur nama database terpisah untuk Produksi, Pengeluaran, Pendapatan, Payroll, atau Akuntansi. Integrasi operasional menggunakan koneksi dan transaksi database yang sama. Detail instalasi, upgrade, dan verifikasi ada di `database/README_DATABASE.md`.

## Perbaikan pada paket ini

- Memperbaiki koneksi database modul Pendapatan agar tidak lagi memakai path Windows lokal yang tertanam.
- Memperbaiki navigasi sidebar Pendapatan agar menuju file dalam struktur folder paket terpadu.
- Menyeragamkan koneksi seluruh modul ke satu schema runtime agar proses lintas siklus berada pada transaksi database yang sama.
- Mempertahankan seluruh modul sumber, file SQL, gambar referensi, dan dokumen yang dikirim.

## Batasan yang masih perlu diketahui

- Arsip Akuntansi yang diberikan berisi dump SQL, PDF, dan gambar referensi, bukan source aplikasi transaksi PHP lengkap. Modul Akuntansi saat ini masih berupa halaman kerangka.
- File SQL dan aplikasi perlu diuji di server MySQL/MariaDB milik Anda. Lingkungan ini tidak menyediakan server database untuk menjalankan uji transaksi end-to-end.
- URL referensi `https://sia-mayora.infinityfreeapp.com/index.php?page=login` tidak dapat dibuka dari lingkungan pemeriksaan ini. Tampilan portal memakai tema teal dan halaman login terpadu dari paket sumber, tetapi kecocokan visual 1:1 belum dapat diverifikasi.
- Jangan unggah ke hosting publik sebelum mengganti password demo, memeriksa hak akses tiap role, mengaktifkan HTTPS, dan menguji seluruh alur transaksi.


## Integrasi lintas siklus (peta alur transaksi)

Database utama `sia_mulia_flow` menjadi sumber data terpusat untuk seluruh modul. Transaksi operasional tetap dicatat pada tabel siklusnya (`pd_*`, `pg_*`, `pr_*`, `pay_*`), lalu peristiwa akuntansinya dikirim ke mesin jurnal terpusat melalui `sp_terima_peristiwa`. Jangan membuat jurnal kedua secara manual untuk dokumen yang sudah menghasilkan jurnal otomatis.

| Siklus asal | Pemicu transaksi | Peristiwa | Dampak ke siklus berikutnya |
|---|---|---|---|
| Pengeluaran | Faktur pemasok lolos three-way matching | `PG-UTANG` | Mengakui persediaan/PPN masukan dan utang usaha pada Jurnal & Laporan |
| Pengeluaran | Voucher pembayaran berstatus Dibayar | `PG-BAYAR` | Mengurangi utang usaha dan saldo akun bank pada Jurnal & Laporan |
| Produksi | Biaya produksi lengkap (BB, TKL, BOP) | `PR-BIAYA` | Memindahkan biaya ke Barang Dalam Proses |
| Produksi | Perhitungan HPP selesai | `PR-HPP` | Memindahkan Barang Dalam Proses ke Persediaan Barang Jadi |
| Pendapatan | Invoice penjualan diterbitkan | `PD-INVOICE` | Membentuk piutang, pendapatan, diskon, dan pajak keluaran |
| Pendapatan | Penerimaan kas pelanggan dicatat | `PD-KAS` | Mendebit akun bank dan mengurangi piutang |
| Penggajian | Daftar gaji disetujui | `GJ-GAJI` | Membentuk beban gaji dan kewajiban potongan/gaji bersih |
| Penggajian | Pembayaran gaji dicatat | `GJ-BAYAR` | Melunasi kewajiban gaji/potongan dan mengurangi kas/bank |

### Aturan integrasi

1. Transaksi sumber dan pemanggilan `sp_terima_peristiwa` dijalankan dalam transaksi database yang sama. Jika jurnal gagal dibentuk, transaksi sumber ikut dibatalkan.
2. `ak_antrean_jurnal` menjadi jejak sinkronisasi dan tidak boleh dihapus. Dokumen yang sama tidak boleh menghasilkan jurnal ganda.
3. Peristiwa hanya boleh dikirim setelah status bisnis memenuhi prasyarat: invoice pembelian harus lolos matching; pembayaran pemasok harus disetujui dan berstatus dibayar; penerimaan pelanggan dicatat sebagai kas yang benar-benar diterima.
4. Rekening bank pada modul Pengeluaran harus dipetakan ke `pg_chart_of_accounts.account_code` dan kode akun tersebut harus tersedia sebagai akun Detail aktif di `ak_akun`.
5. Nomor referensi sumber dipertahankan pada jurnal agar penelusuran lintas modul dapat dilakukan dari dokumen sumber ke jurnal.

### Perubahan integrasi pada paket ini

- Menambahkan `includes/intercycle.php` sebagai jembatan event untuk invoice pembelian dan pembayaran pemasok.
- Three-way matching dengan hasil `COCOK`, atau review selisih yang disetujui, mengirim `PG-UTANG`.
- Settlement pembayaran pemasok mengirim `PG-BAYAR` sebelum transaksi di-commit.
- Pencatatan penerimaan kas pelanggan mengirim `PD-KAS` sebelum transaksi di-commit.
- Integrasi invoice penjualan, biaya/HPP produksi, dan penggajian yang telah ada dipertahankan.

### Catatan pemetaan data lintas modul

Paket sumber masih memiliki dua keluarga tabel untuk proses pengadaan/produksi (`pg_*` dan `pr_*`) serta beberapa master pengguna. Schema runtime terpusat mempertahankan prefix tersebut. Integrasi stok memakai pemetaan SKU/satuan eksplisit dan persetujuan QC; Sales Order masuk antrean PPIC berdasarkan stok, perintah terbuka, pemetaan produk, dan BOM. Seluruh mapping, akun, BOM, serta saldo awal wajib diverifikasi sebelum transaksi operasional dijalankan.

### Uji penerimaan minimum

- Faktur pembelian: `MENUNGGU_MATCHING` → `TERVERIFIKASI` → antrean `PG-UTANG` Berhasil → satu jurnal Posted.
- Pembayaran pemasok: `DISETUJUI` → `DIBAYAR` → antrean `PG-BAYAR` Berhasil → saldo buku besar bank turun.
- Invoice penjualan: Surat Jalan Diterima → invoice dibuat → antrean `PD-INVOICE` Berhasil.
- Penerimaan kas: penerimaan dicatat → antrean `PD-KAS` Berhasil → piutang turun.
- Produksi: komponen BB/TKL/BOP lengkap → `PR-BIAYA`; HPP selesai → `PR-HPP`.
- Penggajian: persetujuan daftar gaji → `GJ-GAJI`; pembayaran → `GJ-BAYAR`.
- Validasi periode: total debit = kredit, tidak ada antrean gagal/menunggu, dan rekonsiliasi selesai sebelum periode dikunci.


## Integrasi operasional persediaan (tahap lanjutan)

Paket ini menambahkan pemetaan master barang eksplisit pada menu Produksi → Integrasi Persediaan.

1. **Pengeluaran → Produksi:** saat penerimaan barang pembelian dicatat dan kuantitas dinyatakan lolos QC, sistem tetap mencatat `pg_inventory_movements`. Jika item telah dipetakan, sistem juga menambah `pr_bahan_baku.stok_saat_ini`, menghitung ulang `harga_rata_rata` tertimbang, dan mencatat `pr_mutasi_stok`.
2. **Produksi → Pendapatan:** saat PBJ disetujui manajer, sistem menambah `pr_barang_jadi` seperti alur semula. Jika produk telah dipetakan, sistem juga menambah `pd_barang.stok` dan mencatat `pd_mutasi_persediaan`. Stok ini kemudian dibaca oleh validasi Sales Order/pengiriman pada modul Pendapatan.
3. **Faktor konversi:** angka faktor berarti unit tujuan untuk setiap satu unit sumber. Contoh 1 karton = 12 pcs, faktor 12 jika item sumber menggunakan karton dan tujuan menggunakan pcs. Gunakan faktor 1 jika satuannya sama.
4. Pemetaan tidak dibuat otomatis berdasarkan kemiripan nama. Administrator operasional harus memastikan barang dan satuan benar sebelum mengaktifkannya.
5. Jika suatu barang belum dipetakan, transaksi sumber tetap berjalan pada siklus asal dan stok tujuan tidak berubah. Karena itu, selesaikan pemetaan sebelum transaksi penerimaan/persetujuan PBJ terkait.
6. Persetujuan PBJ kini hanya dapat diproses dari status `Menunggu`, untuk mencegah penambahan stok berulang akibat klik persetujuan dua kali.

### Migrasi database

Untuk database yang sudah terlanjur dibuat dari dump lama, jalankan `database/migrations/20261213_integrasi_persediaan_lintas_siklus.sql` satu kali. Untuk instalasi baru, tabel migrasi juga sudah disertakan pada bagian akhir `database/sia_mulia_flow.sql`.

### Skenario uji operasional tambahan

- Buat pemetaan satu item `pg_items` ke satu `pr_bahan_baku`, faktor 1; terima barang dan setujui QC; pastikan stok Produksi bertambah sebesar kuantitas lolos QC saja.
- Ulangi dengan faktor konversi, misalnya 0,5; pastikan stok tujuan bertambah sesuai faktor dan nilai rata-rata bahan dihitung dengan biaya per unit tujuan.
- Buat pemetaan satu `pr_barang_jadi` ke satu `pd_barang`; setujui PBJ; pastikan stok Pendapatan bertambah sesuai faktor.
- Coba setujui PBJ yang sudah berstatus Disetujui; sistem harus menolak dan stok tidak boleh bertambah lagi.
- Pastikan penjualan/pengiriman mengurangi `pd_barang.stok` dan mutasi keluar penjualan tetap konsisten dengan saldo stok.


## Integrasi Penggajian → Produksi (tahap 3)

1. Jam kerja TKL dicatat pada `pay_jam_kerja_tkl` dengan `no_pesanan` yang harus sama persis dengan `pr_perintah_produksi.no_perintah`.
2. Ketika Daftar Gaji disetujui, sistem mencari timesheet berstatus `Terverifikasi` dalam rentang periode gaji dan memastikan karyawan tercantum pada detail daftar gaji yang disetujui.
3. Setiap timesheet yang cocok dan perintah produksinya masih aktif dipindahkan sebagai satu baris biaya `TKL` ke `pr_biaya_produksi`. Baris audit `sia_integrasi_payroll_tkl` menyimpan hubungan sumber-payroll ke biaya produksi agar tidak dapat dipindahkan dua kali.
4. Perintah produksi yang sudah memiliki HPP tidak menerima tambahan biaya TKL otomatis. Data yang tidak memiliki nomor perintah produksi valid juga tidak dipaksakan masuk; koreksi referensi dilakukan di sumber payroll/produksi.
5. Setelah sinkronisasi, biaya TKL ikut terakumulasi dalam proses PR-4 (`PR-BIAYA`) dan perhitungan PR-5 (HPP), bersama BB dan BOP. Peristiwa jurnal penggajian `GJ-GAJI` tetap dibuat seperti sebelumnya.

### Migrasi dan uji tahap 3

- Untuk database yang sudah ada, jalankan `database/migrations/20261213_integrasi_payroll_tkl.sql` satu kali. Untuk instalasi baru, DDL-nya sudah ditambahkan pada akhir `database/sia_mulia_flow.sql`.
- Pastikan tersedia pengguna aktif `Staff Akuntansi` pada `pr_pengguna`; pengguna ini menjadi identitas pencatat pada `pr_biaya_produksi` karena ID pengguna payroll dan produksi merupakan dua ruang identitas berbeda.
- Catat jam kerja TKL dengan `no_pesanan` yang sama dengan nomor perintah produksi aktif, lalu pastikan karyawan masuk dalam daftar gaji periode tersebut.
- Setujui daftar gaji. Pastikan biaya TKL muncul di `pr_biaya_produksi` dengan referensi timesheet dan satu baris di `sia_integrasi_payroll_tkl`.
- Ulangi proses sinkronisasi/akses persetujuan; jumlah biaya produksi tidak boleh bertambah lagi untuk `id_jam_tkl` yang sama.
- Pastikan timesheet di luar periode, belum terverifikasi, tidak termasuk detail gaji, atau terkait produksi yang sudah memiliki HPP tidak dipindahkan.
- Pastikan nilai TKL tersebut masuk dalam komponen TKL saat menghitung HPP, dan jurnal `PR-BIAYA` tetap seimbang.

## Tahap 4 — Sales Order ke antrean PPIC

Sales Order berstatus `Disetujui` atau `Pending` kini menghasilkan antrean kebutuhan PPIC per baris detail. Sistem menggunakan pemetaan `PRODUKSI_KE_PENDAPATAN` pada `sia_pemetaan_persediaan`, lalu menghitung kebutuhan bersih dari kuantitas pesanan dikurangi stok pada `pd_barang` dan kuantitas perintah produksi yang masih terbuka. Kebutuhan tanpa pemetaan ditandai `TIDAK_DIPETAKAN` agar tidak ada pencocokan nama otomatis.

Menu Produksi **Antrean Permintaan PPIC** menampilkan kebutuhan tersebut. PPIC dapat membuat perintah produksi dari baris antrean setelah produk dan BOM aktif ditemukan. Perintah dibuat dengan status `Direncanakan` dan `Belum Diajukan`; persetujuan tetap dilakukan lewat alur persetujuan produksi yang sudah ada. Pembuatan antrean tidak mengurangi stok dan tidak otomatis menyetujui produksi. Satu detail SO hanya dapat menghasilkan satu antrean, dan satu antrean hanya dapat menghasilkan satu nomor perintah.

Instalasi database yang sudah berjalan: jalankan `database/migrations/20261213_integrasi_sales_order_ppic.sql` satu kali. Instalasi baru: gunakan `database/sia_mulia_flow.sql` yang sudah memuat tabel antrean.

Skenario uji: (1) SO Disetujui dengan stok cukup → `TIDAK_PERLU_PRODUKSI`; (2) SO Pending karena stok kurang dan pemetaan aktif → `PERLU_PPIC`; (3) tanpa pemetaan → `TIDAK_DIPETAKAN`; (4) produk tanpa BOM aktif tidak dapat dibuatkan perintah; (5) klik ulang tidak menggandakan perintah; (6) perintah yang dibuat tetap menunggu pengajuan dan persetujuan manajer produksi.

## Tahap 5 — Pengiriman penjualan → HPP penjualan → Jurnal

Pada saat Surat Jalan benar-benar dikirim, modul Pendapatan sekarang melakukan rangkaian dalam satu transaksi database:

1. Mengunci Surat Jalan dan saldo barang, lalu memvalidasi seluruh kuantitas sebelum perubahan stok.
2. Menahan pengiriman jika masih ada penerimaan produksi yang telah masuk ke stok Pendapatan tetapi HPP perintah produksinya belum final.
3. Mengurangi `pd_barang.stok` dan mencatat mutasi `KELUAR_PENJUALAN` di `pd_mutasi_persediaan` per barang dengan referensi nomor Surat Jalan.
4. Menghitung HPP pengiriman dari nilai/kuantitas penerimaan produksi yang sudah memiliki HPP final. Untuk saldo awal legacy yang belum memiliki kartu mutasi masuk produksi, digunakan `pd_barang.harga_standar` sebagai fallback; saldo awal tersebut perlu direkonsiliasi dengan nilai persediaan akuntansi.
5. Mengirim peristiwa `PD-HPP` dengan referensi nomor Surat Jalan ke jurnal terpusat. Jika pencatatan mutasi atau jurnal gagal, transaksi pengiriman di-rollback.

Saat HPP produksi final dihitung, nilai mutasi `MASUK_PRODUKSI` pada modul Pendapatan diperbarui memakai HPP final per unit setelah memperhitungkan faktor konversi. Dengan demikian pengiriman berikutnya memakai biaya produksi yang sudah difinalisasi, bukan harga standar sementara.

Skenario uji tahap 5:
- Surat Jalan `Siap kirim` dengan stok cukup dan HPP final: stok turun, mutasi keluar tercatat satu kali per barang/SJ, dan satu jurnal `PD-HPP` Posted terbentuk.
- HPP produksi belum final: pengiriman ditolak dan tidak ada perubahan stok, mutasi, atau jurnal.
- Stok kurang: seluruh pengiriman dibatalkan, tidak ada mutasi parsial.
- Pengiriman ulang Surat Jalan berstatus `Dikirim`: ditolak oleh pemeriksaan status dan tidak menghasilkan HPP ganda.
- Periksa jumlah `PD-HPP` pada jurnal terhadap total nilai mutasi `KELUAR_PENJUALAN` untuk Surat Jalan yang sama.


## Tahap 6 — Pengeluaran bahan baku → biaya BB produksi

Saat Gudang memproses Permintaan Bahan berstatus `Diajukan`, sistem mengunci header dan detail, memastikan permintaan belum pernah dikeluarkan, mengurangi stok bahan baku, mencatat mutasi keluar, lalu membentuk biaya `BB` pada nomor perintah produksi yang sama. Audit `sia_integrasi_bb_produksi` mengikat nomor PB, bahan, baris biaya, dan perintah produksi. Semua perubahan berada dalam satu transaksi; kegagalan salah satu langkah membatalkan seluruh perubahan. Pengeluaran ulang PB yang sudah diproses ditolak.

Input biaya `BB` manual pada halaman Biaya Produksi dinonaktifkan agar pemakaian bahan tidak dibebankan dua kali. Biaya `TKL` dan `BOP` tetap dicatat melalui alur masing-masing. Harga bahan harus memiliki nilai rata-rata positif; sistem tidak membuat biaya BB bernilai nol.

Untuk database yang sudah berjalan, jalankan `database/migrations/20261213_integrasi_bb_produksi.sql` satu kali. Instalasi baru sudah memuat tabel audit pada `database/sia_mulia_flow.sql`.

## Cakupan integrasi operasional saat ini

| Pemicu | Dampak lintas siklus |
|---|---|
| Penerimaan pembelian lolos QC + pemetaan SKU | Stok bahan baku Produksi bertambah dan kartu mutasi bahan tercatat |
| Pengeluaran bahan untuk perintah produksi | Stok bahan Produksi berkurang; biaya BB masuk ke perintah produksi |
| Persetujuan daftar gaji + timesheet TKL terverifikasi | Beban gaji di Akuntansi dan biaya TKL pada perintah produksi terkait |
| Penerimaan barang jadi disetujui + pemetaan SKU | Stok barang jadi Pendapatan bertambah |
| HPP produksi dihitung | BB/TKL/BOP menjadi BDP lalu dipindahkan ke persediaan barang jadi; nilai mutasi masuk Pendapatan diperbarui |
| Sales Order disetujui/pending stok | Kebutuhan bersih masuk antrean PPIC; perintah produksi dibuat oleh PPIC dan tetap perlu persetujuan |
| Surat Jalan dikirim | Stok Pendapatan berkurang; mutasi keluar tercatat; HPP penjualan diposting ke Akuntansi |
| Invoice penjualan diterbitkan | Piutang dan pendapatan tercatat di Akuntansi |
| Kas pelanggan diterima | Kas/bank bertambah dan piutang berkurang |
| Faktur pembelian lolos three-way matching | Persediaan/PPN masukan dan utang usaha tercatat di Akuntansi |
| Pembayaran pemasok / gaji dicatat dibayar | Utang terkait berkurang dan kas/bank berkurang |

Jurnal lintas siklus mengalir ke Jurnal Umum, Buku Besar, Neraca Saldo, dan laporan berdasarkan aturan peristiwa. Pemetaan SKU, rekening bank, akun, BOM, periode akuntansi, serta nomor referensi tetap harus valid. Integrasi tidak boleh dianggap sukses jika salah satu prasyarat tersebut belum dipenuhi.
