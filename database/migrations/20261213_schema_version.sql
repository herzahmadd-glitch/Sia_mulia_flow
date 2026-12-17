-- Idempotent: aman dijalankan berulang kali pada schema pusat.
CREATE TABLE IF NOT EXISTS `sia_schema_version` (
  `version_code` VARCHAR(40) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `sia_schema_version` (`version_code`,`description`)
VALUES ('2026.12.13-integrated-v1','Schema pusat lintas siklus MuliaFlow: PD, PG, PR, PAY, AK dan audit integrasi')
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`);
