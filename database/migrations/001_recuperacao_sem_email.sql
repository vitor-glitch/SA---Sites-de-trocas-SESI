SET NAMES utf8mb4;
-- Rode uma vez em bancos criados antes desta versão:
--   sudo mysql trocai < database/migrations/001_recuperacao_sem_email.sql
ALTER TABLE users ADD COLUMN recovery_code_hash VARCHAR(255) NULL AFTER password_hash;
