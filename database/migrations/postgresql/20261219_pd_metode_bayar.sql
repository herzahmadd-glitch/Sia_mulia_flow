-- Siklus Pendapatan: tambahkan metode pembayaran yang dibaca aplikasi.
-- Aman dijalankan berulang kali pada PostgreSQL / Supabase.
BEGIN;

ALTER TABLE public.pd_penerimaan_kas
    ADD COLUMN IF NOT EXISTS metode_bayar VARCHAR(30) NOT NULL DEFAULT 'Tunai';

UPDATE public.pd_penerimaan_kas
SET metode_bayar = 'Tunai'
WHERE metode_bayar IS NULL OR BTRIM(metode_bayar) = '';

COMMIT;
