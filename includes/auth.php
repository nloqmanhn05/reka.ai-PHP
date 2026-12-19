<?php

declare(strict_types=1);

const ADMIN_ALLOWED_EMAIL = 'admin@reka.com';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $parts = array_values(array_filter($parts, static fn(string $p): bool => $p !== ''));
    if (count($parts) === 0) {
        return 'U';
    }
    if (count($parts) === 1) {
        return strtoupper(substr($parts[0], 0, 2));
    }
    return strtoupper($parts[0][0] . $parts[count($parts) - 1][0]);
}

function login_user(array $userRow): void
{
    start_secure_session();
    session_regenerate_id(true);
    $name = (string) ($userRow['name'] ?? 'User');
    $_SESSION['auth_user'] = [
        'id'           => (int) $userRow['id'],
        'user_code'    => (string) ($userRow['user_code'] ?? ''),
        'name'         => $name,
        'first_name'   => explode(' ', trim($name))[0] ?: $name,
        'initials'     => user_initials($name),
        'email'        => (string) ($userRow['email'] ?? ''),
        'role'         => (string) ($userRow['role'] ?? 'user'),
        'phone'        => (string) ($userRow['phone'] ?? ''),
        'company'      => (string) ($userRow['company'] ?? ''),
        'member_since' => !empty($userRow['created_at']) ? date('d M Y', strtotime((string) $userRow['created_at'])) : date('d M Y'),
    ];
}

function current_user(): ?array
{
    start_secure_session();
    $u = $_SESSION['auth_user'] ?? null;
    return is_array($u) ? $u : null;
}

function logout_user(): void
{
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_role(string $expectedRole, string $signinPath = '../../signin.php'): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: ' . $signinPath);
        exit;
    }

    if ($expectedRole === 'admin') {
        if ($user['role'] !== 'admin' || strtolower($user['email']) !== ADMIN_ALLOWED_EMAIL) {
            header('Location: ../user%20module/dashboard.php');
            exit;
        }
    } elseif ($expectedRole === 'user' && $user['role'] !== 'user') {
        header('Location: ../admin%20module/admindashboard.php');
        exit;
    }

    return $user;
}
