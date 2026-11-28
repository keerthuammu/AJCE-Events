-- Public event catalogue for the homepage.
-- Safe to import more than once. It does not drop account tables.

USE ajce_event_management;

CREATE TABLE IF NOT EXISTS events (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(80) NOT NULL,
  title VARCHAR(180) NOT NULL,
  category VARCHAR(80) NOT NULL,
  sdg_goal VARCHAR(80) NULL,
  track VARCHAR(40) NOT NULL,
  department VARCHAR(160) NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NULL,
  date_label VARCHAR(80) NOT NULL,
  start_time VARCHAR(40) NOT NULL,
  end_time VARCHAR(40) NULL,
  venue VARCHAR(180) NOT NULL,
  fee INT UNSIGNED NOT NULL DEFAULT 0,
  tone VARCHAR(20) NOT NULL DEFAULT 'navy',
  summary VARCHAR(500) NOT NULL,
  about TEXT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_events_slug (slug),
  KEY idx_events_dates (starts_on, ends_on),
  KEY idx_events_track (track)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_staff (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  role ENUM('owner', 'coordinator') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_event_staff_role (event_id, user_id, role),
  KEY idx_event_staff_user (user_id, role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS certificates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  certificate_code VARCHAR(40) NULL,
  issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_certificates_code (certificate_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
