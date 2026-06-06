-- Kilos de cosecha opcionales (p. ej. solo litros de aceite o solo fecha de cierre).
ALTER TABLE cosechas
  MODIFY kilos DECIMAL(12,2) NULL;
