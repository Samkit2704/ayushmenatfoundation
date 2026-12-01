<?php
declare(strict_types=1);

define('MEMBERSHIP_APP_BOOTSTRAPPED', true);
$configFile = __DIR__ . '/membership-config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Membership registration is not configured on this host yet. Please contact the foundation.']);
    exit;
}
require $configFile;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_data(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw === false ? '' : $raw, true);
    return is_array($data) ? $data : [];
}

function database(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $pdo = new PDO(MEMBERSHIP_DB_DSN, MEMBERSHIP_DB_USER, MEMBERSHIP_DB_PASSWORD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function clean_text(mixed $value, int $maxLength): string
{
    $value = is_scalar($value) ? (string)$value : '';
    $text = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value) ?? '');
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength, 'UTF-8');
    }
    preg_match_all('/./us', $text, $characters);
    return implode('', array_slice($characters[0] ?? [], 0, $maxLength));
}

function text_length(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    preg_match_all('/./us', $text, $characters);
    return count($characters[0] ?? []);
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'httponly' => true,
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function require_admin(): void
{
    if (empty($_SESSION['membership_admin'])) {
        respond(401, ['error' => 'Administrator sign-in required.']);
    }
    if ((int)($_SESSION['last_activity'] ?? 0) < time() - 1800) {
        $_SESSION = [];
        session_destroy();
        respond(401, ['error' => 'Your administrator session expired. Sign in again.']);
    }
    $_SESSION['last_activity'] = time();
}

function require_csrf(array $data): void
{
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['membership_csrf'] ?? '';
    if (!is_string($provided) || !is_string($expected) || $expected === '' ||
        !hash_equals($expected, $provided)) {
        respond(403, ['error' => 'Your session expired. Refresh the page and try again.']);
    }
}

function status_label(string $status): string
{
    return [
        'application_submitted' => 'Application Submitted',
        'payment_pending' => 'Payment Pending',
        'verification_pending' => 'Verification Pending',
        'membership_approved' => 'Membership Approved',
        'certificate_issued' => 'Certificate Issued',
        'rejected' => 'Rejected',
        'suspended' => 'Suspended',
    ][$status] ?? 'Application Submitted';
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';

    if ($action === 'verify' && $method === 'GET') {
        $memberId = clean_text($_GET['member_id'] ?? '', 32);
        $stmt = database()->prepare(
            "SELECT member_id, certificate_number, full_name, category, issued_at, status
             FROM membership_applications
             WHERE (member_id = ? OR certificate_number = ?)
               AND certificate_number IS NOT NULL
               AND status IN ('certificate_issued', 'suspended')"
        );
        $stmt->execute([$memberId, $memberId]);
        $member = $stmt->fetch();
        if (!$member) {
            respond(404, ['verified' => false, 'error' => 'No issued membership certificate found for that ID.']);
        }
        if ($member['status'] === 'suspended') {
            respond(200, [
                'verified' => false,
                'revoked' => true,
                'certificate_number' => $member['certificate_number'],
                'status' => 'Revoked',
            ]);
        }
        respond(200, [
            'verified' => true,
            'member_id' => $member['member_id'],
            'certificate_number' => $member['certificate_number'],
            'full_name' => $member['full_name'],
            'category' => $member['category'],
            'issued_at' => $member['issued_at'],
            'status' => 'Certificate Issued',
        ]);
    }

    if ($action === 'csrf' && $method === 'GET') {
        start_session();
        $_SESSION['membership_csrf'] ??= bin2hex(random_bytes(32));
        respond(200, ['csrf' => $_SESSION['membership_csrf']]);
    }

    if ($action === 'application' && $method === 'POST') {
        $data = request_data();
        $name = clean_text($data['full_name'] ?? '', 120);
        $mobileValue = is_scalar($data['mobile'] ?? null) ? (string)$data['mobile'] : '';
        $mobile = preg_replace('/[\s\-()]/', '', $mobileValue) ?? '';
        $mobile = preg_replace('/^(?:\+91|91|0)(?=[6-9][0-9]{9}$)/', '', $mobile) ?? '';
        $email = is_scalar($data['email'] ?? null) ? trim((string)$data['email']) : '';
        $city = clean_text($data['city'] ?? '', 100);
        $district = clean_text($data['district'] ?? '', 100);
        $state = clean_text($data['state'] ?? '', 100);
        $category = clean_text($data['category'] ?? '', 40);
        $amount = filter_var($data['amount'] ?? null, FILTER_VALIDATE_INT);
        $message = clean_text($data['message'] ?? '', 500);
        $categories = ['General Member', 'Social Worker', 'Volunteer Member', 'Community Member'];

        if (text_length($name) < 2 || !preg_match('/^[6-9][0-9]{9}$/', $mobile) ||
            $city === '' || $district === '' || $state === '' ||
            !in_array($category, $categories, true) || $amount === false || $amount < 1001 ||
            ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190))) {
            respond(422, ['error' => 'Please check the required details. Membership contributions must be whole rupees of at least ₹1,001.']);
        }

        $token = bin2hex(random_bytes(32));
        $registrationDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
        $stmt = database()->prepare(
            "INSERT INTO membership_applications
             (access_token_hash, full_name, mobile, email, city, district, state, category,
              contribution_amount, registration_date, application_message, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'application_submitted')"
        );
        $stmt->execute([
            hash('sha256', $token), $name, $mobile, $email !== '' ? $email : null,
            $city, $district, $state, $category, $amount, $registrationDate,
            $message !== '' ? $message : null,
        ]);
        respond(201, [
            'token' => $token,
            'registration_date' => $registrationDate,
            'status' => 'Application Submitted',
        ]);
    }

    if ($action === 'status' && $method === 'POST') {
        $data = request_data();
        $token = is_string($data['token'] ?? null) ? $data['token'] : '';
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            respond(422, ['error' => 'The membership status link is invalid.']);
        }
        $stmt = database()->prepare(
            'SELECT full_name, category, contribution_amount, registration_date, city, district, state,
                    status, member_id, certificate_number, approved_at, issued_at
             FROM membership_applications WHERE access_token_hash = ?'
        );
        $stmt->execute([hash('sha256', $token)]);
        $application = $stmt->fetch();
        if (!$application) {
            respond(404, ['error' => 'Membership application not found.']);
        }
        $application['status_label'] = status_label($application['status']);
        $application['ngo_name'] = MEMBERSHIP_NGO_NAME;
        $application['founder_name'] = MEMBERSHIP_FOUNDER_NAME;
        $application['founder_name_gu'] = MEMBERSHIP_FOUNDER_NAME_GU;
        $application['founder_location_gu'] = MEMBERSHIP_FOUNDER_LOCATION_GU;
        respond(200, $application);
    }

    if (str_starts_with($action, 'admin_')) {
        start_session();

        if ($action === 'admin_login' && $method === 'POST') {
            if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
                respond(400, ['error' => 'Administrator sign-in is available only over HTTPS.']);
            }
            $data = request_data();
            require_csrf($data);
            $password = is_scalar($data['password'] ?? null) ? (string)$data['password'] : '';
            $email = is_string($data['email'] ?? null) ? strtolower(trim($data['email'])) : '';
            $now = time();
            $addressHash = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            $pdo = database();
            $pdo->beginTransaction();
            $insert = $pdo->prepare(
                'INSERT IGNORE INTO membership_admin_login_throttle
                 (address_hash, attempt_count, window_started_at) VALUES (?, 0, ?)'
            );
            $insert->execute([$addressHash, $now]);
            $lookup = $pdo->prepare('SELECT * FROM membership_admin_login_throttle WHERE address_hash = ? FOR UPDATE');
            $lookup->execute([$addressHash]);
            $throttle = $lookup->fetch();
            if ((int)($throttle['locked_until'] ?? 0) > $now) {
                $pdo->rollBack();
                respond(429, ['error' => 'Too many sign-in attempts. Please wait 15 minutes before trying again.']);
            }
            $windowStarted = (int)$throttle['window_started_at'];
            $attempts = $windowStarted < $now - 900 ? 0 : (int)$throttle['attempt_count'];
            $emailValid = defined('MEMBERSHIP_ADMIN_EMAIL') &&
                hash_equals(strtolower(MEMBERSHIP_ADMIN_EMAIL), $email);
            $passwordHash = defined('MEMBERSHIP_ADMIN_PASSWORD_HASH')
                ? MEMBERSHIP_ADMIN_PASSWORD_HASH
                : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            $passwordMatches = password_verify($password, $passwordHash);
            $passwordValid = $emailValid && defined('MEMBERSHIP_ADMIN_PASSWORD_HASH') && $passwordMatches;
            if (!$passwordValid) {
                $attempts++;
                $lockedUntil = $attempts >= 5 ? $now + 900 : null;
                $update = $pdo->prepare(
                    'UPDATE membership_admin_login_throttle
                     SET attempt_count = ?, window_started_at = ?, locked_until = ? WHERE address_hash = ?'
                );
                $update->execute([$attempts, $attempts === 1 ? $now : $windowStarted, $lockedUntil, $addressHash]);
                $pdo->commit();
                usleep(400000);
                respond($attempts >= 5 ? 429 : 401, [
                    'error' => $attempts >= 5
                        ? 'Too many sign-in attempts. Please wait 15 minutes before trying again.'
                        : 'The administrator password was not accepted.',
                ]);
            }
            $reset = $pdo->prepare(
                'UPDATE membership_admin_login_throttle
                 SET attempt_count = 0, window_started_at = ?, locked_until = NULL WHERE address_hash = ?'
            );
            $reset->execute([$now, $addressHash]);
            $pdo->commit();
            session_regenerate_id(true);
            $_SESSION['membership_admin'] = true;
            $_SESSION['administrator_email'] = MEMBERSHIP_ADMIN_EMAIL;
            $_SESSION['last_activity'] = time();
            $_SESSION['membership_csrf'] = bin2hex(random_bytes(32));
            $audit = $pdo->prepare(
                'INSERT INTO membership_audit_logs (administrator, action, summary)
                 VALUES (?, ?, ?)'
            );
            $audit->execute([MEMBERSHIP_ADMIN_EMAIL, 'admin_login', 'Administrator signed in.']);
            respond(200, ['csrf' => $_SESSION['membership_csrf']]);
        }

        if ($action === 'admin_logout' && $method === 'POST') {
            require_admin();
            $data = request_data();
            require_csrf($data);
            $audit = database()->prepare(
                'INSERT INTO membership_audit_logs (administrator, action, summary)
                 VALUES (?, ?, ?)'
            );
            $audit->execute([
                (string)($_SESSION['administrator_email'] ?? 'configured administrator'),
                'admin_logout',
                'Administrator signed out.',
            ]);
            $_SESSION = [];
            session_destroy();
            respond(200, ['ok' => true]);
        }

        require_admin();

        if ($action === 'admin_dashboard' && $method === 'GET') {
            $stats = database()->query(
                "SELECT COUNT(*) AS applications,
                        SUM(status IN ('application_submitted', 'payment_pending', 'verification_pending')) AS pending,
                        SUM(status = 'verification_pending') AS payment_verified_awaiting_review,
                        SUM(status IN ('membership_approved', 'certificate_issued')) AS approved,
                        SUM(status = 'certificate_issued') AS certificates,
                        SUM(status = 'rejected') AS rejected,
                        SUM(status = 'suspended') AS suspended
                 FROM membership_applications"
            )->fetch();
            $monthly = database()->query(
                "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS applications
                 FROM membership_applications
                 WHERE created_at >= DATE_FORMAT(DATE_SUB(CURRENT_DATE(), INTERVAL 5 MONTH), '%Y-%m-01')
                 GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                 ORDER BY month"
            )->fetchAll();
            $recent = database()->query(
                'SELECT id, action, application_id, summary, created_at
                 FROM membership_audit_logs ORDER BY id DESC LIMIT 8'
            )->fetchAll();
            respond(200, [
                'memberships' => array_map(static fn($value) => (int)($value ?? 0), $stats),
                'monthly_memberships' => $monthly,
                'recent_activity' => $recent,
                'connected_modules' => ['memberships' => true, 'donations' => false, 'volunteers' => false, 'content' => false],
            ]);
        }

        if ($action === 'admin_list' && $method === 'GET') {
            $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
            $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
            $allowedStatuses = ['application_submitted', 'payment_pending', 'verification_pending', 'membership_approved', 'certificate_issued', 'rejected', 'suspended'];
            $where = [];
            $values = [];
            if ($query !== '') {
                $where[] = '(full_name LIKE ? OR mobile LIKE ? OR member_id LIKE ? OR city LIKE ? OR district LIKE ?)';
                $search = '%' . clean_text($query, 100) . '%';
                array_push($values, $search, $search, $search, $search, $search);
            }
            if (in_array($status, $allowedStatuses, true)) {
                $where[] = 'status = ?';
                $values[] = $status;
            }
            $sql = 'SELECT id, member_id, certificate_number, full_name, mobile, email, city, district, state, category,
                           contribution_amount, registration_date, status, payment_reference, created_at
                    FROM membership_applications';
            if ($where) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY created_at DESC LIMIT 500';
            $stmt = database()->prepare($sql);
            $stmt->execute($values);
            $rows = $stmt->fetchAll();
            respond(200, ['applications' => $rows]);
        }

        if ($action === 'admin_transition' && $method === 'POST') {
            $data = request_data();
            require_csrf($data);
            $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
            $transition = is_string($data['transition'] ?? null) ? $data['transition'] : '';
            $reference = clean_text($data['payment_reference'] ?? '', 120);
            if (!$id || !in_array($transition, ['payment_pending', 'verify_payment', 'approve', 'issue_certificate', 'reject', 'suspend', 'revoke_certificate'], true)) {
                respond(422, ['error' => 'Invalid membership action.']);
            }

            $pdo = database();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM membership_applications WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                $pdo->rollBack();
                respond(404, ['error' => 'Membership application not found.']);
            }

            $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
            $auditAction = '';
            $auditSummary = '';
            if ($transition === 'payment_pending' && $row['status'] === 'application_submitted') {
                $update = $pdo->prepare("UPDATE membership_applications SET status = 'payment_pending' WHERE id = ?");
                $update->execute([$id]);
                $auditAction = 'payment_pending';
                $auditSummary = 'Marked membership application payment as pending.';
            } elseif ($transition === 'verify_payment' && $row['status'] === 'payment_pending') {
                $update = $pdo->prepare(
                    "UPDATE membership_applications SET status = 'verification_pending',
                     payment_reference = ?, payment_verified_at = ? WHERE id = ?"
                );
                $update->execute([$reference !== '' ? $reference : null, $now, $id]);
                $auditAction = 'payment_verified';
                $auditSummary = 'Administrator recorded payment verification.';
            } elseif ($transition === 'approve' && $row['status'] === 'verification_pending' && $row['payment_verified_at'] !== null) {
                $year = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y');
                $memberId = sprintf('NGO-MEM-%s-%04d', $year, (int)$row['id']);
                $update = $pdo->prepare(
                    "UPDATE membership_applications SET status = 'membership_approved',
                     member_id = ?, approved_at = ? WHERE id = ? AND member_id IS NULL"
                );
                $update->execute([$memberId, $now, $id]);
                if ($update->rowCount() !== 1) {
                    $pdo->rollBack();
                    respond(409, ['error' => 'A unique membership ID could not be assigned. No certificate was issued.']);
                }
                $auditAction = 'membership_approved';
                $auditSummary = 'Approved membership and assigned member ID ' . $memberId . '.';
            } elseif ($transition === 'issue_certificate' && $row['status'] === 'membership_approved' &&
                $row['payment_verified_at'] !== null && $row['member_id'] !== null) {
                $year = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y');
                $certificateNumber = sprintf('NGO-CERT-%s-%04d', $year, (int)$row['id']);
                $update = $pdo->prepare(
                    "UPDATE membership_applications SET status = 'certificate_issued',
                     certificate_number = ?, issued_at = ? WHERE id = ? AND certificate_number IS NULL"
                );
                $update->execute([$certificateNumber, $now, $id]);
                if ($update->rowCount() !== 1) {
                    $pdo->rollBack();
                    respond(409, ['error' => 'A unique certificate number could not be assigned. The certificate was not issued.']);
                }
                $auditAction = 'certificate_issued';
                $auditSummary = 'Issued official certificate ' . $certificateNumber . ' for ' . (string)$row['member_id'] . '.';
            } elseif ($transition === 'reject' && in_array($row['status'], ['application_submitted', 'payment_pending', 'verification_pending'], true)) {
                $update = $pdo->prepare("UPDATE membership_applications SET status = 'rejected' WHERE id = ?");
                $update->execute([$id]);
                $auditAction = 'membership_rejected';
                $auditSummary = 'Rejected a membership application.';
            } elseif ($transition === 'suspend' && in_array($row['status'], ['membership_approved', 'certificate_issued'], true)) {
                $update = $pdo->prepare("UPDATE membership_applications SET status = 'suspended' WHERE id = ?");
                $update->execute([$id]);
                $auditAction = 'membership_suspended';
                $auditSummary = 'Suspended a member; certificate verification is disabled.';
            } elseif ($transition === 'revoke_certificate' && $row['status'] === 'certificate_issued') {
                $update = $pdo->prepare("UPDATE membership_applications SET status = 'suspended' WHERE id = ?");
                $update->execute([$id]);
                $auditAction = 'certificate_revoked';
                $auditSummary = 'Revoked certificate ' . (string)$row['certificate_number'] . '.';
            } else {
                $pdo->rollBack();
                respond(409, ['error' => 'This action is not allowed for the application’s current status.']);
            }
            $audit = $pdo->prepare(
                'INSERT INTO membership_audit_logs (administrator, action, application_id, summary)
                 VALUES (?, ?, ?, ?)'
            );
            $audit->execute([
                (string)($_SESSION['administrator_email'] ?? 'configured administrator'),
                $auditAction,
                $id,
                $auditSummary,
            ]);
            $pdo->commit();
            respond(200, ['ok' => true]);
        }
    }

    respond(404, ['error' => 'Unknown membership request.']);
} catch (Throwable $error) {
    error_log('Membership system error: ' . $error->getMessage());
    respond(500, ['error' => 'The membership service could not complete the request. Please try again or contact the foundation.']);
}
