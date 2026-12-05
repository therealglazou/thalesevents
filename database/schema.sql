-- ThalesEvents - schéma MySQL / MariaDB (utf8mb4)
-- Idempotent : peut être rejoué sans perte de données.

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(190) NOT NULL,
  first_name    VARCHAR(100) NOT NULL,
  last_name     VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','creator') NOT NULL DEFAULT 'creator',
  created_at    DATETIME NOT NULL,
  updated_at    DATETIME NULL,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type                  ENUM('seminar','webinar') NOT NULL,
  format                ENUM('onsite','hybrid','remote') NOT NULL,
  language              ENUM('fr','en') NOT NULL DEFAULT 'fr',
  title_fr              VARCHAR(255) NOT NULL,
  title_en              VARCHAR(255) NOT NULL,
  description_fr        MEDIUMTEXT NULL,
  description_en        MEDIUMTEXT NULL,
  location_fr           VARCHAR(255) NULL,
  location_en           VARCHAR(255) NULL,
  authority_fr          VARCHAR(255) NULL,
  authority_en          VARCHAR(255) NULL,
  invitation_type       ENUM('open','restricted') NOT NULL DEFAULT 'open',
  validation_mode       ENUM('none','creator') NOT NULL DEFAULT 'none',
  capacity              INT UNSIGNED NULL,
  registration_deadline DATETIME NOT NULL,
  banner_image          VARCHAR(255) NULL,
  banner_title          TINYINT(1) NOT NULL DEFAULT 0,
  hide_unit             TINYINT(1) NOT NULL DEFAULT 0,
  public_token          CHAR(24) NOT NULL,
  is_published          TINYINT(1) NOT NULL DEFAULT 0,
  created_by            INT UNSIGNED NULL,
  created_at            DATETIME NOT NULL,
  updated_at            DATETIME NULL,
  UNIQUE KEY uq_events_token (public_token),
  CONSTRAINT fk_events_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_dates (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   INT UNSIGNED NOT NULL,
  event_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time   TIME NOT NULL,
  KEY idx_dates_event (event_id, event_date, start_time),
  CONSTRAINT fk_dates_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_creators (
  event_id INT UNSIGNED NOT NULL,
  user_id  INT UNSIGNED NOT NULL,
  added_at DATETIME NOT NULL,
  PRIMARY KEY (event_id, user_id),
  KEY idx_ec_user (user_id),
  CONSTRAINT fk_ec_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_ec_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_allowed_emails (
  event_id INT UNSIGNED NOT NULL,
  email    VARCHAR(190) NOT NULL,
  PRIMARY KEY (event_id, email),
  CONSTRAINT fk_allowed_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invitations (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id      INT UNSIGNED NOT NULL,
  email         VARCHAR(190) NOT NULL,
  first_sent_at DATETIME NOT NULL,
  last_sent_at  DATETIME NOT NULL,
  send_count    INT UNSIGNED NOT NULL DEFAULT 1,
  UNIQUE KEY uq_inv (event_id, email),
  CONSTRAINT fk_inv_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registrations (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id     INT UNSIGNED NOT NULL,
  first_name   VARCHAR(100) NOT NULL,
  last_name    VARCHAR(100) NOT NULL,
  unit         VARCHAR(190) NOT NULL,
  email        VARCHAR(190) NOT NULL,
  status       ENUM('pending','confirmed') NOT NULL,
  created_at   DATETIME NOT NULL,
  confirmed_at DATETIME NULL,
  UNIQUE KEY uq_reg (event_id, email),
  CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  name  VARCHAR(100) NOT NULL PRIMARY KEY,
  value TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mail_log (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   INT UNSIGNED NULL,
  recipient  VARCHAR(190) NOT NULL,
  subject    VARCHAR(255) NOT NULL,
  kind       VARCHAR(30) NOT NULL,
  status     ENUM('sent','failed') NOT NULL,
  error      TEXT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_mail_event (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket     VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_rl (bucket, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demandes de création de compte Créateur (formulaire public de la page de connexion).
-- Le mot de passe est haché dès la réception : il n'est jamais stocké en clair.
CREATE TABLE IF NOT EXISTS account_requests (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(190) NOT NULL,
  first_name    VARCHAR(100) NOT NULL,
  last_name     VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  language      ENUM('fr','en') NOT NULL DEFAULT 'fr',
  ip            VARCHAR(45) NULL,
  created_at    DATETIME NOT NULL,
  UNIQUE KEY uq_account_requests_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Onglets d'informations d'un évènement (16 au maximum), bilingues, dans l'ordre choisi par le Créateur.
CREATE TABLE IF NOT EXISTS event_sections (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   INT UNSIGNED NOT NULL,
  position   SMALLINT UNSIGNED NOT NULL,
  title_fr   VARCHAR(120) NOT NULL,
  title_en   VARCHAR(120) NOT NULL DEFAULT '',
  body_fr    MEDIUMTEXT NULL,
  body_en    MEDIUMTEXT NULL,
  KEY idx_sections_event (event_id, position),
  CONSTRAINT fk_sections_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Textes riches sauvegardés par chaque utilisateur pour être réutilisés (menu ⇄ des zones de texte riche).
CREATE TABLE IF NOT EXISTS rich_snippets (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  name       VARCHAR(100) NOT NULL,
  html       MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_snippet_name (user_id, name),
  CONSTRAINT fk_snippets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.8.0 : questions personnalisées du formulaire d'inscription, et réponses
CREATE TABLE IF NOT EXISTS event_fields (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id  INT UNSIGNED NOT NULL,
  position  SMALLINT UNSIGNED NOT NULL,
  type      VARCHAR(20) NOT NULL,
  required  TINYINT(1) NOT NULL DEFAULT 0,
  label_fr  VARCHAR(200) NOT NULL,
  label_en  VARCHAR(200) NOT NULL DEFAULT '',
  help_fr   TEXT NULL,
  help_en   TEXT NULL,
  settings  MEDIUMTEXT NULL,
  KEY idx_fields_event (event_id, position),
  CONSTRAINT fk_fields_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registration_answers (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  registration_id INT UNSIGNED NOT NULL,
  field_id        INT UNSIGNED NOT NULL,
  value           MEDIUMTEXT NOT NULL,
  display         MEDIUMTEXT NOT NULL,
  UNIQUE KEY uq_answer (registration_id, field_id),
  KEY idx_answers_field (field_id),
  CONSTRAINT fk_answers_reg FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE,
  CONSTRAINT fk_answers_field FOREIGN KEY (field_id) REFERENCES event_fields(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
