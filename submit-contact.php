<?php
header('Content-Type: application/json; charset=utf-8');

function fail(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(['ok' => false, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'Method not allowed.');
}

[$name, $email, $company, $plan, $meetingDate, $meetingTime] = array_map(
    static fn(string $key) => trim($_POST[$key] ?? ''),
    ['name', 'email', 'company', 'message', 'meeting_date', 'meeting_time']
);

if ($name === '' || $email === '' || $plan === '' || $meetingDate === '' || $meetingTime === '') {
    fail(422, 'Please complete all required fields.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail(422, 'Enter a valid email address (e.g. name@company.my).');
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

try {
    $conn = get_db_connection();
    $sessionUser = current_user();
    if (!empty($sessionUser['id'])) {
        $userId = (int) $sessionUser['id'];
    } else {
        $foundUser = db_fetch_value($conn, 'SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1', [$email], 's');
        $userId = $foundUser === null ? null : (int) $foundUser;
    }

    $foundPlan = db_fetch_value(
        $conn,
        'SELECT plan_key FROM plans WHERE LOWER(plan_key) = LOWER(?) OR LOWER(name) = LOWER(?) LIMIT 1',
        [$plan, $plan],
        'ss'
    );
    $planKey = $foundPlan === null ? null : (string) $foundPlan;

    db_exec(
        $conn,
        'INSERT INTO inquiries (user_id, name, email, company, plan_key, plan, meeting_date, meeting_time)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$userId, $name, $email, $company, $planKey, $plan, $meetingDate, $meetingTime],
        'isssssss'
    );

    echo json_encode([
        'ok' => true,
        'message' => "Thank you! Your message has been received. We'll reply within 1 business day.",
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    fail(500, 'Could not save your inquiry right now. Please try again later.');
}
