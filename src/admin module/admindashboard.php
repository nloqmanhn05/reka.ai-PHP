<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

$authUser = require_role('admin');
$pdo = get_db_connection();

$user = [
    'first_name' => $authUser['first_name'],
    'full_name'  => $authUser['name'],
    'initials'   => $authUser['initials'],
    'role'       => 'Admin Workspace',
];

$userStats = $pdo->query(
    "SELECT COUNT(*) AS total_users,
            SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_users
     FROM users WHERE role = 'user'"
)->fetch() ?: ['total_users' => 0, 'active_users' => 0];

$orderStats = $pdo->query(
    "SELECT COUNT(*) AS total_orders,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE WHEN status != 'in_progress' THEN 1 ELSE 0 END) AS other_orders
     FROM payments WHERE status != 'cancelled'"
)->fetch() ?: ['total_orders' => 0, 'in_progress' => 0, 'other_orders' => 0];

$agentStats = $pdo->query(
    "SELECT COUNT(*) AS total_agents,
            SUM(CASE WHEN status = 'live' THEN 1 ELSE 0 END) AS active_agents
     FROM user_agents WHERE status != 'terminated'"
)->fetch() ?: ['total_agents' => 0, 'active_agents' => 0];

$stats = [
    [
        'label' => 'Total of users',
        'value' => (string) (int) ($userStats['total_users'] ?? 0),
        'sub'   => ((int) ($userStats['active_users'] ?? 0)) . ' active client workspaces',
    ],
    [
        'label' => 'Number of order',
        'value' => (string) (int) ($orderStats['total_orders'] ?? 0),
        'sub'   => ((int) ($orderStats['in_progress'] ?? 0)) . ' in progress · ' . ((int) ($orderStats['other_orders'] ?? 0)) . ' accepted/delivered',
    ],
    [
        'label' => 'Number of agents',
        'value' => (string) (int) ($agentStats['total_agents'] ?? 0),
        'sub'   => ((int) ($agentStats['active_agents'] ?? 0)) . ' live · ' . ((int) ($agentStats['total_agents'] ?? 0) - (int) ($agentStats['active_agents'] ?? 0)) . ' building',
    ],
];

$clientRows = $pdo->query(
    "SELECT u.name AS client_name, u.company, u.email,
            ua.agent_name AS product_name, ua.tier_label AS tier, ua.next_billing, ua.billing_note
     FROM user_agents ua
     INNER JOIN users u ON u.id = ua.user_id
     WHERE u.role = 'user' AND ua.status != 'terminated'
     ORDER BY ua.id DESC"
)->fetchAll();

$clients = [];
foreach ($clientRows as $row) {
    $tierParts = explode('·', (string) $row['tier']);
    $serviceTier = trim($tierParts[0] ?? 'Plan');
    $companyText = trim((string) ($row['company'] ?? ''));
    $companyMeta = $companyText !== '' ? $companyText . ' · ' . $row['email'] : (string) $row['email'];

    $clients[] = [
        'client_name'  => (string) $row['client_name'],
        'company'      => $companyMeta,
        'service_tier' => $serviceTier,
        'product_name' => (string) $row['product_name'],
        'next_billing' => (string) $row['next_billing'],
        'billing_note' => (string) $row['billing_note'],
    ];
}

function ade(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard — reka.ai</title>
  <link rel="icon" href="data:," />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link rel="stylesheet" href="../../src/css/dashboard.css?v=3.0" />
</head>

<body>
  <div class="hero-photo" aria-hidden="true">
    <video autoplay muted loop playsinline preload="auto">
      <source src="../../assets/video/hero-compat.mp4" type="video/mp4" />
    </video>
  </div>

  <div class="dash-shell" id="dash-shell">
    <script>try{if(localStorage.getItem('reka_rail_collapsed')==='1'){document.getElementById('dash-shell').classList.add('is-rail-collapsed');}}catch(e){}</script>
    <!-- Left navigation rail -->
    <aside class="dash-rail" aria-label="Primary navigation">
      <div class="dash-rail-top">
        <div class="dash-brand-row">
          <a href="../../index.php" class="dash-logo" style="text-decoration: none; color: inherit;">reka<span class="dash-logo-suffix">.ai</span></a>
          <button type="button" class="dash-rail-toggle" id="rail-toggle" aria-label="Collapse navigation rail" aria-expanded="true">
            <i class="bi bi-layout-sidebar" aria-hidden="true"></i>
          </button>
        </div>

        <nav class="dash-nav">
          <a href="admindashboard.php" class="dash-nav-item is-active" aria-current="page">
            <i class="bi bi-grid-fill" aria-hidden="true"></i>
            <span class="dash-nav-label">Dashboard</span>
          </a>
          <a href="user.php" class="dash-nav-item">
            <i class="bi bi-people" aria-hidden="true"></i>
            <span class="dash-nav-label">Users</span>
          </a>
          <a href="plan.php" class="dash-nav-item">
            <i class="bi bi-tags" aria-hidden="true"></i>
            <span class="dash-nav-label">Plans</span>
          </a>
          <a href="inquiry.php" class="dash-nav-item">
            <i class="bi bi-inbox" aria-hidden="true"></i>
            <span class="dash-nav-label">Inquiry</span>
          </a>
          <a href="padmin.php" class="dash-nav-item">
            <i class="bi bi-person" aria-hidden="true"></i>
            <span class="dash-nav-label">Profile</span>
          </a>
        </nav>
      </div>

      <div class="dash-rail-footer">
        <div class="dash-user-row">
          <div class="dash-avatar" aria-hidden="true"><?= ade($user['initials']) ?></div>
          <div class="dash-user-info">
            <div class="dash-user-name"><?= ade($user['full_name']) ?></div>
            <div class="dash-user-role"><?= ade($user['role']) ?></div>
          </div>
        </div>
        <a href="../../logout.php" class="dash-logout-btn" aria-label="Log out">
          <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
          <span class="dash-logout-label">Log out</span>
        </a>
      </div>
    </aside>

    <!-- Main area -->
    <main class="dash-main">
      <!-- Greeting -->
      <header class="dash-top">
        <div class="dash-top-text">
          <h1 class="dash-greeting">Welcome back, <em><?= ade($user['first_name']) ?></em></h1>
        </div>
      </header>

      <!-- Key figures strip -->
      <section class="dash-stats" aria-label="Summary">
        <?php foreach ($stats as $stat): ?>
          <div class="dash-stat">
            <p class="dash-stat-label"><?= ade($stat['label']) ?></p>
            <p class="dash-stat-value"><?= ade($stat['value']) ?></p>
            <p class="dash-stat-sub"><?= ade($stat['sub']) ?></p>
          </div>
        <?php endforeach; ?>
      </section>

      <!-- Clients List -->
      <section class="dash-section dash-section-flush" aria-labelledby="heading-clients">
        <div class="dash-section-head">
          <h2 id="heading-clients" class="dash-section-title">Clients</h2>
        </div>

        <div class="active-agents-table-wrap">
          <table class="active-agents-table">
            <thead>
              <tr>
                <th>Client</th>
                <th>Service</th>
                <th>Next Billing</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($clients as $client): ?>
                <tr class="active-agent-row">
                  <td>
                    <h3 class="agent-row-name"><?= ade($client['client_name']) ?></h3>
                    <p class="agent-row-sub"><?= ade($client['company']) ?></p>
                  </td>
                  <td>
                    <div class="agent-cell">
                      <strong class="agent-col-val"><?= ade($client['product_name']) ?></strong>
                      <span class="agent-col-sub"><?= ade($client['service_tier']) ?></span>
                    </div>
                  </td>
                  <td>
                    <div class="agent-cell">
                      <strong class="agent-col-val"><?= ade($client['next_billing']) ?></strong>
                      <span class="agent-col-sub"><?= ade($client['billing_note']) ?></span>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <script src="../../src/js/rail-state.js" defer></script>
</body>

</html>
