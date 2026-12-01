<?php
if (!defined('MEMBERSHIP_APP_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}

define('MEMBERSHIP_DB_DSN', 'mysql:host=localhost;dbname=YOUR_CPANEL_DATABASE;charset=utf8mb4');
define('MEMBERSHIP_DB_USER', 'YOUR_CPANEL_DATABASE_USER');
define('MEMBERSHIP_DB_PASSWORD', 'CHANGE_THIS_DATABASE_PASSWORD');

define('MEMBERSHIP_ADMIN_EMAIL', 'admin@example.org');
// Generate with: php -r "echo password_hash('your-long-admin-password', PASSWORD_DEFAULT), PHP_EOL;"
define('MEMBERSHIP_ADMIN_PASSWORD_HASH', 'PASTE_A_PASSWORD_HASH_HERE');
define('MEMBERSHIP_NGO_NAME', 'Ayush Menat Foundation');
define('MEMBERSHIP_FOUNDER_NAME', 'Mahendra Menat (M S)');
define('MEMBERSHIP_FOUNDER_NAME_GU', 'મહેન્દ્ર મેણાત (M S)');
define('MEMBERSHIP_FOUNDER_LOCATION_GU', 'નવાઘરા, મેઘરજ, અરવલ્લી, ગુજરાત — ૩૮૩૩૫૦');
