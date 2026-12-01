CREATE TABLE membership_applications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  member_id VARCHAR(32) NULL UNIQUE,
  certificate_number VARCHAR(40) NULL UNIQUE,
  access_token_hash CHAR(64) NOT NULL UNIQUE,
  full_name VARCHAR(120) NOT NULL,
  mobile VARCHAR(10) NOT NULL,
  email VARCHAR(190) NULL,
  city VARCHAR(100) NOT NULL,
  district VARCHAR(100) NOT NULL,
  state VARCHAR(100) NOT NULL,
  category ENUM('General Member', 'Social Worker', 'Volunteer Member', 'Community Member') NOT NULL,
  contribution_amount INT UNSIGNED NOT NULL,
  registration_date DATE NOT NULL,
  application_message VARCHAR(500) NULL,
  status ENUM(
    'application_submitted',
    'payment_pending',
    'verification_pending',
    'membership_approved',
    'certificate_issued',
    'rejected',
    'suspended'
  ) NOT NULL DEFAULT 'application_submitted',
  payment_reference VARCHAR(120) NULL,
  payment_verified_at DATETIME NULL,
  approved_at DATETIME NULL,
  issued_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_membership_status_created (status, created_at),
  KEY idx_membership_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE membership_admin_login_throttle (
  address_hash CHAR(64) NOT NULL,
  attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at INT UNSIGNED NOT NULL,
  locked_until INT UNSIGNED NULL,
  PRIMARY KEY (address_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE membership_audit_logs (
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
