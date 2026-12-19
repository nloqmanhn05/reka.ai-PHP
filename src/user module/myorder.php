<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

$authUser = require_role('user');
$pdo = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    if ($orderId > 0) {
        $stmt = $pdo->prepare("UPDATE payments SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        $stmt->execute([$orderId, (int) $authUser['id']]);
    }
    header('Location: myorder.php');
    exit;
}

$user = [
    'first_name' => $authUser['first_name'],
    'full_name'  => $authUser['name'],
    'initials'   => $authUser['initials'],
    'role'       => 'Client Workspace',
];

$stmt = $pdo->prepare(
    "SELECT id, reference, order_no, agent_name, package_name, price_label, payment_method, status, eta, created_at
     FROM payments
     WHERE user_id = ? AND status NOT IN ('cancelled', 'delivered')
     ORDER BY created_at DESC, id DESC"
);
$stmt->execute([(int) $authUser['id']]);
$paymentRows = $stmt->fetchAll();

$statusLabels = [
    'pending'     => 'Pending',
    'accepted'    => 'Order accepted',
    'in_progress' => 'In progress',
    'delivered'   => 'Delivered',
];

$activeOrders = [];
$recentActivity = [];

foreach ($paymentRows as $row) {
    $orderNo = (string) ($row['order_no'] ?? '') !== ''
        ? (string) $row['order_no']
        : '#REKA-' . date('Y', strtotime((string) $row['created_at'])) . '-' . (1000 + (int) $row['id']);
    $statusKey = strtolower((string) ($row['status'] ?? 'pending'));
    $statusLabel = $statusLabels[$statusKey] ?? ucfirst(str_replace('_', ' ', $statusKey));
    $eta = (string) ($row['eta'] ?: 'TBD');
    $agentName = (string) ($row['agent_name'] ?: ($row['package_name'] . ' Agent'));

    $activeOrders[] = [
        'id'             => (int) $row['id'],
        'agent_name'     => $agentName,
        'order_no'       => $orderNo,
        'ref'            => (string) $row['reference'],
        'package'        => (string) $row['package_name'],
        'price'          => (string) $row['price_label'],
        'delivery'       => $eta,
        'payment_method' => (string) $row['payment_method'],
        'status'         => $statusLabel,
        'eta'            => $eta,
    ];
}

$activityStmt = $pdo->prepare(
    'SELECT message, created_at FROM order_activity WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 10'
);
$activityStmt->execute([(int) $authUser['id']]);
foreach ($activityStmt->fetchAll() as $act) {
    $recentActivity[] = [
        'text' => (string) $act['message'],
        'time' => date('d M Y, g:i A', strtotime((string) $act['created_at'])),
    ];
}

if (!$recentActivity) {
    $recentActivity[] = [
        'text' => 'Workspace ready. Request your first AI agent anytime.',
        'time' => $authUser['member_since'] ?: 'Today',
    ];
}

function me(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Orders — reka.ai</title>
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
          <a href="dashboard.php" class="dash-nav-item">
            <i class="bi bi-grid" aria-hidden="true"></i>
            <span class="dash-nav-label">Dashboard</span>
          </a>
          <a href="myorder.php" class="dash-nav-item is-active" aria-current="page">
            <i class="bi bi-box-seam-fill" aria-hidden="true"></i>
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
          <div class="dash-avatar" aria-hidden="true"><?= me($user['initials']) ?></div>
          <div class="dash-user-info">
            <div class="dash-user-name"><?= me($user['full_name']) ?></div>
            <div class="dash-user-role"><?= me($user['role']) ?></div>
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
      <div class="dash-section-head orders-top-head">
        <h2 id="heading-active-orders" class="dash-section-title">Active orders</h2>
        <span class="dash-total-agents">Total agents: <?= count($activeOrders) ?></span>
      </div>

      <div class="dash-body">
        <!-- Primary column -->
        <div class="dash-primary">
          <section class="dash-section" id="my-orders" aria-labelledby="heading-active-orders">
            <div class="order-list">
              <?php foreach ($activeOrders as $order): ?>
                <article class="order-row">
                  <div class="order-row-top">
                    <div class="order-ident">
                      <h3 class="order-agent-name"><?= me($order['agent_name']) ?></h3>
                      <p class="order-number"><?= me($order['order_no']) ?></p>
                      <p class="order-eta-inline">Estimated delivery: <strong><?= me($order['eta']) ?></strong></p>
                    </div>
                    <div class="order-actions">
                      <button type="button" class="btn btn-ghost btn-sm btn-danger-ghost js-terminate-btn"
                        data-order-id="<?= (int) $order['id'] ?>"
                        data-agent-name="<?= me($order['agent_name']) ?>"
                        data-order-no="<?= me($order['order_no']) ?>">Cancel order</button>
                      <button type="button" class="btn btn-ghost btn-sm js-view-details-btn"
                        data-ref="<?= me($order['ref']) ?>"
                        data-package="<?= me($order['package']) ?>"
                        data-price="<?= me($order['price']) ?>"
                        data-delivery="<?= me($order['delivery']) ?>"
                        data-method="<?= me($order['payment_method']) ?>"
                        data-status="<?= me($order['status']) ?>">View details</button>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        </div>

        <!-- Secondary column -->
        <aside class="dash-secondary" aria-label="Activity">
          <section class="dash-section" aria-labelledby="heading-activity">
            <div class="dash-section-head">
              <h2 id="heading-activity" class="dash-section-title dash-section-title-quiet">Recent activity</h2>
            </div>

            <ol class="activity-list">
              <?php foreach ($recentActivity as $act): ?>
                <li class="activity-item">
                  <p class="activity-text"><?= me($act['text']) ?></p>
                  <p class="activity-time"><?= me($act['time']) ?></p>
                </li>
              <?php endforeach; ?>
            </ol>
          </section>
        </aside>
      </div>
    </main>
  </div>

  <!-- Invoice Details Modal -->
  <div id="invoice-dialog" class="alert-dialog-overlay" role="dialog" aria-modal="true"
    aria-labelledby="invoice-dialog-title" hidden>
    <div class="alert-dialog-content invoice-dialog-content">
      <div class="card confirm-card">
        <div class="invoice-dialog-head">
          <div id="invoice-dialog-title" class="payment-summary-eyebrow">Invoice details</div>
          <button type="button" class="invoice-close-btn" id="invoice-close" aria-label="Close invoice">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>
        <dl class="payment-summary-meta confirm-meta">
          <div>
            <dt>Reference number</dt>
            <dd class="confirm-ref-inline">
              <code id="order-ref">REKA-20261219-72160F</code>
              <button type="button" class="confirm-copy-plain" data-copy-target="order-ref">
                <i class="bi bi-copy" aria-hidden="true"></i>
                <span>Copy</span>
              </button>
            </dd>
          </div>
          <div>
            <dt>Package</dt>
            <dd id="inv-package">Starter</dd>
          </div>
          <div>
            <dt>Price</dt>
            <dd id="inv-price">RM 800 per project</dd>
          </div>
          <div>
            <dt>Delivery</dt>
            <dd id="inv-delivery">Scoped on a call</dd>
          </div>
          <div>
            <dt>Payment method</dt>
            <dd id="inv-method">FPX Online Banking</dd>
          </div>
          <div>
            <dt>Status</dt>
            <dd id="inv-status">Order request received</dd>
          </div>
        </dl>
      </div>
    </div>
  </div>

  <!-- Terminate Agent Alert Dialog -->
  <div id="terminate-dialog" class="alert-dialog-overlay" role="alertdialog" aria-modal="true"
    aria-labelledby="alert-dialog-title" aria-describedby="alert-dialog-description" hidden>
    <div class="alert-dialog-content">
      <div class="alert-dialog-header">
        <h3 id="alert-dialog-title" class="alert-dialog-title">Cancel this order?</h3>
        <p id="alert-dialog-description" class="alert-dialog-description" data-dialog-desc="">
          You are about to cancel <strong id="terminate-agent-name"></strong> (<span id="terminate-order-no"></span>). Our team will stop active work and cancel this order.
        </p>
      </div>
      <form method="POST" action="myorder.php" id="cancel-order-form" class="alert-dialog-footer">
        <input type="hidden" name="action" value="cancel_order" />
        <input type="hidden" name="order_id" id="cancel-order-id" value="" />
        <button type="button" class="alert-dialog-cancel" id="terminate-cancel" data-dialog-cancel="">Keep order</button>
        <button type="submit" class="alert-dialog-action" id="terminate-confirm" data-dialog-confirm="">Cancel order</button>
      </form>
    </div>
  </div>

  <script src="../../src/js/rail-state.js" defer></script>
  <script>
    (function () {
      var dialog = document.getElementById('terminate-dialog');
      var nameEl = document.getElementById('terminate-agent-name');
      var orderEl = document.getElementById('terminate-order-no');
      var idInput = document.getElementById('cancel-order-id');
      var cancelBtn = document.getElementById('terminate-cancel');

      function closeDialog() {
        if (!dialog) return;
        dialog.hidden = true;
      }

      document.querySelectorAll('.js-terminate-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (idInput) idInput.value = btn.getAttribute('data-order-id') || '';
          if (nameEl) nameEl.textContent = btn.getAttribute('data-agent-name') || 'this agent';
          if (orderEl) orderEl.textContent = btn.getAttribute('data-order-no') || '';
          if (dialog) {
            dialog.hidden = false;
            if (cancelBtn) cancelBtn.focus();
          }
        });
      });

      if (cancelBtn) cancelBtn.addEventListener('click', closeDialog);
      if (dialog) {
        dialog.addEventListener('click', function (e) {
          if (e.target === dialog) closeDialog();
        });
      }
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          if (dialog && !dialog.hidden) closeDialog();
          if (invDialog && !invDialog.hidden) closeInvoice();
        }
      });

      var invDialog = document.getElementById('invoice-dialog');
      var invClose = document.getElementById('invoice-close');
      var invRef = document.getElementById('order-ref');
      var invPkg = document.getElementById('inv-package');
      var invPrice = document.getElementById('inv-price');
      var invDelivery = document.getElementById('inv-delivery');
      var invMethod = document.getElementById('inv-method');
      var invStatus = document.getElementById('inv-status');

      function closeInvoice() {
        if (invDialog) invDialog.hidden = true;
      }

      document.querySelectorAll('.js-view-details-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (invRef) invRef.textContent = btn.getAttribute('data-ref') || '';
          if (invPkg) invPkg.textContent = btn.getAttribute('data-package') || '';
          if (invPrice) invPrice.textContent = btn.getAttribute('data-price') || '';
          if (invDelivery) invDelivery.textContent = btn.getAttribute('data-delivery') || '';
          if (invMethod) invMethod.textContent = btn.getAttribute('data-method') || '';
          if (invStatus) invStatus.textContent = btn.getAttribute('data-status') || '';
          if (invDialog) {
            invDialog.hidden = false;
            if (invClose) invClose.focus();
          }
        });
      });

      if (invClose) invClose.addEventListener('click', closeInvoice);
      if (invDialog) {
        invDialog.addEventListener('click', function (e) {
          if (e.target === invDialog) closeInvoice();
        });
      }

      document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var target = document.getElementById(btn.getAttribute('data-copy-target'));
          if (!target) return;
          var text = target.textContent.trim();
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text);
          }
          var label = btn.querySelector('span');
          if (label) {
            label.textContent = 'Copied';
            setTimeout(function () { label.textContent = 'Copy'; }, 1800);
          }
        });
      });
    })();
  </script>
</body>

</html>
