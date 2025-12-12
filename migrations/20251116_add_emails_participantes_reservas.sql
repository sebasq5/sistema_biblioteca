-- Agregar columna para almacenar emails de participantes en formato JSON
-- Fecha: 2025-11-16

USE srb_db;

ALTER TABLE reservas 
ADD COLUMN emails_participantes TEXT NULL 
COMMENT 'JSON con emails de todos los participantes (quien reserva + acompañantes)' 
AFTER num_personas;
