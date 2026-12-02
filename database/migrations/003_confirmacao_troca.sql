SET NAMES utf8mb4;
-- Confirmação de troca: guarda com quem o dono trocou.
--   sudo mysql trocai < database/migrations/003_confirmacao_troca.sql
ALTER TABLE swaps ADD COLUMN completion_partner_id BIGINT UNSIGNED NULL AFTER completion_requested_by,
  ADD CONSTRAINT fk_swaps_completion_partner FOREIGN KEY (completion_partner_id) REFERENCES users(id) ON DELETE SET NULL;
