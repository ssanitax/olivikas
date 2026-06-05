-- 008 — Enlace «cómo llegar» por olivar
USE olivikas;

ALTER TABLE explotaciones
  ADD COLUMN enlace_como_llegar VARCHAR(1000) NULL AFTER enlace_cartografia;
