SET NAMES utf8mb4;
-- Corrige acentos de bancos importados antes do "SET NAMES utf8mb4" no schema.sql.
-- Só altera nomes com codificação dupla (bytes C3 83 / C3 82, ex.: "MÃºsica"); nomes corretos não são tocados.
-- Pode ser rodado mais de uma vez sem problema.
--   sudo mysql trocai < database/migrations/002_corrige_acentos.sql
UPDATE interests SET name=CONVERT(CAST(CONVERT(name USING latin1) AS BINARY) USING utf8mb4)
 WHERE HEX(name) REGEXP '^(..)*C3(82|83)';
UPDATE swap_categories SET name=CONVERT(CAST(CONVERT(name USING latin1) AS BINARY) USING utf8mb4)
 WHERE HEX(name) REGEXP '^(..)*C3(82|83)';
