<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

start_secure_session();
$authUser = current_user();
if ($authUser === null || ($authUser['role'] ?? '') !== 'user') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Please sign in as a customer to place an order.']);
    exit;
}

$pdo = get_db_connection();
$catalog = require dirname(__DIR__, 2) . '/includes/packages.php';
$dbPackages = get_db_plans($pdo);
$packages = $dbPackages !== [] ? $dbPackages : $catalog['packages'];
$paymentMethods = $catalog['payment_methods'];

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$packageKey = strtolower(trim((string) ($_POST['package'] ?? '')));
$paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));

$isCustom = empty($packages[$packageKey]['buyable']);

if ($name === '' || $email === '' || $phone === '' || $packageKey === '' || (!$isCustom && $paymentMethod === '')) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please complete all required fields.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Enter a valid email address (e.g. name@company.my).']);
    exit;
}

if (preg_match('/^[0-9+\-\s()]{8,25}$/', $phone) !== 1) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Enter a valid phone number (e.g. +60 12-345 6789).']);
    exit;
}

if (!array_key_exists($packageKey, $packages)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Invalid package selected.']);
    exit;
}

if ($isCustom) {
    $paymentMethod = 'Scoped on call';
} elseif (!array_key_exists($paymentMethod, $paymentMethods)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Invalid payment method selected.']);
    exit;
}

$selectedPackage = $packages[$packageKey];
$reference = 'REKA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$agentName = $selectedPackage['name'] . ' AI Agent';
$eta = date('d M Y', strtotime('+14 days'));

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO payments (user_id, reference, name, email, phone, package_key, package_name, agent_name, price_label, payment_method, status, eta)
         VALUES (:user_id, :reference, :name, :email, :phone, :package_key, :package_name, :agent_name, :price_label, :payment_method, :status, :eta)'
    );
    $stmt->execute([
        ':user_id'        => (int) $authUser['id'],
        ':reference'      => $reference,
        ':name'           => $name,
        ':email'          => $email,
        ':phone'          => $phone,
        ':package_key'    => $packageKey,
        ':package_name'   => $selectedPackage['name'],
        ':agent_name'     => $agentName,
        ':price_label'    => $selectedPackage['price_label'],
        ':payment_method' => $paymentMethod,
        ':status'         => 'pending',
        ':eta'            => $eta,
    ]);

    if (!empty($selectedPackage['is_agent']) && (int) ($selectedPackage['token_limit'] ?? 0) > 0) {
        $monthlyStr = trim((string) ($selectedPackage['monthly'] ?? ''));
        $nextBilling = $monthlyStr !== '' ? date('d M Y', strtotime('+30 days')) : 'One-time setup';
        $billingNote = $monthlyStr !== '' ? ltrim($monthlyStr, '+ ') : 'No recurring fee';

        $agentStmt = $pdo->prepare(
            'INSERT INTO user_agents (user_id, plan_key, agent_name, tier_label, next_billing, billing_note, api_used, api_limit, status)
             VALUES (:user_id, :plan_key, :agent_name, :tier_label, :next_billing, :billing_note, 0, :api_limit, :status)'
        );
        $agentStmt->execute([
            ':user_id'      => (int) $authUser['id'],
            ':plan_key'     => $packageKey,
            ':agent_name'   => $agentName,
            ':tier_label'   => $selectedPackage['name'] . ' · AI Agent',
            ':next_billing' => $nextBilling,
            ':billing_note' => $billingNote,
            ':api_limit'    => (int) $selectedPackage['token_limit'],
            ':status'       => 'building',
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'ok'        => true,
        'reference' => $reference,
        'redirect'  => 'billing.php?ref=' . rawurlencode($reference),
        'message'   => "Order request {$reference} received for {$selectedPackage['name']} ({$paymentMethod}).",
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Could not process your order right now. Please try again later.',
    ]);
}
