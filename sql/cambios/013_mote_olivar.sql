-- Apodo o mote familiar del olivar (opcional).
ALTER TABLE explotaciones
  ADD COLUMN mote VARCHAR(120) NULL AFTER nombre;
