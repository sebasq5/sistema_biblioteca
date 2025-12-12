-- Migration: Add hora_ingreso and hora_salida columns to reservas
ALTER TABLE reservas
  ADD COLUMN hora_ingreso TIME NULL AFTER hora_fin,
  ADD COLUMN hora_salida TIME NULL AFTER hora_ingreso;