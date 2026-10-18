-- 011 — Referencia catastral por olivar (identificador fijo de la finca)
USE olivikas;

ALTER TABLE explotaciones
  ADD COLUMN referencia_catastral VARCHAR(30) NULL AFTER num_olivas;
