-- ============================================================
--  Signalement Djibouti : mise à jour v2 (pour une base DÉJÀ installée)
--  À exécuter UNE fois : phpMyAdmin > base signalement_djibouti > onglet SQL
--  Ajoute la table des notifications. Aucune donnée n'est perdue.
-- ============================================================
USE signalement_djibouti;

CREATE TABLE IF NOT EXISTS notifications (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  signalement_id INT UNSIGNED NULL,
  message        VARCHAR(255) NOT NULL,
  lu             TINYINT(1) NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_not_user FOREIGN KEY (user_id)        REFERENCES users(id)        ON DELETE CASCADE,
  CONSTRAINT fk_not_sig  FOREIGN KEY (signalement_id) REFERENCES signalements(id) ON DELETE CASCADE,
  INDEX idx_notif (user_id, lu, created_at)
) ENGINE=InnoDB;
