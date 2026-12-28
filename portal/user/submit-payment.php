<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function fail(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'Method not allowed.');
}

require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

start_secure_session();
$authUser = current_user();
if ($authUser === null || ($authUser['role'] ?? '') !== 'user') {
    fail(401, 'Please sign in as a customer to place an order.');
}

$conn = get_db_connection();
$catalog = require dirname(__DIR__, 2) . '/includes/packages.php';
$dbPackages = get_db_plans($conn);
$packages = $dbPackages !== [] ? $dbPackages : $catalog['packages'];

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$packageKey = strtolower(trim((string) ($_POST['package'] ?? '')));
$paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));

$isCustom = empty($packages[$packageKey]['buyable']);

if ($name === '' || $email === '' || $phone === '' || $packageKey === '' || (!$isCustom && $paymentMethod === '')) {
    fail(422, 'Please complete all required fields.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail(422, 'Enter a valid email address (e.g. name@company.my).');
}
if (preg_match('/^[0-9+\-\s()]{8,25}$/', $phone) !== 1) {
    fail(422, 'Enter a valid phone number (e.g. +60 12-345 6789).');
}
if (!array_key_exists($packageKey, $packages)) {
    fail(422, 'Invalid package selected.');
}
if ($isCustom) {
    $paymentMethod = 'Scoped on call';
} elseif (!array_key_exists($paymentMethod, $catalog['payment_methods'])) {
    fail(422, 'Invalid payment method selected.');
}

$selectedPackage = $packages[$packageKey];
$reference = 'REKA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$agentName = $selectedPackage['name'] . ' AI Agent';
$eta = date('d M Y', strtotime('+14 days'));

$inTx = false;
try {
    mysqli_begin_transaction($conn);
    $inTx = true;

    db_exec(
        $conn,
        'INSERT INTO payments (user_id, reference, name, email, phone, package_key, package_name, agent_name, price_label, payment_method, status, eta)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            (int) $authUser['id'],
            $reference,
            $name,
            $email,
            $phone,
            $packageKey,
            $selectedPackage['name'],
            $agentName,
            $selectedPackage['price_label'],
            $paymentMethod,
            'pending',
            $eta,
        ],
        'isssssssssss'
    );

    if (!empty($selectedPackage['is_agent']) && (int) ($selectedPackage['token_limit'] ?? 0) > 0) {
        $monthlyStr = trim((string) ($selectedPackage['monthly'] ?? ''));

        db_exec(
            $conn,
            'INSERT INTO user_agents (user_id, plan_key, agent_name, tier_label, next_billing, billing_note, api_used, api_limit, status)
             VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)',
            [
                (int) $authUser['id'],
                $packageKey,
                $agentName,
                $selectedPackage['name'] . ' · AI Agent',
                $monthlyStr !== '' ? date('d M Y', strtotime('+30 days')) : 'One-time setup',
                $monthlyStr !== '' ? ltrim($monthlyStr, '+ ') : 'No recurring fee',
                (int) $selectedPackage['token_limit'],
                'building',
            ],
            'isssssis'
        );
    }

    mysqli_commit($conn);
    $inTx = false;

    echo json_encode([
        'ok'        => true,
        'reference' => $reference,
        'redirect'  => 'billing.php?ref=' . rawurlencode($reference),
        'message'   => "Order request {$reference} received for {$selectedPackage['name']} ({$paymentMethod}).",
    ]);
} catch (Throwable $e) {
    if ($inTx) {
        mysqli_rollback($conn);
    }
    error_log($e->getMessage());
    fail(500, 'Could not process your order right now. Please try again later.');
}
