<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

$authUser = require_role('user');
$pdo = get_db_connection();

$catalog = require dirname(__DIR__, 2) . '/includes/packages.php';
$dbPackages = get_db_plans($pdo);
$packages = $dbPackages !== [] ? $dbPackages : $catalog['packages'];
$paymentMethods = $catalog['payment_methods'];
$paymentMethodIcons = $catalog['payment_method_icons'] ?? [];
$timeline = $catalog['timeline'];
$bank = $catalog['bank_details'];
$terms = $catalog['terms'];
$monthlyFeeNote = $catalog['monthly_fee_note'];

$user = [
    'first_name' => $authUser['first_name'],
    'full_name'  => $authUser['name'],
    'initials'   => $authUser['initials'],
    'role'       => 'Client Workspace',
    'email'      => $authUser['email'],
    'phone'      => $authUser['phone'],
];

function pe(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$ref = strtoupper(trim((string) ($_GET['ref'] ?? '')));
$hasPackage = isset($_GET['package']) && trim((string) $_GET['package']) !== '';

$view = 'plans';
if ($ref !== '') {
    $view = 'invoice';
} elseif ($hasPackage) {
    $view = 'checkout';
}

// Checkout state
$requestedPackage = strtolower(trim((string) ($_GET['package'] ?? 'starter')));
$firstPkgKey = (string) array_key_first($packages);
$selectedKey = array_key_exists($requestedPackage, $packages) ? $requestedPackage : $firstPkgKey;
$selectedPackage = $packages[$selectedKey];
$isSelectedBuyable = !empty($selectedPackage['buyable']);

// Invoice state
$order = null;
$lookupError = false;
if ($view === 'invoice' && preg_match('/^REKA-\d{8}-[A-F0-9]{6}$/', $ref) === 1) {
    try {
        $stmt = $pdo->prepare(
            'SELECT reference, package_key, package_name, price_label, payment_method, created_at
             FROM payments WHERE reference = :reference AND user_id = :uid LIMIT 1'
        );
        $stmt->execute([
            ':reference' => $ref,
            ':uid'       => (int) $authUser['id'],
        ]);
        $row = $stmt->fetch();
        $order = $row === false ? null : $row;
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $lookupError = true;
    }
}
$pkg = $order !== null ? ($packages[$order['package_key']] ?? null) : null;
$isTransfer = $order !== null && $order['payment_method'] === 'Bank Transfer';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Request Agent — reka.ai</title>
  <link rel="icon" href="data:," />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <script>document.documentElement.classList.add('js');</script>
  <link rel="stylesheet" href="../../src/css/style.css?v=2.4" />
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
          <a href="myorder.php" class="dash-nav-item">
            <i class="bi bi-box-seam" aria-hidden="true"></i>
            <span class="dash-nav-label">Orders</span>
          </a>
          <a href="billing.php" class="dash-nav-item is-active" aria-current="page">
            <span class="nav-icon-wrap" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="currentColor">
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
          <div class="dash-avatar" aria-hidden="true"><?= pe($user['initials']) ?></div>
          <div class="dash-user-info">
            <div class="dash-user-name"><?= pe($user['full_name']) ?></div>
            <div class="dash-user-role"><?= pe($user['role']) ?></div>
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
      <?php if ($view === 'plans'): ?>
        <section class="dash-section" id="services">
          <div class="section-header" style="margin-bottom: 36px;">
            <h3 class="section-title">AI agents that handle the repetitive work,<br /><em>so your team doesn't</em></h3>
            <p class="section-lede">Pick a plan, or tell us what you need. Prices are in RM and built for Malaysian SMEs.</p>
          </div>

          <div class="services-table-wrap card">
            <table class="services-table">
              <thead>
                <tr>
                  <?php foreach ($packages as $pkgItem): ?>
                    <th<?= $pkgItem['popular'] ? ' class="is-popular"' : '' ?>>
                      <div class="plan-title-row">
                        <h4><?= pe($pkgItem['name']) ?></h4>
                        <?php if ($pkgItem['popular']): ?>
                          <span class="plan-badge">Most popular</span>
                        <?php endif; ?>
                      </div>
                      <p class="plan-best"><?= pe($pkgItem['best_for']) ?></p>
                      <div class="plan-price"><?= pe($pkgItem['price']) ?> <span><?= pe($pkgItem['billing']) ?></span></div>
                      <div class="plan-monthly"><?= $pkgItem['monthly'] !== '' ? pe($pkgItem['monthly']) : '' ?></div>
                    </th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <tr class="table-row-desc">
                  <?php foreach ($packages as $pkgItem): ?>
                    <td<?= $pkgItem['popular'] ? ' class="is-popular"' : '' ?>>
                      <p><?= pe($pkgItem['description']) ?></p>
                    </td>
                  <?php endforeach; ?>
                </tr>
                <tr class="table-row-delivery">
                  <?php foreach ($packages as $pkgItem): ?>
                    <td<?= $pkgItem['popular'] ? ' class="is-popular"' : '' ?>>
                      <div class="plan-delivery">
                        <i class="bi bi-cpu" aria-hidden="true"></i>
                        <span><?= pe($pkgItem['tokens']) ?></span>
                      </div>
                    </td>
                  <?php endforeach; ?>
                </tr>
                <tr>
                  <?php foreach ($packages as $pkgItem): ?>
                    <td<?= $pkgItem['popular'] ? ' class="is-popular"' : '' ?>>
                      <ul class="plan-list">
                        <?php foreach ($pkgItem['features'] as $feature): ?>
                          <li><?= pe($feature) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    </td>
                  <?php endforeach; ?>
                </tr>
                <tr class="table-row-action">
                  <?php foreach ($packages as $pkgKey => $pkgItem): ?>
                    <td<?= $pkgItem['popular'] ? ' class="is-popular"' : '' ?>>
                      <a href="billing.php?package=<?= pe($pkgKey) ?>"
                        class="btn <?= $pkgItem['popular'] ? 'btn-solid' : 'btn-ghost' ?>"><span><?= pe($pkgItem['cta_label']) ?></span></a>
                    </td>
                  <?php endforeach; ?>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

      <?php elseif ($view === 'checkout'): ?>
        <!-- Step 2: Checkout (migrated from payment.php) -->
        <section class="dash-section" id="checkout" aria-labelledby="heading-checkout">
          <div class="dash-section-head checkout-section-head">
            <h2 id="heading-checkout" class="dash-section-title">Review your order</h2>
          </div>

          <div class="payment-grid">
            <form id="payment-form" class="contact-form" action="submit-payment.php" method="POST"
              data-packages="<?= pe(json_encode($packages, JSON_UNESCAPED_UNICODE)) ?>"
              novalidate>
              <div class="form-row">
                <div class="form-group">
                  <label for="payment-name">Full Name *</label>
                  <input type="text" id="payment-name" name="name" class="form-input" placeholder="e.g. Ahmad Razak"
                    value="<?= pe($user['full_name']) ?>" required aria-describedby="payment-name-msg" />   <!-- autoinput by user profile -->
                  <span id="payment-name-msg" class="field-msg" data-support="Your full name or person in charge"
                    data-error="Please enter your full name">Your full name or person in charge</span>
                </div>

                <div class="form-group">
                  <label for="payment-email">Email Address *</label>
                  <input type="email" id="payment-email" name="email" class="form-input" placeholder="name@company.my"
                    value="<?= pe($user['email']) ?>" required aria-describedby="payment-email-msg" />
                  <span id="payment-email-msg" class="field-msg" data-support="Where we'll send your invoice"
                    data-error="Enter a valid email address">Where we'll send your invoice</span>
                </div>
              </div>

              <div class="form-group">
                <label for="payment-phone">Phone Number *</label>
                <input type="tel" id="payment-phone" name="phone" class="form-input" placeholder="e.g. +60 12-345 6789"
                  value="<?= pe($user['phone']) ?>" required aria-describedby="payment-phone-msg" />   <!-- autoinput by user profile -->
                <span id="payment-phone-msg" class="field-msg" data-support="For WhatsApp or kickoff coordination"
                  data-error="Enter a valid phone number (e.g. +60 12-345 6789)">For WhatsApp or kickoff coordination</span>
              </div>

              <div class="form-group">
                <div class="label-row">
                  <label for="payment-package-trigger">Package *</label>
                  <a href="billing.php" class="change-plan-link">Compare all plans</a>
                </div>
                <div id="payment-package-picker" class="select-picker" data-select-picker
                  data-default-label="Select a package...">
                  <input type="hidden" id="payment-package" name="package" class="form-input"
                    value="<?= pe($selectedKey) ?>" required
                    aria-describedby="payment-package-msg" />
                  <button type="button" id="payment-package-trigger" class="select-picker-trigger" data-empty="false"
                    aria-haspopup="listbox" aria-expanded="false" aria-controls="payment-package-popover"
                    aria-describedby="payment-package-msg">
                    <span class="select-picker-label"><?= pe($selectedPackage['name'] . ' (' . $selectedPackage['price_label'] . ')') ?></span>
                    <i class="bi bi-chevron-down picker-icon" aria-hidden="true"></i>
                  </button>
                  <div id="payment-package-popover" class="select-popover" role="listbox" aria-label="Package" hidden>
                    <?php foreach ($packages as $key => $pkgItem): ?>
                      <button type="button" class="select-option<?= $key === $selectedKey ? ' is-selected' : '' ?>"
                        role="option" data-value="<?= pe($key) ?>"
                        data-label="<?= pe($pkgItem['name'] . ' (' . $pkgItem['price_label'] . ')') ?>">
                        <span class="select-option-text">
                          <span class="select-option-title"><?= pe($pkgItem['name']) ?></span>
                          <span class="select-option-sub"><?= pe($pkgItem['price_label']) ?></span>
                        </span>
                        <i class="bi bi-check2 select-option-check" aria-hidden="true"></i>
                      </button>
                    <?php endforeach; ?>
                  </div>
                </div>
                <span id="payment-package-msg" class="field-msg" data-support="Need a custom build? Book a call instead"
                  data-error="Please select a package">Need a custom build? Book a call instead</span>
              </div>

              <div class="form-group">
                <label>Payment Method *</label>
                <input type="hidden" id="payment-method" name="payment_method" class="form-input"
                  <?= $isSelectedBuyable ? 'required' : '' ?> />
                <div id="payment-method-grid" class="payment-method-grid" role="radiogroup" aria-label="Payment Method"<?= $isSelectedBuyable ? '' : ' style="opacity:0.45;pointer-events:none;"' ?>>
                  <?php foreach ($paymentMethods as $methodName => $methodDesc): ?>
                    <label class="payment-method-option">
                      <input type="radio" name="payment_method_choice" value="<?= pe($methodName) ?>"
                        <?= $isSelectedBuyable ? '' : 'disabled' ?> />
                      <span class="payment-method-card">
                        <i class="bi <?= pe($paymentMethodIcons[$methodName] ?? 'bi-wallet2') ?> payment-method-icon" aria-hidden="true"></i>
                        <span class="payment-method-name"><?= pe($methodName) ?></span>
                        <span class="payment-method-desc"><?= pe($methodDesc) ?></span>
                      </span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>

            </form>

            <aside class="payment-summary card" id="payment-summary" aria-live="polite">
              <div class="payment-summary-eyebrow">Order summary</div>
              <h3 class="payment-summary-name" data-summary-name><?= pe($selectedPackage['name']) ?></h3>
              <div class="payment-summary-total">
                <span class="payment-summary-total-label">Setup price</span>
                <div class="payment-summary-price">
                  <span data-summary-price><?= pe($selectedPackage['price']) ?></span>
                  <span class="payment-summary-billing" data-summary-billing><?= pe($selectedPackage['billing']) ?></span>
                </div>
                <div class="payment-summary-monthly" data-summary-monthly<?= $selectedPackage['monthly'] === '' ? ' hidden' : '' ?>><?= pe($selectedPackage['monthly']) ?></div>
              </div>
              <dl class="payment-summary-meta">
                <div>
                  <dt>Delivery</dt>
                  <dd data-summary-delivery><?= pe($selectedPackage['delivery']) ?></dd>
                </div>
                <div>
                  <dt>Payment</dt>
                  <dd>50% deposit on invoice, 50% on delivery</dd>
                </div>
              </dl>
              <p class="payment-summary-desc" data-summary-desc><?= pe($selectedPackage['description']) ?></p>
              <ul class="plan-list" data-summary-features>
                <?php foreach ($selectedPackage['features'] as $feature): ?>
                  <li><?= pe($feature) ?></li>
                <?php endforeach; ?>
              </ul>

            </aside>
          </div>

          <div class="checkout-footer-actions">
            <a href="billing.php" class="btn btn-ghost"><span>Back</span></a>
            <button type="submit" form="payment-form" class="btn btn-solid">
              <span>Confirm</span>
            </button>
          </div>
        </section>

        <div id="payment-confirm-dialog" class="alert-dialog-overlay" role="alertdialog" aria-modal="true"
          aria-labelledby="alert-dialog-title" aria-describedby="alert-dialog-description" hidden>
          <div class="alert-dialog-content">
            <div class="alert-dialog-header">
              <h3 id="alert-dialog-title" class="alert-dialog-title">Place this order request?</h3>
              <p id="alert-dialog-description" class="alert-dialog-description" data-dialog-desc>
                Please confirm you would like to proceed with this order.
              </p>
            </div>
            <div class="alert-dialog-footer">
              <button type="button" class="alert-dialog-cancel" data-dialog-cancel>Cancel</button>
              <button type="button" class="alert-dialog-action" data-dialog-confirm>Place order</button>
            </div>
          </div>
        </div>
        <div id="form-status" class="form-status" role="status" aria-live="polite"></div>

      <?php else: ?>
        <!-- Invoice / Order Confirmation (migrated from order-confirmation.php) -->
        <section class="dash-section" id="order-confirmation">
          <?php if ($order !== null): ?>
            <div class="section-header" style="margin-bottom: 36px;">
              <h2 class="section-title">Order request <em>received</em></h2>
            </div>

            <div class="confirm-grid">
              <div class="confirm-main">
                <div class="card confirm-card">
                  <div class="payment-summary-eyebrow">Reference number</div>
                  <div class="confirm-ref">
                    <code id="order-ref"><?= pe($order['reference']) ?></code>
                    <button type="button" class="confirm-copy-plain" data-copy-target="order-ref">
                      <i class="bi bi-copy" aria-hidden="true"></i>
                      <span>Copy</span>
                    </button>
                  </div>
                  <dl class="payment-summary-meta confirm-meta">
                    <div>
                      <dt>Package</dt>
                      <dd><?= pe($order['package_name']) ?></dd>
                    </div>
                    <div>
                      <dt>Price</dt>
                      <dd><?= pe($order['price_label']) ?></dd>
                    </div>
                    <?php if ($pkg !== null): ?>
                      <div>
                        <dt>Delivery</dt>
                        <dd><?= pe($pkg['delivery']) ?></dd>
                      </div>
                    <?php endif; ?>
                    <div>
                      <dt>Payment method</dt>
                      <dd><?= pe($order['payment_method']) ?></dd>
                    </div>
                    <div>
                      <dt>Status</dt>
                      <dd>Order request received</dd>
                    </div>
                  </dl>
                </div>

                <div class="card confirm-card">
                  <?php if ($isTransfer): ?>
                    <div class="payment-summary-eyebrow">Bank transfer details</div>
                    <dl class="payment-summary-meta confirm-meta">
                      <div>
                        <dt>Bank</dt>
                        <dd><?= pe($bank['bank']) ?></dd>
                      </div>
                      <div>
                        <dt>Account name</dt>
                        <dd><?= pe($bank['account_name']) ?></dd>
                      </div>
                      <div>
                        <dt>Account number</dt>
                        <dd><?= pe($bank['account_number']) ?></dd>
                      </div>
                      <div>
                        <dt>Payment note</dt>
                        <dd><?= pe($order['reference']) ?></dd>
                      </div>
                    </dl>
                    <p class="payment-fine-print confirm-fine">Please include your reference number in the payment
                      description so we can match your transfer.</p>
                  <?php else: ?>
                    <div class="payment-summary-eyebrow">Payment</div>
                    <p class="confirm-text">We will email your invoice with a payment link for
                      <strong><?= pe($order['payment_method']) ?></strong> within 1 business day.</p>
                  <?php endif; ?>
                </div>
              </div>

              <aside class="card confirm-card confirm-next">
                <div class="payment-summary-eyebrow">What happens next</div>
                <ol class="timeline">
                  <?php foreach ($timeline as $step): ?>
                    <li class="timeline-step">
                      <span class="timeline-title"><?= pe($step['title']) ?></span>
                      <span class="timeline-text"><?= pe($step['text']) ?></span>
                    </li>
                  <?php endforeach; ?>
                </ol>
              </aside>
            </div>

            <div class="confirm-actions">
              <a href="myorder.php" class="btn btn-solid"><span>View my orders</span></a>
              <a href="billing.php" class="btn btn-ghost"><span>View all plans</span></a>
            </div>
          <?php else: ?>
            <div class="section-header">
              <h3 class="section-eyebrow">Order request</h3>
              <h2 class="section-title">We couldn't find <em>that order</em></h2>
              <p class="section-lede">
                <?= $lookupError
                    ? 'The order service is not available right now. Please try again in a moment.'
                    : 'Check the reference number in your link, or place a new order from the plans page.' ?>
              </p>
            </div>
            <div class="confirm-actions">
              <a href="billing.php" class="btn btn-solid"><span>View plans</span></a>
              <a href="dashboard.php" class="btn btn-ghost"><span>Back to dashboard</span></a>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    </main>
  </div>

  <script src="../../src/js/main.js?v=2.4" defer></script>
  <script src="../../src/js/rail-state.js" defer></script>
  <script>
    (function () {
      var methodHidden = document.getElementById('payment-method');
      var methodGrid = document.getElementById('payment-method-grid');
      var pkgHidden = document.getElementById('payment-package');
      var paymentForm = document.getElementById('payment-form');

      if (methodGrid && methodHidden) {
        methodGrid.querySelectorAll('input[name="payment_method_choice"]').forEach(function (radio) {
          radio.addEventListener('change', function () {
            if (!radio.checked) return;
            methodHidden.value = radio.value;
            var group = methodHidden.closest('.form-group');
            if (group) group.classList.remove('has-error');
            methodHidden.dispatchEvent(new Event('change', { bubbles: true }));
          });
        });
      }

      if (pkgHidden && methodGrid && methodHidden && paymentForm) {
        var pkgData = {};
        try {
          pkgData = JSON.parse(paymentForm.getAttribute('data-packages') || '{}');
        } catch (e) {
          pkgData = {};
        }
        pkgHidden.addEventListener('change', function () {
          var pkg = pkgData[pkgHidden.value];
          var buyable = pkg ? Boolean(pkg.buyable) : true;
          methodGrid.style.opacity = buyable ? '' : '0.45';
          methodGrid.style.pointerEvents = buyable ? '' : 'none';
          methodGrid.querySelectorAll('input[name="payment_method_choice"]').forEach(function (radio) {
            radio.disabled = !buyable;
            if (!buyable) radio.checked = false;
          });
          if (!buyable) {
            methodHidden.value = '';
          }
        });
      }
    })();
  </script>
</body>

</html>
