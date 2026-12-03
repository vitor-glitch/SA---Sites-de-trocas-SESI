SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS trocai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE trocai;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 recovery_code_hash VARCHAR(255) NULL,
 full_name VARCHAR(160) NOT NULL,
 public_name VARCHAR(120) NOT NULL,
 description TEXT NULL,
 course VARCHAR(120) NULL,
 class_name VARCHAR(80) NULL,
 profile_photo VARCHAR(255) NULL,
 role ENUM('student','director','admin') NOT NULL DEFAULT 'student',
 status ENUM('pending','active','inactive','suspended','deleted') NOT NULL DEFAULT 'pending',
 email_verified_at DATETIME NULL,
 average_rating DECIMAL(3,2) NOT NULL DEFAULT 0,
 rating_count INT UNSIGNED NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_users_role_status(role,status)
) ENGINE=InnoDB;

CREATE TABLE interests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(80) NOT NULL UNIQUE,
 active BOOLEAN NOT NULL DEFAULT TRUE,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE user_interests (
 user_id BIGINT UNSIGNED NOT NULL,
 interest_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(user_id,interest_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(interest_id) REFERENCES interests(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE email_verifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_verification_expiry(expires_at)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(190) NOT NULL,
 ip_address VARCHAR(45) NOT NULL,
 successful BOOLEAN NOT NULL DEFAULT FALSE,
 attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_login_attempt(email,ip_address,attempted_at)
) ENGINE=InnoDB;

CREATE TABLE swap_categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE swaps (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 category_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(160) NOT NULL,
 description TEXT NOT NULL,
 condition_state ENUM('Novo','Seminovo','Usado') NOT NULL,
 desired_items TEXT NULL,
 status ENUM('active','paused','completed','archived','removed') NOT NULL DEFAULT 'active',
 archived_at DATETIME NULL,
 completion_requested_by BIGINT UNSIGNED NULL,
 completion_partner_id BIGINT UNSIGNED NULL,
 completed_at DATETIME NULL,
 last_updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(category_id) REFERENCES swap_categories(id),
 CONSTRAINT fk_swaps_completion_partner FOREIGN KEY (completion_partner_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_swaps_status_updated(status,last_updated_at),
 FULLTEXT INDEX ft_swaps_search(title,description,desired_items)
) ENGINE=InnoDB;

CREATE TABLE swap_photos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 swap_id BIGINT UNSIGNED NOT NULL,
 storage_path VARCHAR(255) NOT NULL,
 original_name VARCHAR(255) NULL,
 mime_type VARCHAR(100) NOT NULL,
 sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(swap_id) REFERENCES swaps(id) ON DELETE CASCADE,
 INDEX idx_swap_photos(swap_id,sort_order)
) ENGINE=InnoDB;

CREATE TABLE favorites (
 user_id BIGINT UNSIGNED NOT NULL,
 swap_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,swap_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(swap_id) REFERENCES swaps(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE conversations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 swap_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(swap_id) REFERENCES swaps(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE conversation_participants (
 conversation_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 last_read_at DATETIME NULL,
 PRIMARY KEY(conversation_id,user_id),
 FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 conversation_id BIGINT UNSIGNED NOT NULL,
 sender_id BIGINT UNSIGNED NOT NULL,
 body TEXT NULL,
 edited_at DATETIME NULL,
 deleted_for_everyone_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_messages_conversation_created(conversation_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE message_hidden_by (
 message_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 hidden_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(message_id,user_id),
 FOREIGN KEY(message_id) REFERENCES messages(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE message_photos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 message_id BIGINT UNSIGNED NOT NULL,
 storage_path VARCHAR(255) NOT NULL,
 mime_type VARCHAR(100) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(message_id) REFERENCES messages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_blocks (
 blocker_id BIGINT UNSIGNED NOT NULL,
 blocked_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(blocker_id,blocked_id),
 FOREIGN KEY(blocker_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(blocked_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT chk_no_self_block CHECK (blocker_id <> blocked_id)
) ENGINE=InnoDB;

CREATE TABLE swap_confirmations (
 swap_id BIGINT UNSIGNED NOT NULL,
 confirmer_id BIGINT UNSIGNED NOT NULL,
 confirmed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(swap_id,confirmer_id),
 FOREIGN KEY(swap_id) REFERENCES swaps(id) ON DELETE CASCADE,
 FOREIGN KEY(confirmer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ratings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 swap_id BIGINT UNSIGNED NOT NULL,
 reviewer_id BIGINT UNSIGNED NOT NULL,
 reviewed_id BIGINT UNSIGNED NOT NULL,
 stars TINYINT UNSIGNED NOT NULL,
 comment TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(swap_id) REFERENCES swaps(id) ON DELETE CASCADE,
 FOREIGN KEY(reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(reviewed_id) REFERENCES users(id) ON DELETE CASCADE,
 UNIQUE KEY uq_rating(swap_id,reviewer_id,reviewed_id),
 CONSTRAINT chk_rating_stars CHECK (stars BETWEEN 1 AND 5),
 CONSTRAINT chk_rating_people CHECK (reviewer_id <> reviewed_id)
) ENGINE=InnoDB;

CREATE TABLE rating_responses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 rating_id BIGINT UNSIGNED NOT NULL UNIQUE,
 responder_id BIGINT UNSIGNED NOT NULL,
 body TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(rating_id) REFERENCES ratings(id) ON DELETE CASCADE,
 FOREIGN KEY(responder_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 type VARCHAR(80) NOT NULL,
 title VARCHAR(160) NOT NULL,
 message TEXT NOT NULL,
 link VARCHAR(255) NULL,
 read_at DATETIME NULL,
 email_sent_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_notifications_user_read(user_id,read_at,created_at)
) ENGINE=InnoDB;

CREATE TABLE reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reporter_id BIGINT UNSIGNED NOT NULL,
 target_type ENUM('profile','swap','message','rating','rating_response') NOT NULL,
 target_id BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(100) NOT NULL,
 description TEXT NULL,
 status ENUM('pending','in_review','resolved','rejected') NOT NULL DEFAULT 'pending',
 resolved_by BIGINT UNSIGNED NULL,
 resolution TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(reporter_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(resolved_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_reports_status(status,created_at)
) ENGINE=InnoDB;

CREATE TABLE lost_found (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 director_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(160) NOT NULL,
 description TEXT NOT NULL,
 photo_path VARCHAR(255) NULL,
 found_location VARCHAR(255) NULL,
 found_at DATE NULL,
 status ENUM('available','resolved','removed') NOT NULL DEFAULT 'available',
 resolved_at DATETIME NULL,
 returned_to BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(director_id) REFERENCES users(id),
 CONSTRAINT fk_lost_found_returned_to FOREIGN KEY (returned_to) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_lost_found_status(status,created_at)
) ENGINE=InnoDB;

CREATE TABLE lost_found_claims (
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

CREATE TABLE support_tickets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(160) NOT NULL,
 description TEXT NOT NULL,
 category VARCHAR(80) NOT NULL,
 status ENUM('open','in_review','resolved','closed') NOT NULL DEFAULT 'open',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_support_status(status,created_at)
) ENGINE=InnoDB;

CREATE TABLE support_responses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 ticket_id BIGINT UNSIGNED NOT NULL,
 responder_id BIGINT UNSIGNED NOT NULL,
 body TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
 FOREIGN KEY(responder_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE account_deletion_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 reason TEXT NULL,
 status ENUM('pending','approved','completed','rejected') NOT NULL DEFAULT 'pending',
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE ranking_points (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 period CHAR(7) NOT NULL,
 points INT NOT NULL DEFAULT 0,
 source VARCHAR(80) NOT NULL,
 source_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 UNIQUE KEY uq_ranking_source(user_id,source,source_id,period),
 INDEX idx_ranking_period_points(period,points)
) ENGINE=InnoDB;

CREATE TABLE ranking_winners (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 period CHAR(7) NOT NULL,
 category VARCHAR(80) NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 points INT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 UNIQUE KEY uq_ranking_winner(period,category,user_id)
) ENGINE=InnoDB;

CREATE TABLE medals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 description TEXT NULL,
 category VARCHAR(80) NOT NULL,
 target_value INT UNSIGNED NOT NULL DEFAULT 1,
 active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE user_medals (
 user_id BIGINT UNSIGNED NOT NULL,
 medal_id BIGINT UNSIGNED NOT NULL,
 earned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,medal_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(medal_id) REFERENCES medals(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ranking_settings (
 setting_key VARCHAR(100) PRIMARY KEY,
 setting_value VARCHAR(255) NOT NULL,
 updated_by BIGINT UNSIGNED NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE user_preferences (
 user_id BIGINT UNSIGNED PRIMARY KEY,
 theme ENUM('light','dark') NOT NULL DEFAULT 'light',
 email_notifications BOOLEAN NOT NULL DEFAULT TRUE,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE accepted_terms (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 document_type ENUM('terms','privacy') NOT NULL,
 document_version VARCHAR(30) NOT NULL,
 accepted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 UNIQUE KEY uq_terms_acceptance(user_id,document_type,document_version)
) ENGINE=InnoDB;

CREATE TABLE admin_audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 admin_id BIGINT UNSIGNED NOT NULL,
 action VARCHAR(100) NOT NULL,
 target_type VARCHAR(80) NULL,
 target_id BIGINT UNSIGNED NULL,
 justification TEXT NULL,
 ip_address VARCHAR(45) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(admin_id) REFERENCES users(id),
 INDEX idx_audit_action_created(action,created_at)
) ENGINE=InnoDB;

CREATE TABLE backup_records (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 backup_type ENUM('database','uploads','full') NOT NULL,
 status ENUM('success','failed') NOT NULL,
 storage_path VARCHAR(255) NULL,
 details TEXT NULL,
 started_at DATETIME NOT NULL,
 finished_at DATETIME NULL
) ENGINE=InnoDB;

INSERT INTO interests(name) VALUES ('Jogos'),('Tecnologia'),('Programação'),('Esportes'),('Música'),('Filmes e séries'),('Anime e mangá'),('Arte e desenho'),('Leitura'),('Fotografia');
INSERT INTO swap_categories(name) VALUES ('Materiais escolares'),('Livros e revistas'),('Jogos e acessórios'),('Eletrônicos'),('Roupas e acessórios'),('Esportes'),('Outros');
INSERT INTO ranking_settings(setting_key,setting_value) VALUES
 ('completed_swap','100'),('first_swap','50'),('positive_participation','25'),('medal_more_collaborative','200'),('medal_swap_master','300');
