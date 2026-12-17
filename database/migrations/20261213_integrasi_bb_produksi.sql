-- Jalankan satu kali pada database sia_mulia_flow.
-- Audit integrasi pemakaian bahan baku Produksi -> biaya BB perintah produksi.
CREATE TABLE IF NOT EXISTS sia_integrasi_bb_produksi (
  id_integrasi BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_pb VARCHAR(20) NOT NULL,
  id_bahan VARCHAR(10) NOT NULL,
  id_biaya INT NOT NULL,
  no_perintah VARCHAR(20) NOT NULL,
  nilai_bb DECIMAL(15,2) NOT NULL,
  disinkronkan_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_integrasi),
  UNIQUE KEY uq_sia_bb_pb_bahan (no_pb,id_bahan),
  UNIQUE KEY uq_sia_bb_id_biaya (id_biaya),
  KEY idx_sia_bb_perintah (no_perintah)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
