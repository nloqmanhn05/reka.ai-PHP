<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$company = trim($_POST['company'] ?? '');
$plan = trim($_POST['message'] ?? '');
$meetingDate = trim($_POST['meeting_date'] ?? '');
$meetingTime = trim($_POST['meeting_time'] ?? '');

if ($name === '' || $email === '' || $plan === '' || $meetingDate === '' || $meetingTime === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please complete all required fields.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Enter a valid email address (e.g. name@company.my).']);
    exit;
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

try {
    $pdo = get_db_connection();
    start_secure_session();
    $sessionUser = current_user();
    $userId = null;
    if ($sessionUser !== null && !empty($sessionUser['id'])) {
        $userId = (int) $sessionUser['id'];
    } else {
        $uStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $uStmt->execute([$email]);
        $foundUser = $uStmt->fetchColumn();
        if ($foundUser !== false) {
            $userId = (int) $foundUser;
        }
    }

    $planKey = null;
    $pStmt = $pdo->prepare('SELECT plan_key FROM plans WHERE LOWER(plan_key) = LOWER(?) OR LOWER(name) = LOWER(?) LIMIT 1');
    $pStmt->execute([$plan, $plan]);
    $foundPlan = $pStmt->fetchColumn();
    if ($foundPlan !== false) {
        $planKey = (string) $foundPlan;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO inquiries (user_id, name, email, company, plan_key, plan, meeting_date, meeting_time)
         VALUES (:user_id, :name, :email, :company, :plan_key, :plan, :meeting_date, :meeting_time)'
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':name' => $name,
        ':email' => $email,
        ':company' => $company,
        ':plan_key' => $planKey,
        ':plan' => $plan,
        ':meeting_date' => $meetingDate,
        ':meeting_time' => $meetingTime,
    ]);

    echo json_encode([
        'ok' => true,
        'message' => "Thank you! Your message has been received. We'll reply within 1 business day.",
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Could not save your inquiry right now. Please try again later.',
    ]);
}
