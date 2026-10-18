-- Gasto repartido: cada dueño pagó su parte (no hay deuda entre socios).
ALTER TABLE gastos
  ADD COLUMN pago_cada_uno TINYINT(1) NOT NULL DEFAULT 0 AFTER pagado_por_usuario_id;
