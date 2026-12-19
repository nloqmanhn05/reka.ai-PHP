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

$rows = $pdo->query(
    "SELECT u.user_code, u.name, u.email, u.company, u.status, u.created_at,
            COALESCE(SUM(ua.api_used), 0) AS token_used,
            COALESCE(SUM(ua.api_limit), 0) AS token_limit
     FROM users u
     LEFT JOIN user_agents ua ON ua.user_id = u.id AND ua.status != 'terminated'
     WHERE u.role = 'user'
     GROUP BY u.id, u.user_code, u.name, u.email, u.company, u.status, u.created_at
     ORDER BY u.id ASC"
)->fetchAll();

$registrations = [];
foreach ($rows as $row) {
    $registrations[] = [
        'id'            => (string) $row['user_code'],
        'name'          => (string) $row['name'],
        'email'         => (string) $row['email'],
        'company'       => (string) ($row['company'] !== '' ? $row['company'] : '—'),
        'token_used'    => (int) $row['token_used'],
        'token_limit'   => (int) $row['token_limit'],
        'registered_at' => date('Y-m-d', strtotime((string) $row['created_at'])),
        'status'        => (string) $row['status'],
    ];
}

$filtered = $registrations;

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="customer-registrations-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($out !== false) {
        fputcsv($out, ['ID', 'Customer Name', 'Email', 'Company', 'Token Usage', 'Registered Date', 'Status']);
        foreach ($filtered as $row) {
            $tokenText = $row['token_limit'] > 0
                ? number_format($row['token_used']) . ' / ' . number_format($row['token_limit'])
                : '—';
            fputcsv($out, [
                $row['id'],
                $row['name'],
                $row['email'],
                $row['company'],
                $tokenText,
                $row['registered_at'],
                $row['status'],
            ]);
        }
        fclose($out);
    }
    exit;
}

$totalCount    = count($filtered);
$activeCount   = count(array_filter($filtered, static fn(array $r): bool => $r['status'] === 'Active'));
$inactiveCount = count(array_filter($filtered, static fn(array $r): bool => $r['status'] === 'Inactive'));

$csvHref = 'user.php?export=csv';

function uae(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Users — Admin — reka.ai</title>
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
    <!-- Admin navigation rail -->
    <aside class="dash-rail" aria-label="Admin navigation">
      <div class="dash-rail-top">
        <div class="dash-brand-row">
          <a href="../../index.php" class="dash-logo" style="text-decoration: none; color: inherit;">reka<span class="dash-logo-suffix">.ai</span></a>
          <button type="button" class="dash-rail-toggle" id="rail-toggle" aria-label="Collapse navigation rail" aria-expanded="true">
            <i class="bi bi-layout-sidebar" aria-hidden="true"></i>
          </button>
        </div>

        <nav class="dash-nav">
          <a href="admindashboard.php" class="dash-nav-item">
            <i class="bi bi-grid" aria-hidden="true"></i>
            <span class="dash-nav-label">Dashboard</span>
          </a>
          <a href="user.php" class="dash-nav-item is-active" aria-current="page">
            <i class="bi bi-people-fill" aria-hidden="true"></i>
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
          <div class="dash-avatar" aria-hidden="true"><?= uae($user['initials']) ?></div>
          <div class="dash-user-info">
            <div class="dash-user-name"><?= uae($user['full_name']) ?></div>
            <div class="dash-user-role"><?= uae($user['role']) ?></div>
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
      <header class="dash-top">
        <div class="dash-top-text">
          <h1 class="dash-greeting">Customer <em>Registrations</em></h1>
        </div>
        <div class="dash-top-actions">
          <button type="button" class="btn btn-solid btn-sm" id="open-report-btn">
            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
            <span>Generate report</span>
          </button>
        </div>
      </header>

      <!-- Registration Records Table -->
      <section class="dash-section dash-section-flush" style="padding-top: 0;" aria-label="Customer registration records">
        <?php if ($totalCount === 0): ?>
          <div class="active-agents-empty">
            <p class="active-agents-empty-text">No customer registration records match your filters.</p>
            <a href="user.php" class="btn btn-ghost btn-sm">Clear filters</a>
          </div>
        <?php else: ?>
          <div class="active-agents-table-wrap" style="margin-top: 0;">
            <table class="active-agents-table admin-clients-table">
              <thead>
                <tr>
                  <th>Customer</th>
                  <th>Company</th>
                  <th>Token Usage</th>
                  <th>Registered Date</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($filtered as $row):
                    $hasTokens = $row['token_limit'] > 0;
                    $pct = $hasTokens ? min(100, (int) round(($row['token_used'] / $row['token_limit']) * 100)) : 0;
                    $circumference = 100.53;
                    $dashOffset = round($circumference * (1 - ($pct / 100)), 2);
                    ?>
                  <tr class="active-agent-row">
                    <td>
                      <h3 class="agent-row-name"><?= uae($row['name']) ?></h3>
                      <p class="agent-row-sub"><?= uae($row['email']) ?></p>
                    </td>
                    <td>
                      <span class="agent-col-val"><?= uae($row['company']) ?></span>
                    </td>
                    <td>
                      <?php if ($hasTokens): ?>
                        <div class="agent-donut-wrap">
                          <div class="agent-donut" aria-hidden="true">
                            <svg viewBox="0 0 40 40">
                              <circle class="agent-donut-track" cx="20" cy="20" r="16" />
                              <circle class="agent-donut-fill" cx="20" cy="20" r="16"
                                stroke-dasharray="<?= $circumference ?>"
                                stroke-dashoffset="<?= $dashOffset ?>" />
                            </svg>
                            <span class="agent-donut-pct"><?= $pct ?>%</span>
                          </div>
                          <div class="agent-usage-text">
                            <strong class="agent-col-val"><?= number_format($row['token_used']) ?> / <?= number_format($row['token_limit']) ?></strong>
                            <span class="agent-col-sub">tokens used</span>
                          </div>
                        </div>
                      <?php else: ?>
                        <span class="agent-col-sub">—</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="agent-col-sub"><?= uae(date('d M Y', strtotime($row['registered_at']))) ?></span>
                    </td>
                    <td>
                      <span class="admin-status-text <?= $row['status'] === 'Active' ? 'is-active' : 'is-inactive' ?>">
                        <?= uae($row['status']) ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </main>
  </div>

  <!-- Registration Report Modal -->
  <div id="report-dialog" class="alert-dialog-overlay" role="dialog" aria-modal="true"
    aria-labelledby="report-dialog-title" hidden>
    <div class="alert-dialog-content profile-edit-dialog-content">
      <div class="alert-dialog-header">
        <h3 id="report-dialog-title" class="alert-dialog-title">Registration report summary</h3>
        <p class="alert-dialog-description">
          Generated on <?= uae(date('d M Y, g:i A')) ?>.
        </p>
      </div>

      <dl class="payment-summary-meta" style="margin-top: 18px;">
        <div>
          <dt>Total Registrations</dt>
          <dd><?= $totalCount ?></dd>
        </div>
        <div>
          <dt>Active Accounts</dt>
          <dd><?= $activeCount ?></dd>
        </div>
        <div>
          <dt>Inactive Accounts</dt>
          <dd><?= $inactiveCount ?></dd>
        </div>
      </dl>

      <div class="alert-dialog-footer">
        <button type="button" class="alert-dialog-cancel" id="report-close">Close</button>
        <button type="button" class="alert-dialog-cancel" id="report-print">Print / PDF</button>
        <a href="<?= uae($csvHref) ?>" class="alert-dialog-action profile-dialog-save" style="display:inline-flex;align-items:center;">Download CSV</a>
      </div>
    </div>
  </div>

  <script src="../../src/js/rail-state.js" defer></script>
  <script>
    (function () {
      var reportDialog = document.getElementById('report-dialog');
      var openBtn = document.getElementById('open-report-btn');
      var closeBtn = document.getElementById('report-close');
      var printBtn = document.getElementById('report-print');

      if (openBtn && reportDialog) {
        openBtn.addEventListener('click', function () {
          reportDialog.hidden = false;
          if (closeBtn) closeBtn.focus();
        });
      }
      if (closeBtn && reportDialog) {
        closeBtn.addEventListener('click', function () { reportDialog.hidden = true; });
      }
      if (printBtn && reportDialog) {
        printBtn.addEventListener('click', function () {
          reportDialog.hidden = true;
          window.print();
        });
      }
      if (reportDialog) {
        reportDialog.addEventListener('click', function (e) {
          if (e.target === reportDialog) reportDialog.hidden = true;
        });
      }
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && reportDialog && !reportDialog.hidden) {
          reportDialog.hidden = true;
        }
      });
    })();
  </script>
</body>

</html>
