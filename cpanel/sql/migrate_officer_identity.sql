CREATE TABLE IF NOT EXISTS cikoko_officer_identity (
  user_id VARCHAR(80) NOT NULL PRIMARY KEY,
  revision INT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  ktp MEDIUMBLOB NOT NULL,
  ktp_mime VARCHAR(32) NOT NULL,
  selfie MEDIUMBLOB NOT NULL,
  selfie_mime VARCHAR(32) NOT NULL,
  profile_photo MEDIUMBLOB NULL,
  profile_mime VARCHAR(32) NULL,
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX identity_queue (status,updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cikoko_officer_identity_review (
  user_id VARCHAR(80) NOT NULL,
  revision INT UNSIGNED NOT NULL,
  reviewer_id VARCHAR(80) NOT NULL,
  decision ENUM('approved','rejected') NOT NULL,
  reviewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id,revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
