-- 009 — Superficie (m²) y número de olivas por olivar
USE olivikas;

ALTER TABLE explotaciones
  ADD COLUMN superficie_m2 DECIMAL(12,2) NULL AFTER enlace_cartografia;

ALTER TABLE explotaciones
  ADD COLUMN num_olivas INT UNSIGNED NULL AFTER superficie_m2;
