-- Reparto de ventas conjuntas: por olivas, por kg de cosecha o a partes iguales.
ALTER TABLE liquidaciones ADD COLUMN reparto VARCHAR(20) NULL AFTER notas;
