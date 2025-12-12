-- Add approval workflow columns to reservas
ALTER TABLE reservas
  ADD COLUMN aprobacion_estado ENUM('PENDIENTE','APROBADA','RECHAZADA') NOT NULL DEFAULT 'PENDIENTE' AFTER estado_reserva,
  ADD COLUMN aprobacion_at DATETIME NULL AFTER aprobacion_estado,
  ADD COLUMN aprobado_por INT NULL AFTER aprobacion_at;

-- Optional: index to filter pending approvals quickly
CREATE INDEX idx_reservas_aprobacion_estado ON reservas (aprobacion_estado);
