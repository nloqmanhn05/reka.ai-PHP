<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

$authUser = require_role('user');
$conn = get_db_connection();
$profileError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'complete_profile') {
    $newName = trim((string) ($_POST['full_name'] ?? ''));
    $newEmail = trim((string) ($_POST['email'] ?? ''));
    $newPhone = trim((string) ($_POST['phone'] ?? ''));
    $newCompany = trim((string) ($_POST['company'] ?? ''));

    if ($newName === '' || $newEmail === '' || $newPhone === '' || $newCompany === '') {
        $profileError = 'Please complete all fields to finish setting up your profile.';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $profileError = 'Please enter a valid email address.';
    } elseif (strtolower($newEmail) === ADMIN_ALLOWED_EMAIL) {
        $profileError = 'This email address is reserved.';
    } else {
        $dup = db_fetch_one($conn, 'SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id != ? LIMIT 1', [$newEmail, (int) $authUser['id']], 'si');
        if ($dup !== null) {
            $profileError = 'That email address is already registered to another account.';
        } else {
            db_exec($conn, 'UPDATE users SET name = ?, email = ?, phone = ?, company = ? WHERE id = ?', [$newName, strtolower($newEmail), $newPhone, $newCompany, (int) $authUser['id']], 'ssssi');

            $fresh = db_fetch_one($conn, 'SELECT * FROM users WHERE id = ? LIMIT 1', [(int) $authUser['id']], 'i');
            if ($fresh !== null) {
                login_user($fresh);
            }
            header('Location: dashboard.php');
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'terminate_agent') {
    $agentId = (int) ($_POST['agent_id'] ?? 0);
    if ($agentId > 0) {
        db_exec($conn, "UPDATE user_agents SET status = 'terminated' WHERE id = ? AND user_id = ?", [$agentId, (int) $authUser['id']], 'ii');
    }
    header('Location: dashboard.php');
    exit;
}

$needsOnboarding = trim((string) $authUser['phone']) === '' || trim((string) $authUser['company']) === '' || $profileError !== '';

$state = strtolower(trim((string) ($_GET['state'] ?? 'default')));
if (!in_array($state, ['default', 'empty', 'loading', 'caught-up'], true)) {
    $state = 'default';
}

$agentRows = db_fetch_all(
    $conn,
    "SELECT id, agent_name, tier_label AS tier, next_billing, billing_note, api_used, api_limit
     FROM user_agents
     WHERE user_id = ? AND status != 'terminated'
     ORDER BY id DESC",
    [(int) $authUser['id']],
    'i'
);

$activeAgents = [];
foreach ($agentRows as $row) {
    $activeAgents[] = [
        'id'           => (int) $row['id'],
        'name'         => (string) $row['agent_name'],
        'tier'         => (string) $row['tier'],
        'next_billing' => (string) $row['next_billing'],
        'billing_note' => (string) $row['billing_note'],
        'api_used'     => (int) $row['api_used'],
        'api_limit'    => (int) $row['api_limit'],
    ];
}

$orderRows = db_fetch_all(
    $conn,
    "SELECT id, reference, agent_name, package_name, eta, status
     FROM payments
     WHERE user_id = ? AND status != 'cancelled'
     ORDER BY id DESC",
    [(int) $authUser['id']],
    'i'
);

$activeOrdersCount = 0;
$inProgressCount = 0;
$acceptedCount = 0;
$deliveredOrdersCount = 0;
$nextDeliveryEta = 'N/A';
$nextDeliveryName = 'No date scheduled';

foreach ($orderRows as $ord) {
    $st = str_replace('_', ' ', strtolower((string) $ord['status']));
    if ($st === 'delivered') {
        $deliveredOrdersCount++;
    } else {
        $activeOrdersCount++;
        if ($st === 'in progress') {
            $inProgressCount++;
        } else {
            $acceptedCount++;
        }
        if ($nextDeliveryEta === 'N/A' && !empty($ord['eta'])) {
            $nextDeliveryEta = (string) $ord['eta'];
            $nextDeliveryName = (string) $ord['agent_name'];
        }
    }
}

$deliveredTotal = max(count($activeAgents), $deliveredOrdersCount);
$isEmpty = $state === 'empty' || ($activeOrdersCount === 0 && count($activeAgents) === 0);

$summaryLine = $isEmpty
    ? 'You have no orders yet. Tell us what you need and we will scope it with you.'
    : ($activeOrdersCount . ' active ' . ($activeOrdersCount === 1 ? 'order' : 'orders') . ', ' . $deliveredTotal . ' delivered.' . ($nextDeliveryEta !== 'N/A' ? ' Next delivery on ' . $nextDeliveryEta . '.' : ''));

$activeSubParts = [];
if ($inProgressCount > 0) {
    $activeSubParts[] = $inProgressCount . ' in progress';
}
if ($acceptedCount > 0) {
    $activeSubParts[] = $acceptedCount . ' accepted';
}
$activeOrderSub = $activeSubParts ? implode(' · ', $activeSubParts) : 'Nothing in progress';

$stats = $isEmpty ? [
    ['label' => 'Active orders',    'value' => '0', 'sub' => 'Nothing in progress'],
    ['label' => 'Delivered agents', 'value' => '0', 'sub' => 'No agents yet'],
    ['label' => 'Next delivery',    'value' => 'N/A', 'sub' => 'No date scheduled'],
] : [
    ['label' => 'Active orders',    'value' => (string) $activeOrdersCount, 'sub' => $activeOrderSub],
    ['label' => 'Delivered agents', 'value' => (string) $deliveredTotal,    'sub' => $deliveredTotal > 0 ? 'Active in workspace' : 'No agents yet'],
    ['label' => 'Next delivery',    'value' => $nextDeliveryEta,            'sub' => $nextDeliveryName],
];

function de(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard | reka.ai</title>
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
    <!-- Left navigation rail (240px expanded / 88px collapsed, top bar on mobile) -->
    <aside class="dash-rail" aria-label="Primary navigation">
      <div class="dash-rail-top">
        <div class="dash-brand-row">
          <a href="../../index.php" class="dash-logo" style="text-decoration: none; color: inherit;">reka<span class="dash-logo-suffix">.ai</span></a>
          <button type="button" class="dash-rail-toggle" id="rail-toggle" aria-label="Collapse navigation rail" aria-expanded="true">
            <i class="bi bi-layout-sidebar" aria-hidden="true"></i>
          </button>
        </div>

        <nav class="dash-nav">
          <a href="?state=<?= de($state) ?>" class="dash-nav-item is-active" aria-current="page">
            <i class="bi bi-grid-fill" aria-hidden="true"></i>
            <span class="dash-nav-label">Dashboard</span>
          </a>
          <a href="myorder.php" class="dash-nav-item">
            <i class="bi bi-box-seam" aria-hidden="true"></i>
            <span class="dash-nav-label">Orders</span>
          </a>
          <a href="billing.php" class="dash-nav-item">
            <span class="nav-icon-wrap" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
                <path d="M12 2C12 7.5 16.5 12 22 12C16.5 12 12 16.5 12 22C12 16.5 7.5 12 2 12C7.5 12 12 7.5 12 2Z" />
              </svg>
            </span>
            <span class="dash-nav-label">Usage</span>
          </a>
          <a href="userprofile.php" class="dash-nav-item">
            <i class="bi bi-person" aria-hidden="true"></i>
            <span class="dash-nav-label">Profile</span>
          </a>
        </nav>
      </div>

      <div class="dash-rail-footer">
        <div class="dash-user-row">
          <div class="dash-avatar" aria-hidden="true"><?= de($authUser['initials']) ?></div>
          <div class="dash-user-info">
            <div class="dash-user-name"><?= de($authUser['name']) ?></div>
            <div class="dash-user-role">Client Workspace</div>
          </div>
        </div>
        <a href="../../logout.php" class="dash-logout-btn" aria-label="Log out">
          <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
          <span class="dash-logout-label">Log out</span>
        </a>
      </div>
    </aside>

    <!-- Main area: full width, sections divided by lines (no boxed cards) -->
    <main class="dash-main">
      <?php if ($state === 'loading'): ?>
        <!-- Loading state -->
        <header class="dash-top" aria-busy="true">
          <div class="dash-top-text">
            <div class="skel skel-greeting"></div>
            <div class="skel skel-line skel-w-50"></div>
          </div>
        </header>

        <div class="dash-stats">
          <?php for ($i = 0; $i < 3; $i++): ?>
            <div class="dash-stat">
              <div class="skel skel-line skel-w-40"></div>
              <div class="skel skel-stat"></div>
              <div class="skel skel-line skel-w-60"></div>
            </div>
          <?php endfor; ?>
        </div>

        <div class="dash-body">
          <div class="dash-primary">
            <section class="dash-section">
              <div class="skel skel-line skel-w-20 skel-gap"></div>
              <?php for ($i = 0; $i < 2; $i++): ?>
                <div class="order-row">
                  <div class="skel skel-title"></div>
                  <div class="skel skel-line skel-w-30"></div>
                  <div class="skel skel-bar"></div>
                </div>
              <?php endfor; ?>
            </section>
          </div>
          <div class="dash-secondary">
            <section class="dash-section">
              <div class="skel skel-line skel-w-40 skel-gap"></div>
              <div class="skel skel-block"></div>
              <div class="skel skel-block"></div>
            </section>
          </div>
        </div>

      <?php else: ?>
        <!-- Greeting -->
        <header class="dash-top">
          <div class="dash-top-text">
            <h1 class="dash-greeting">Welcome back, <em><?= de($authUser['first_name']) ?></em></h1>
            <p class="dash-summary-line"><?= de($summaryLine) ?></p>
          </div>
        </header>

        <!-- Key figures strip -->
        <section class="dash-stats" aria-label="Summary">
          <?php foreach ($stats as $stat): ?>
            <div class="dash-stat">
              <p class="dash-stat-label"><?= de($stat['label']) ?></p>
              <p class="dash-stat-value"><?= de($stat['value']) ?></p>
              <p class="dash-stat-sub"><?= de($stat['sub']) ?></p>
            </div>
          <?php endforeach; ?>
        </section>

        <?php if ($isEmpty): ?>
          <!-- First-time user -->
          <section class="dash-empty" aria-label="Get started">
            <div class="dash-empty-icon" aria-hidden="true"><i class="bi bi-stars"></i></div>
            <h2 class="dash-empty-title">Describe the agent you need</h2>
            <p class="dash-empty-sub">Tell us which task slows your team down. Our engineers will scope it, build the agent, and keep it running for you.</p>
            <ol class="dash-empty-steps">
              <li><span>1</span>Send your request</li>
              <li><span>2</span>We scope and quote</li>
              <li><span>3</span>We build and deliver</li>
            </ol>
            <a href="billing.php" class="btn btn-solid">
              <i class="bi bi-plus-lg" aria-hidden="true"></i>
              <span>Request a new agent</span>
            </a>
          </section>

        <?php else: ?>
          <!-- Active Agents List -->
          <section class="dash-section dash-section-flush" aria-labelledby="heading-active-agents">
            <div class="dash-section-head">
              <h2 id="heading-active-agents" class="dash-section-title">Active agents</h2>
            </div>

            <div class="active-agents-table-wrap" id="active-agents-table-wrap"<?= count($activeAgents) === 0 ? ' hidden' : '' ?>>
              <table class="active-agents-table">
                <thead>
                  <tr>
                    <th>Name Agents</th>
                    <th>Next Billing</th>
                    <th>Token</th>
                    <th aria-label="Actions"></th>
                  </tr>
                </thead>
                <tbody id="active-agents-list">
                  <?php foreach ($activeAgents as $agent):
                      $pct = $agent['api_limit'] > 0 ? min(100, (int) round(($agent['api_used'] / $agent['api_limit']) * 100)) : 0;
                      ?>
                    <tr class="active-agent-row">
                      <td>
                        <h3 class="agent-row-name"><?= de($agent['name']) ?></h3>
                        <p class="agent-row-sub"><?= de($agent['tier']) ?></p>
                      </td>
                      <td>
                        <div class="agent-cell">
                          <strong class="agent-col-val"><?= de($agent['next_billing']) ?></strong>
                          <span class="agent-col-sub"><?= de($agent['billing_note']) ?></span>
                        </div>
                      </td>
                      <td>
                        <div class="agent-donut-wrap">
                          <div class="agent-donut" aria-hidden="true">
                            <svg viewBox="0 0 40 40">
                              <circle class="agent-donut-track" cx="20" cy="20" r="16" />
                              <circle class="agent-donut-fill" cx="20" cy="20" r="16"
                                stroke-dasharray="100.53"
                                stroke-dashoffset="<?= round(100.53 * (1 - ($pct / 100)), 2) ?>" />
                            </svg>
                            <span class="agent-donut-pct"><?= $pct ?>%</span>
                          </div>
                          <div class="agent-usage-text">
                            <strong class="agent-col-val"><?= number_format($agent['api_used']) ?> / <?= number_format($agent['api_limit']) ?></strong>
                            <span class="agent-col-sub">tokens this month</span>
                          </div>
                        </div>
                      </td>
                      <td>
                        <button type="button" class="btn btn-ghost btn-sm btn-danger-ghost js-terminate-agent-btn"
                          data-agent-id="<?= (int) $agent['id'] ?>"
                          data-agent-name="<?= de($agent['name']) ?>">Terminate agent</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div class="active-agents-empty" id="active-agents-empty"<?= count($activeAgents) > 0 ? ' hidden' : '' ?>>
              <p class="active-agents-empty-text">No active agents</p>
              <a href="billing.php" class="btn btn-solid btn-sm">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Request a new agent</span>
              </a>
            </div>
          </section>
        <?php endif; ?>
      <?php endif; ?>
    </main>
  </div>

  <!-- First-Time User Profile Setup Dialog -->
  <?php if ($needsOnboarding): ?>
  <div id="onboarding-profile-dialog" class="alert-dialog-overlay" role="dialog" aria-modal="true"
    aria-labelledby="onboarding-title" aria-describedby="onboarding-desc">
    <div class="alert-dialog-content profile-edit-dialog-content">
      <div class="alert-dialog-header">
        <h3 id="onboarding-title" class="alert-dialog-title">Complete your profile</h3>
        <p id="onboarding-desc" class="alert-dialog-description">
          Welcome to reka.ai! Please confirm your account details to continue.
        </p>
      </div>

      <form method="POST" action="dashboard.php" class="profile-edit-form">
        <input type="hidden" name="action" value="complete_profile" />
        <?php if ($profileError !== ''): ?>
          <p class="alert-dialog-description" style="color: #ffb4ab; margin-bottom: 4px;"><?= de($profileError) ?></p>
        <?php endif; ?>
        <div class="profile-form-group">
          <label for="onboard-full-name" class="profile-form-label">Full Name *</label>
          <input type="text" id="onboard-full-name" name="full_name" class="profile-form-input" value="<?= de($authUser['name']) ?>" required />
        </div>
        <div class="profile-form-group">
          <label for="onboard-email" class="profile-form-label">Email Address *</label>
          <input type="email" id="onboard-email" name="email" class="profile-form-input" value="<?= de($authUser['email']) ?>" required />
        </div>
        <div class="profile-form-group">
          <label for="onboard-phone" class="profile-form-label">Phone / WhatsApp *</label>
          <input type="tel" id="onboard-phone" name="phone" class="profile-form-input" placeholder="e.g. +60 12-345 6789" value="<?= de($authUser['phone']) ?>" required />
        </div>
        <div class="profile-form-group">
          <label for="onboard-company" class="profile-form-label">Company *</label>
          <input type="text" id="onboard-company" name="company" class="profile-form-input" placeholder="e.g. Kopi &amp; Co Sdn Bhd" value="<?= de($authUser['company']) ?>" required />
        </div>
        <div class="profile-form-group">
          <label for="onboard-member-since" class="profile-form-label">Member Since</label>
          <input type="text" id="onboard-member-since" class="profile-form-input" value="<?= de($authUser['member_since']) ?>" readonly />
        </div>
        <div class="alert-dialog-footer">
          <button type="submit" class="alert-dialog-action profile-dialog-save">Save &amp; continue</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- Terminate Agent Alert Dialog -->
  <div id="terminate-agent-dialog" class="alert-dialog-overlay" role="alertdialog" aria-modal="true"
    aria-labelledby="alert-dialog-title" aria-describedby="alert-dialog-description" hidden>
    <div class="alert-dialog-content">
      <div class="alert-dialog-header">
        <h3 id="alert-dialog-title" class="alert-dialog-title">Terminate this agent?</h3>
        <p id="alert-dialog-description" class="alert-dialog-description">
          You are about to terminate <strong id="terminate-agent-name"></strong>. Its API key will be revoked and active workflows will stop.
        </p>
      </div>
      <form method="POST" action="dashboard.php" id="terminate-agent-form" class="alert-dialog-footer">
        <input type="hidden" name="action" value="terminate_agent" />
        <input type="hidden" name="agent_id" id="terminate-agent-id" value="" />
        <button type="button" class="alert-dialog-cancel" id="terminate-cancel">Cancel</button>
        <button type="submit" class="alert-dialog-action" id="terminate-confirm">Terminate agent</button>
      </form>
    </div>
  </div>

  <script src="../../assets/js/rail-state.js" defer></script>
  <script>
    (function () {
      var dialog = document.getElementById('terminate-agent-dialog');
      var cancelBtn = document.getElementById('terminate-cancel');

      function closeDialog() {
        dialog.hidden = true;
      }

      document.querySelectorAll('.js-terminate-agent-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          document.getElementById('terminate-agent-id').value = btn.getAttribute('data-agent-id') || '';
          document.getElementById('terminate-agent-name').textContent = btn.getAttribute('data-agent-name') || 'this agent';
          dialog.hidden = false;
          cancelBtn.focus();
        });
      });

      cancelBtn.addEventListener('click', closeDialog);
      dialog.addEventListener('click', function (e) {
        if (e.target === dialog) closeDialog();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDialog();
      });
    })();
  </script>
</body>

</html>
