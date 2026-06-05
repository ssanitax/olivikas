-- Litros de aceite obtenidos en cada cosecha (opcional).
ALTER TABLE cosechas
  ADD COLUMN litros_aceite DECIMAL(12,2) NULL AFTER kilos;
