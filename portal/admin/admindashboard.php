<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

$authUser = require_role('admin');
$conn = get_db_connection();

$userStats = db_fetch_one(
    $conn,
    "SELECT COUNT(*) AS total_users,
            SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_users
     FROM users WHERE role = 'user'"
) ?: ['total_users' => 0, 'active_users' => 0];

$orderStats = db_fetch_one(
    $conn,
    "SELECT COUNT(*) AS total_orders,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE WHEN status != 'in_progress' THEN 1 ELSE 0 END) AS other_orders
     FROM payments WHERE status != 'cancelled'"
) ?: ['total_orders' => 0, 'in_progress' => 0, 'other_orders' => 0];

$agentStats = db_fetch_one(
    $conn,
    "SELECT COUNT(*) AS total_agents,
            SUM(CASE WHEN status = 'live' THEN 1 ELSE 0 END) AS active_agents
     FROM user_agents WHERE status != 'terminated'"
) ?: ['total_agents' => 0, 'active_agents' => 0];

$totalAgents = (int) $agentStats['total_agents'];
$activeAgents = (int) $agentStats['active_agents'];
$stats = [
    ['Total of users', (int) $userStats['total_users'], (int) $userStats['active_users'] . ' active client workspaces'],
    ['Number of order', (int) $orderStats['total_orders'], (int) $orderStats['in_progress'] . ' in progress · ' . (int) $orderStats['other_orders'] . ' accepted/delivered'],
    ['Number of agents', $totalAgents, $activeAgents . ' live · ' . ($totalAgents - $activeAgents) . ' building'],
];

$clients = db_fetch_all(
    $conn,
    "SELECT u.name AS client_name, u.company, u.email,
            ua.agent_name AS product_name, ua.tier_label AS tier, ua.next_billing, ua.billing_note
     FROM user_agents ua
     INNER JOIN users u ON u.id = ua.user_id
     WHERE u.role = 'user' AND ua.status != 'terminated'
     ORDER BY ua.id DESC"
);

$nav = [['admindashboard.php', 'grid', 'Dashboard'], ['user.php', 'people', 'Users'], ['plan.php', 'tags', 'Plans'], ['inquiry.php', 'inbox', 'Inquiry'], ['padmin.php', 'person', 'Profile']];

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
  <title>Admin Dashboard | reka.ai</title>
  <link rel="icon" href="data:," />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link rel="stylesheet" href="../../assets/css/dashboard.css?v=3.0" />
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
          <?php foreach ($nav as [$href, $icon, $label]): $on = $href === basename(__FILE__); ?>
            <a href="<?= $href ?>" class="dash-nav-item<?= $on ? ' is-active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
              <i class="bi bi-<?= $icon . ($on ? '-fill' : '') ?>" aria-hidden="true"></i>
              <span class="dash-nav-label"><?= $label ?></span>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>

      <div class="dash-rail-footer">
        <div class="dash-user-row">
          <div class="dash-avatar" aria-hidden="true"><?= ade($authUser['initials']) ?></div>
          <div class="dash-user-info">
            <div class="dash-user-name"><?= ade($authUser['name']) ?></div>
            <div class="dash-user-role">Admin Workspace</div>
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
          <h1 class="dash-greeting">Welcome back, <em><?= ade($authUser['first_name']) ?></em></h1>
        </div>
      </header>

      <!-- Key figures strip -->
      <section class="dash-stats" aria-label="Summary">
        <?php foreach ($stats as [$label, $value, $sub]): ?>
          <div class="dash-stat">
            <p class="dash-stat-label"><?= ade($label) ?></p>
            <p class="dash-stat-value"><?= $value ?></p>
            <p class="dash-stat-sub"><?= ade($sub) ?></p>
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
              <?php foreach ($clients as $c):
                  $company = trim((string) $c['company']);
                  $cells = [[$c['product_name'], trim(explode('·', (string) $c['tier'])[0])], [$c['next_billing'], $c['billing_note']]];
                  ?>
                <tr class="active-agent-row">
                  <td>
                    <h3 class="agent-row-name"><?= ade((string) $c['client_name']) ?></h3>
                    <p class="agent-row-sub"><?= ade($company !== '' ? $company . ' · ' . $c['email'] : (string) $c['email']) ?></p>
                  </td>
                  <?php foreach ($cells as [$val, $sub]): ?>
                    <td>
                      <div class="agent-cell">
                        <strong class="agent-col-val"><?= ade((string) $val) ?></strong>
                        <span class="agent-col-sub"><?= ade((string) $sub) ?></span>
                      </div>
                    </td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <script src="../../assets/js/rail-state.js" defer></script>
</body>

</html>
