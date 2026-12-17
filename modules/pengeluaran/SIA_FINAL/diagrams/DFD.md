# DFD SIA MBR — Siklus Pengeluaran

DFD ini menggambarkan aliran data untuk sembilan modul Siklus Pengeluaran.

## DFD Level 0 (Diagram Konteks)
```mermaid
flowchart LR
  ADM[Admin Master Data]
  KAS[Staff Kasir]
  AK[Staff Akuntansi]
  SUP[Pemasok]
  SIA((Sistem Informasi Akuntansi MBR))
  ADM -->|Data pemasok, item, karyawan, COA, rekening| SIA
  SIA -->|Konfirmasi dan daftar master data| ADM
  AK -->|PR, PO, penerimaan, QC, faktur, matching| SIA
  SIA -->|Status transaksi, laporan pembelian, laporan hutang| AK
  KAS -->|Voucher dan data pembayaran| SIA
  SIA -->|Daftar tagihan, status approval, bukti pembayaran| KAS
  SIA -->|Purchase Order| SUP
  SUP -->|Barang, surat jalan, faktur pemasok| SIA
```

## DFD Level 1 — Siklus Pengeluaran
```mermaid
flowchart TB
  AK[Staff Akuntansi]
  KAS[Staff Kasir]
  SUP[Pemasok]
  P1((1.0 Kelola Purchase Requisition))
  P2((2.0 Buat Purchase Order))
  P3((3.0 Terima Barang dan QC))
  P4((4.0 Catat Faktur dan Three-Way Matching))
  P5((5.0 Proses Pembayaran dan Approval))
  P6((6.0 Susun Laporan Pembelian dan Hutang))
  D1[(D1 Master Data)]
  D2[(D2 PR dan PO)]
  D3[(D3 Penerimaan dan QC)]
  D4[(D4 Faktur dan Matching)]
  D5[(D5 Pembayaran dan Approval)]
  AK -->|Permintaan pembelian| P1
  D1 --> P1
  P1 --> D2
  D2 -->|PR sebagai dasar| P2
  AK -->|Pilih pemasok dan rincian| P2
  D1 --> P2
  P2 -->|PO| D2
  P2 -->|Purchase Order| SUP
  SUP -->|Barang dan surat jalan| P3
  D2 -->|PO acuan penerimaan| P3
  P3 -->|Penerimaan dan hasil QC| D3
  SUP -->|Faktur pemasok| P4
  D2 -->|Data PO| P4
  D3 -->|Barang diterima dan lolos QC| P4
  P4 -->|Faktur terverifikasi dan hasil matching| D4
  D4 -->|Tagihan terverifikasi| P5
  KAS -->|Instruksi pembayaran| P5
  D1 -->|Rekening bank dan karyawan| P5
  P5 -->|Voucher dan keputusan approval| D5
  D5 -->|Status pembayaran dan utang| KAS
  D2 --> P6
  D4 --> P6
  D5 --> P6
  P6 -->|Laporan pembelian dan hutang| AK
```

## DFD Level 2 — Three-Way Matching
```mermaid
flowchart LR
  PO[(Data Purchase Order)] --> M((4.1 Cocokkan PO))
  GR[(Data Penerimaan dan QC)] --> M
  INV[(Data Faktur Pemasok)] --> M
  M --> C{Sesuai?}
  C -->|Ya| OK((4.2 Tandai Terverifikasi))
  C -->|Perbedaan harga| REV((4.3 Perlu Review))
  C -->|Kuantitas tidak sesuai| NO((4.4 Tidak Cocok))
  OK --> DB[(Data hasil matching)]
  REV --> DB
  NO --> DB
  DB --> AP[Tagihan terverifikasi dapat masuk proses pembayaran]
```

## Keterangan
- Entitas eksternal: Admin Master Data, Staff Kasir, Staff Akuntansi, dan Pemasok.
- Laporan pembelian dan hutang mengambil data dari tabel transaksi.
- Pembayaran baru dicatat mengurangi saldo utang dan saldo rekening setelah voucher disetujui dan ditandai sudah dibayar.
