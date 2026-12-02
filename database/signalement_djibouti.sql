-- ============================================================
--  Signalement Djibouti : base de données (MySQL / MariaDB - XAMPP)
--  Importer via phpMyAdmin > Importer
-- ============================================================
CREATE DATABASE IF NOT EXISTS signalement_djibouti
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE signalement_djibouti;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications, login_attempts, historique_statuts, commentaires, signalements, quartiers, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Utilisateurs ----------
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom           VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  telephone     VARCHAR(30)  NULL,
  mot_de_passe  VARCHAR(255) NOT NULL,              -- hash bcrypt (password_hash)
  role          ENUM('citoyen','agent','admin') NOT NULL DEFAULT 'citoyen',
  actif         TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Catégories ----------
CREATE TABLE categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom  VARCHAR(100) NOT NULL UNIQUE,
  icone VARCHAR(10) NOT NULL DEFAULT '📍'
) ENGINE=InnoDB;

-- ---------- Quartiers ----------
CREATE TABLE quartiers (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom  VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------- Signalements ----------
CREATE TABLE signalements (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  categorie_id  INT UNSIGNED NOT NULL,
  quartier_id   INT UNSIGNED NOT NULL,
  titre         VARCHAR(150) NOT NULL,
  description   TEXT NOT NULL,
  adresse       VARCHAR(255) NULL,
  latitude      DECIMAL(10,7) NULL,
  longitude     DECIMAL(10,7) NULL,
  photo         VARCHAR(255) NULL,
  statut        ENUM('nouveau','en_cours','resolu','rejete') NOT NULL DEFAULT 'nouveau',
  priorite      ENUM('basse','moyenne','haute') NOT NULL DEFAULT 'moyenne',
  agent_id      INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_sig_user  FOREIGN KEY (user_id)      REFERENCES users(id)       ON DELETE CASCADE,
  CONSTRAINT fk_sig_cat   FOREIGN KEY (categorie_id) REFERENCES categories(id),
  CONSTRAINT fk_sig_quart FOREIGN KEY (quartier_id)  REFERENCES quartiers(id),
  CONSTRAINT fk_sig_agent FOREIGN KEY (agent_id)     REFERENCES users(id)       ON DELETE SET NULL,
  INDEX idx_statut (statut),
  INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ---------- Commentaires ----------
CREATE TABLE commentaires (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  signalement_id INT UNSIGNED NOT NULL,
  user_id        INT UNSIGNED NOT NULL,
  contenu        TEXT NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_com_sig  FOREIGN KEY (signalement_id) REFERENCES signalements(id) ON DELETE CASCADE,
  CONSTRAINT fk_com_user FOREIGN KEY (user_id)        REFERENCES users(id)        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Historique des statuts ----------
CREATE TABLE historique_statuts (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  signalement_id INT UNSIGNED NOT NULL,
  user_id        INT UNSIGNED NOT NULL,
  ancien_statut  VARCHAR(20) NULL,
  nouveau_statut VARCHAR(20) NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_his_sig  FOREIGN KEY (signalement_id) REFERENCES signalements(id) ON DELETE CASCADE,
  CONSTRAINT fk_his_user FOREIGN KEY (user_id)        REFERENCES users(id)        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Notifications ----------
CREATE TABLE notifications (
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

-- ---------- Tentatives de connexion (anti brute-force) ----------
CREATE TABLE login_attempts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(150) NOT NULL,
  ip         VARCHAR(45)  NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login (email, ip, created_at)
) ENGINE=InnoDB;

-- ---------- Données initiales ----------
INSERT INTO categories (nom, icone) VALUES
 ('Déchets / Propreté','🗑️'), ('Route endommagée','🚧'), ('Éclairage public','💡'),
 ('Fuite d\'eau','💧'), ('Électricité','⚡'), ('Assainissement / Égouts','🚰'),
 ('Insécurité','🚨'), ('Autre','📍');

INSERT INTO quartiers (nom) VALUES
 ('Quartier 1'),('Quartier 2'),('Quartier 3'),('Quartier 4'),('Quartier 5'),('Quartier 6'),('Quartier 7'),
 ('Balbala'),('Boulaos'),('Ras-Dika'),('Héron'),('Gabode'),('Einguela'),('Arhiba'),('Hayableh'),
 ('PK12'),('Salines Ouest'),('Salines Est'),('Cité Stade'),('Haramous');

-- Compte administrateur initial
--   email : admin@djib-signal.dj
--   mot de passe : Admin@2026!   (À CHANGER dès la première connexion)
INSERT INTO users (nom, email, telephone, mot_de_passe, role) VALUES
 ('Administrateur', 'admin@djib-signal.dj', NULL,
  '$2y$10$YxOuU2ykwCJOGIXfVAD5H.AJc3zZ0SM8su36tAuQtJVYdrWFCxa4y', 'admin');
