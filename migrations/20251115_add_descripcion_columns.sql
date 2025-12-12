-- Agrega columnas faltantes "descripcion" para evitar errores en consultas
-- Ejecutar en la base de datos srb_db

ALTER TABLE aulas
  ADD COLUMN descripcion VARCHAR(200) NULL AFTER nombre;

ALTER TABLE cubiculos
  ADD COLUMN descripcion VARCHAR(255) NULL AFTER nombre;