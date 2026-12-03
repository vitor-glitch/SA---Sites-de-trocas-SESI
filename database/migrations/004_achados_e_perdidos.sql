SET NAMES utf8mb4;
-- Achados e perdidos: data em que foi encontrado, quem retirou, remoção e solicitações de retirada.
--   sudo mysql trocai < database/migrations/004_achados_e_perdidos.sql
ALTER TABLE lost_found
  MODIFY status ENUM('available','resolved','removed') NOT NULL DEFAULT 'available',
  ADD COLUMN found_at DATE NULL AFTER found_location,
  ADD COLUMN returned_to BIGINT UNSIGNED NULL AFTER resolved_at,
  ADD CONSTRAINT fk_lost_found_returned_to FOREIGN KEY (returned_to) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS lost_found_claims (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 item_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 message TEXT NULL,
 status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
 decided_by BIGINT UNSIGNED NULL,
 decided_at DATETIME NULL,
 decision_note VARCHAR(255) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(item_id) REFERENCES lost_found(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(decided_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_claims_status(status,created_at),
 INDEX idx_claims_item_user(item_id,user_id)
) ENGINE=InnoDB;
