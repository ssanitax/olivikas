-- 007 — Enlace a cartografía por olivar
USE olivikas;

ALTER TABLE explotaciones
  ADD COLUMN enlace_cartografia VARCHAR(1000) NULL AFTER nombre;
