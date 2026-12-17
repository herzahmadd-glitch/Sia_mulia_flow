# SIA MBR — Tahap 2: Entri Jurnal dan Buku Besar

Tahap ini mengaktifkan dua modul yang sebelumnya masih berupa kerangka:

- **Entri Jurnal:** membuat jurnal manual, menambah/menghapus baris, menghitung debit-kredit otomatis, menyimpan Draft, mengubah Draft, dan mem-posting jurnal.
- **Buku Besar:** memilih akun dan periode, melihat saldo awal, mutasi debit/kredit, serta saldo akhir berdasarkan jurnal Posted.
- **Jurnal Umum:** Draft manual sekarang memiliki tautan **Edit draft**.

## Cara memasang update

1. Pastikan folder website yang aktif adalah `C:\xampp\htdocs\sia_mbr`.
2. Ekstrak ZIP update ini.
3. Salin folder `sia_mbr` dari ZIP ke `C:\xampp\htdocs\`.
4. Saat Windows bertanya apakah file dengan nama sama akan diganti, pilih **Replace/Yes**.
5. Jangan menghapus atau mengganti `config/database.php` karena file itu berisi pengaturan koneksi lokal kamu.
6. Jangan import ulang file SQL. Database yang sudah berhasil diimpor tetap digunakan.
7. Pastikan Apache dan MySQL aktif, lalu buka `http://localhost/sia_mbr/` dan login seperti biasa.

## Uji fungsi tahap 2

1. Buka **Entri Jurnal**.
2. Isi tanggal, siklus, dan keterangan.
3. Tambahkan minimal dua baris. Pilih akun Detail aktif.
4. Isi debit pada satu baris dan kredit pada baris lain dengan nominal yang sama.
5. Coba **Simpan draft** dahulu. Pastikan nomor jurnal muncul dan draft tampil pada tabel bawah.
6. Buka draft, lalu tekan **Posting Jurnal**.
7. Pastikan status menjadi Posted pada Jurnal Umum.
8. Buka **Buku Besar**, pilih akun yang digunakan dan periode yang sama. Mutasi Posted harus tampil.

## Catatan keamanan dan akuntansi

- Form mengizinkan Draft yang belum seimbang, tetapi Posting mensyaratkan minimal dua baris, total debit sama dengan kredit, dan total lebih dari nol.
- Database tetap menjadi pengaman terakhir melalui trigger. Jurnal Posted tidak dapat diedit atau dihapus; koreksi harus memakai jurnal pembalik sesuai rancangan database.
- Nomor jurnal dibuat oleh stored procedure `sp_nomor_dokumen`.
- Hak akses `Jurnal & Laporan` dibaca dari tabel `hak_akses`.
- Update ini belum mengaktifkan unggah rekening koran, validasi periode, laporan PDF, maupun sinkronisasi lintas siklus. Modul tersebut akan dikerjakan pada tahap berikutnya.
