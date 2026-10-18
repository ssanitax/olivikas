-- PDF de factura asociado a un gasto o factura común.
ALTER TABLE gastos
  ADD COLUMN archivo_pdf VARCHAR(255) NULL AFTER notas;
