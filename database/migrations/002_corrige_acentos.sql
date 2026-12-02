SET NAMES utf8mb4;
-- Corrige acentos de bancos importados antes do "SET NAMES utf8mb4" no schema.sql.
--   sudo mysql trocai < database/migrations/002_corrige_acentos.sql
UPDATE interests SET name=CONVERT(CAST(CONVERT(name USING latin1) AS BINARY) USING utf8mb4) WHERE name LIKE '%Ã%';
UPDATE swap_categories SET name=CONVERT(CAST(CONVERT(name USING latin1) AS BINARY) USING utf8mb4) WHERE name LIKE '%Ã%';
