-- KhoonKiAwaz database schema (MySQL 8 / MariaDB 10.6+)
-- Run: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS khoonkiawaz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE khoonkiawaz;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_log, event_attendees, events, reports, donation_offers,
                     contact_requests, requests, donor_profiles, users;
SET FOREIGN_KEY_CHECKS = 1;

-- Every account. A user can be a donor and a requester at the same time (FR-2).
CREATE TABLE users (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(80)  NOT NULL,
  email            VARCHAR(120) NOT NULL UNIQUE,
  password_hash    VARCHAR(255) NOT NULL,                    -- bcrypt (NFR-6)
  role             ENUM('member','admin') NOT NULL DEFAULT 'member',
  is_donor         TINYINT(1)   NOT NULL DEFAULT 0,
  status           ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending',
  verify_token     CHAR(64)     NULL,                        -- SHA-256 of the emailed token (FR-1)
  reset_token      CHAR(64)     NULL,                        -- SHA-256 of the reset token (FR-3)
  reset_expires    DATETIME     NULL,
  email_verified_at DATETIME    NULL,
  last_login_at    DATETIME     NULL,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Donor details (FR-4 to FR-7). The phone number is never selected by public queries (NFR-7).
CREATE TABLE donor_profiles (
  user_id            INT UNSIGNED PRIMARY KEY,
  blood_group        ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NULL,
  gender             ENUM('Female','Male') NULL,
  age                TINYINT UNSIGNED NULL,
  area               VARCHAR(40)  NULL,
  phone              VARCHAR(15)  NULL,
  last_donation_date DATE         NULL,
  donation_count     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_available       TINYINT(1)   NOT NULL DEFAULT 1,
  confirmed_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- last availability confirmation
  reminder_sent_at   DATETIME     NULL,                                -- 90-day reminder (FR-7)
  updated_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_donor_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_donor_search (blood_group, is_available, area)               -- fast search (NFR-2)
) ENGINE=InnoDB;

-- Urgent blood requests (FR-10 to FR-12).
CREATE TABLE requests (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_id        INT UNSIGNED NOT NULL,
  patient_blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  units               TINYINT UNSIGNED NOT NULL,
  hospital            VARCHAR(120) NOT NULL,
  area                VARCHAR(40)  NULL,                   -- NULL = notify donors in all areas
  contact_phone       VARCHAR(15)  NOT NULL,
  deadline            DATETIME     NOT NULL,
  status              ENUM('pending','approved','rejected','fulfilled','removed') NOT NULL DEFAULT 'pending',
  notified_count      SMALLINT UNSIGNED NOT NULL DEFAULT 0,  -- donors emailed on approval (FR-13)
  approved_by         INT UNSIGNED NULL,
  approved_at         DATETIME NULL,
  fulfilled_at        DATETIME NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_req_user  FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_req_admin FOREIGN KEY (approved_by)  REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_req_feed (status, deadline)
) ENGINE=InnoDB;

-- "Contact donor": the donor accepts (shares number) or declines (FR-14, NFR-10).
CREATE TABLE contact_requests (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_id INT UNSIGNED NOT NULL,
  donor_id     INT UNSIGNED NOT NULL,
  request_id   INT UNSIGNED NULL,
  status       ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  responded_at DATETIME NULL,
  CONSTRAINT fk_cr_req   FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cr_donor FOREIGN KEY (donor_id)     REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cr_rq    FOREIGN KEY (request_id)   REFERENCES requests(id) ON DELETE SET NULL,
  INDEX idx_cr_daily (requester_id, created_at)
) ENGINE=InnoDB;

-- "I can donate" on the request feed: the donor consents to share their number with that requester.
CREATE TABLE donation_offers (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  donor_id   INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_offer (request_id, donor_id),
  CONSTRAINT fk_off_req   FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_off_donor FOREIGN KEY (donor_id)   REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Reports of suspicious requests (FR-16).
CREATE TABLE reports (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id  INT UNSIGNED NOT NULL,
  reporter_id INT UNSIGNED NOT NULL,
  reason      VARCHAR(40)  NOT NULL,
  details     VARCHAR(300) NULL,
  status      ENUM('open','dismissed','actioned') NOT NULL DEFAULT 'open',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_report (request_id, reporter_id),
  CONSTRAINT fk_rep_req  FOREIGN KEY (request_id)  REFERENCES requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_rep_user FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Campus blood drives (FR-15).
CREATE TABLE events (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(100) NOT NULL,
  venue      VARCHAR(100) NOT NULL,
  event_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time   TIME NOT NULL,
  organiser  VARCHAR(100) NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ev_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE event_attendees (
  event_id INT UNSIGNED NOT NULL,
  user_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (event_id, user_id),
  CONSTRAINT fk_att_ev   FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_att_user FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- Automatic activity log: logins, failed logins, contact attempts, reports (used to detect abuse).
CREATE TABLE activity_log (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(40)  NOT NULL,
  detail     VARCHAR(200) NULL,
  ip         VARCHAR(45)  NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_log_action (action, created_at),
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
