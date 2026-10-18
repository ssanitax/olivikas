-- Kilos opcionales en ventas; importe total cuando no hay kg.
ALTER TABLE liquidaciones
  MODIFY kilos DECIMAL(12,2) NULL,
  MODIFY precio_por_kilo DECIMAL(12,4) NULL;

ALTER TABLE liquidaciones
  ADD COLUMN importe_total DECIMAL(12,2) NULL AFTER precio_por_kilo;
