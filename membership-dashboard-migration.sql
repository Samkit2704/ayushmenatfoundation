ALTER TABLE membership_applications
  ADD COLUMN certificate_number VARCHAR(40) NULL UNIQUE AFTER member_id,
  MODIFY status ENUM(
    'application_submitted',
    'payment_pending',
    'verification_pending',
    'membership_approved',
    'certificate_issued',
    'rejected',
    'suspended'
  ) NOT NULL DEFAULT 'application_submitted';

CREATE TABLE IF NOT EXISTS membership_admin_login_throttle (
  address_hash CHAR(64) NOT NULL,
  attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at INT UNSIGNED NOT NULL,
  locked_until INT UNSIGNED NULL,
  PRIMARY KEY (address_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membership_audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  administrator VARCHAR(190) NOT NULL,
  action VARCHAR(64) NOT NULL,
  application_id BIGINT UNSIGNED NULL,
  summary VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_membership_audit_created (created_at),
  KEY idx_membership_audit_application (application_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
