-- Migration: Add cancelado_at column to reservas
-- Run this in MySQL after initial schema if not present.
ALTER TABLE reservas
  ADD COLUMN cancelado_at TIMESTAMP NULL AFTER notas;