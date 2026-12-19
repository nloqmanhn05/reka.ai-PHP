<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

$authUser = require_role('admin');
$pdo = get_db_connection();
$planError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_plan') {
        $planId = (int) ($_POST['plan_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $bestFor = trim((string) ($_POST['best_for'] ?? ''));
        $price = trim((string) ($_POST['price'] ?? ''));
        $billing = trim((string) ($_POST['billing'] ?? 'setup'));
        $monthly = trim((string) ($_POST['monthly'] ?? ''));
        $tokenLimit = max(0, (int) ($_POST['token_limit'] ?? 0));
        $description = trim((string) ($_POST['description'] ?? ''));
        $featuresRaw = (string) ($_POST['features'] ?? '');
        $ctaLabel = trim((string) ($_POST['cta_label'] ?? 'Choose Plan'));
        $popular = isset($_POST['popular']) ? 1 : 0;

        if ($name !== '' && $bestFor !== '' && $price !== '' && $description !== '') {
            $featuresList = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $featuresRaw) ?: [])));
            $featuresJson = json_encode($featuresList, JSON_UNESCAPED_UNICODE);
            $isAgent = $tokenLimit > 0 ? 1 : 0;
            $tokensLabel = $isAgent ? number_format($tokenLimit) . ' tokens / month' : 'Project: No tokens';

            if ($planId > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE plans
                     SET name = ?, best_for = ?, description = ?, features_json = ?,
                         price = ?, billing = ?, monthly = ?,
                         tokens_label = ?, cta_label = ?, popular = ?, is_agent = ?, token_limit = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $name, $bestFor, $description, $featuresJson,
                    $price, $billing, $monthly,
                    $tokensLabel, $ctaLabel, $popular, $isAgent, $tokenLimit,
                    $planId,
                ]);
            } else {
                $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name) ?: 'plan');
                $slug = trim($slug, '-') ?: 'plan';
                $planKey = $slug . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
                $maxSort = (int) (($pdo->query('SELECT COALESCE(MAX(sort_order), 0) AS m FROM plans')->fetch()['m'] ?? 0)) + 1;

                $stmt = $pdo->prepare(
                    'INSERT INTO plans (plan_key, name, price, billing, monthly, best_for, description, delivery, tokens_label, features_json, popular, buyable, cta_label, is_agent, token_limit, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $planKey, $name, $price, $billing, $monthly,
                    $bestFor, $description, '2-3 weeks', $tokensLabel, $featuresJson,
                    $popular, $ctaLabel, $isAgent, $tokenLimit, $maxSort,
                ]);
            }
        }
        header('Location: plan.php');
        exit;
    }

    if ($action === 'delete_plan') {
        $planId = (int) ($_POST['plan_id'] ?? 0);
        if ($planId > 0) {
            try {
                $stmt = $pdo->prepare('DELETE FROM plans WHERE id = ?');
                $stmt->execute([$planId]);
                header('Location: plan.php');
                exit;
            } catch (PDOException $e) {
                $planError = 'This plan cannot be deleted because it is linked to existing orders or active agents.';
            }
        } else {
            header('Location: plan.php');
            exit;
        }
    }
}

$plans = array_values(get_db_plans($pdo));

$user = [
    'first_name' => $authUser['first_name'],
    'full_name'  => $authUser['name'],
    'initials'   => $authUser['initials'],
    'role'       => 'Admin Workspace',
];

function ple(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Plans — Admin — reka.ai</title>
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
          <a href="user.php" class="dash-nav-item">
            <i class="bi bi-people" aria-hidden="true"></i>
            <span class="dash-nav-label">Users</span>
          </a>
          <a href="plan.php" class="dash-nav-item is-active" aria-current="page">
            <i class="bi bi-tags-fill" aria-hidden="true"></i>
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
          <div class="dash-avatar" aria-hidden="true"><?= ple($user['initials']) ?></div>
          <div class="dash-user-info">
            <div class="dash-user-name"><?= ple($user['full_name']) ?></div>
            <div class="dash-user-role"><?= ple($user['role']) ?></div>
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
          <h1 class="dash-greeting">Service <em>Plans</em></h1>
        </div>
        <div class="dash-top-actions">
          <button type="button" class="btn btn-solid btn-sm" id="add-plan-btn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add plan</span>
          </button>
        </div>
      </header>

      <section class="dash-section dash-section-flush" style="padding-top: 0;" aria-label="Service plans">
        <?php if ($planError !== ''): ?>
          <p class="dash-summary-line" role="alert" style="color: #ffb4ab; margin-bottom: 12px;"><?= ple($planError) ?></p>
        <?php endif; ?>
        <div class="active-agents-table-wrap" style="margin-top: 0;" id="plans-table-wrap">
          <table class="active-agents-table admin-plans-table">
            <thead>
              <tr>
                <th>Plan</th>
                <th>Pricing</th>
                <th>Details &amp; Tokens</th>
                <th aria-label="Actions"></th>
              </tr>
            </thead>
            <tbody id="plans-table-body">
              <?php foreach ($plans as $p): ?>
                <tr class="active-agent-row"
                  data-id="<?= (int) $p['id'] ?>"
                  data-name="<?= ple($p['name']) ?>"
                  data-best="<?= ple($p['best_for']) ?>"
                  data-desc="<?= ple($p['description']) ?>"
                  data-features="<?= ple(implode("\n", $p['features'])) ?>"
                  data-popular="<?= $p['popular'] ? '1' : '0' ?>"
                  data-cta="<?= ple($p['cta_label']) ?>"
                  data-price="<?= ple($p['price']) ?>"
                  data-billing="<?= ple($p['billing']) ?>"
                  data-monthly="<?= ple($p['monthly']) ?>"
                  data-is-agent="<?= $p['is_agent'] ? '1' : '0' ?>"
                  data-token-limit="<?= (int) $p['token_limit'] ?>">
                  <td>
                    <h3 class="agent-row-name"><?= ple($p['name']) ?></h3>
                    <p class="agent-row-sub"><?= ple($p['best_for']) ?></p>
                  </td>
                  <td>
                    <div class="agent-cell">
                      <strong class="agent-col-val"><?= ple(trim($p['price'] . ' ' . $p['billing'] . ($p['monthly'] !== '' ? ' ' . $p['monthly'] : ''))) ?></strong>
                    </div>
                  </td>
                  <td class="js-token-cell">
                    <strong class="agent-col-val">
                      <?= $p['is_agent'] && $p['token_limit'] > 0 ? number_format($p['token_limit']) . ' tokens / month' : 'No tokens' ?>
                    </strong>
                    <p class="plan-table-desc"><?= ple($p['description']) ?></p>
                    <?php if (!empty($p['features'])): ?>
                      <ul class="plan-table-features">
                        <?php foreach ($p['features'] as $feat): ?>
                          <li><?= ple($feat) ?></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="plan-row-actions">
                      <button type="button" class="btn btn-ghost btn-sm js-edit-plan-btn">Edit</button>
                      <button type="button" class="btn btn-ghost btn-sm btn-danger-ghost js-delete-plan-btn">Delete</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="active-agents-empty" id="plans-empty" hidden>
          <p class="active-agents-empty-text">No service plans configured.</p>
        </div>
      </section>
    </main>
  </div>

  <!-- Add / Edit Plan Modal -->
  <div id="plan-dialog" class="alert-dialog-overlay" role="dialog" aria-modal="true"
    aria-labelledby="plan-dialog-title" hidden>
    <div class="alert-dialog-content plan-wizard-dialog">
      <div class="alert-dialog-header">
        <h3 id="plan-dialog-title" class="alert-dialog-title">Edit plan</h3>
        <p class="alert-dialog-description" id="plan-dialog-sub">Step 1 of 3 · Basic information &amp; pricing</p>
      </div>

      <form id="plan-form" method="POST" action="plan.php" class="profile-edit-form" novalidate>
        <input type="hidden" name="action" value="save_plan" />
        <input type="hidden" name="plan_id" id="plan-id" value="" />
        <!-- Page 1: Basic Information -->
        <div class="plan-wizard-pane" data-plan-step="1">
          <div class="profile-form-group">
            <label for="plan-name" class="profile-form-label">Plan Name *</label>
            <input type="text" id="plan-name" name="name" class="profile-form-input" placeholder="e.g. Premium" required />
          </div>
          <div class="profile-form-group">
            <label for="plan-best" class="profile-form-label">Best For *</label>
            <input type="text" id="plan-best" name="best_for" class="profile-form-input" placeholder="e.g. Custom WhatsApp &amp; SOP automation" required />
          </div>
          <div class="plan-form-row">
            <div class="profile-form-group">
              <label for="plan-price" class="profile-form-label">Setup Price *</label>
              <input type="text" id="plan-price" name="price" class="profile-form-input" placeholder="e.g. RM 4,500" required />
            </div>
            <div class="profile-form-group">
              <label for="plan-billing" class="profile-form-label">Billing Type *</label>
              <select id="plan-billing" name="billing" class="profile-form-input" required>
                <option value="setup">Setup</option>
                <option value="one-time setup">One time pay</option>
              </select>
            </div>
          </div>
          <div class="plan-form-row">
            <div class="profile-form-group">
              <label for="plan-monthly" class="profile-form-label">Monthly Fee (optional)</label>
              <input type="text" id="plan-monthly" name="monthly" class="profile-form-input" placeholder="e.g. + RM 600/month" />
            </div>
            <div class="profile-form-group">
              <label for="plan-token-limit" class="profile-form-label">Token Quota (0 = non-agent)</label>
              <input type="number" id="plan-token-limit" name="token_limit" class="profile-form-input" min="0" step="100" placeholder="e.g. 5000" />
            </div>
          </div>

          <div class="alert-dialog-footer">
            <button type="button" class="alert-dialog-cancel" id="plan-cancel">Cancel</button>
            <button type="button" class="alert-dialog-action profile-dialog-save" id="plan-next-1">Next: Description</button>
          </div>
        </div>

        <!-- Page 2: Description & Features -->
        <div class="plan-wizard-pane" data-plan-step="2" hidden>
          <div class="profile-form-group">
            <label for="plan-desc" class="profile-form-label">Plan Description *</label>
            <textarea id="plan-desc" name="description" class="profile-form-input plan-form-textarea" rows="3"
              placeholder="Describe what this plan delivers for the client..." required></textarea>
          </div>
          <div class="profile-form-group">
            <label for="plan-features" class="profile-form-label">Included Features (one per line) *</label>
            <textarea id="plan-features" name="features" class="profile-form-input plan-form-textarea" rows="4"
              placeholder="AI trained on your company documents and SOPs&#10;Up to 2 automated business workflows" required></textarea>
          </div>
          <div class="plan-form-row">
            <div class="profile-form-group">
              <label for="plan-cta" class="profile-form-label">Button Label *</label>
              <input type="text" id="plan-cta" name="cta_label" class="profile-form-input" placeholder="e.g. Choose Premium" required />
            </div>
            <div class="profile-form-group" style="justify-content: flex-end; padding-bottom: 8px;">
              <label class="plan-checkbox-row">
                <input type="checkbox" id="plan-popular" name="popular" value="1" />
                <span>Mark as Most popular</span>
              </label>
            </div>
          </div>

          <div class="alert-dialog-footer">
            <button type="button" class="alert-dialog-cancel" id="plan-back-2">Back</button>
            <button type="button" class="alert-dialog-action profile-dialog-save" id="plan-next-2">Next: Confirm</button>
          </div>
        </div>

        <!-- Page 3: Confirmation -->
        <div class="plan-wizard-pane" data-plan-step="3" hidden>
          <dl class="plan-confirm-meta">
            <div><dt>Plan</dt><dd id="conf-name">—</dd></div>
            <div><dt>Best For</dt><dd id="conf-best">—</dd></div>
            <div><dt>Pricing</dt><dd id="conf-pricing">—</dd></div>
            <div><dt>Token Quota</dt><dd id="conf-tokens">—</dd></div>
            <div><dt>Button Label</dt><dd id="conf-cta">—</dd></div>
          </dl>

          <div class="plan-confirm-block">
            <div class="profile-form-label">Description</div>
            <p class="plan-confirm-desc" id="conf-desc">—</p>
          </div>

          <div class="plan-confirm-block">
            <div class="profile-form-label">Included Features</div>
            <ul class="plan-confirm-features" id="conf-features"></ul>
          </div>

          <div class="alert-dialog-footer">
            <button type="button" class="alert-dialog-cancel" id="plan-back-3">Back</button>
            <button type="submit" class="alert-dialog-action profile-dialog-save">Confirm &amp; Save</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Delete Plan Confirmation Modal -->
  <div id="delete-plan-dialog" class="alert-dialog-overlay" role="alertdialog" aria-modal="true"
    aria-labelledby="delete-plan-title" aria-describedby="delete-plan-desc" hidden>
    <div class="alert-dialog-content">
      <div class="alert-dialog-header">
        <h3 id="delete-plan-title" class="alert-dialog-title">Delete this plan?</h3>
        <p id="delete-plan-desc" class="alert-dialog-description">
          Are you sure you want to delete <strong id="delete-plan-name"></strong>? This removes it from the catalog.
        </p>
      </div>
      <form method="POST" action="plan.php" id="delete-plan-form" class="alert-dialog-footer">
        <input type="hidden" name="action" value="delete_plan" />
        <input type="hidden" name="plan_id" id="delete-plan-id" value="" />
        <button type="button" class="alert-dialog-cancel" id="delete-plan-cancel">Cancel</button>
        <button type="submit" class="alert-dialog-action" id="terminate-confirm">Delete plan</button>
      </form>
    </div>
  </div>

  <script src="../../src/js/rail-state.js" defer></script>
  <script>
    (function () {
      var tbody = document.getElementById('plans-table-body');
      var tableWrap = document.getElementById('plans-table-wrap');
      var emptyBox = document.getElementById('plans-empty');

      var planDialog = document.getElementById('plan-dialog');
      var planTitle = document.getElementById('plan-dialog-title');
      var planSub = document.getElementById('plan-dialog-sub');
      var planForm = document.getElementById('plan-form');
      var addBtn = document.getElementById('add-plan-btn');
      var cancelBtn = document.getElementById('plan-cancel');

      var planIdIn = document.getElementById('plan-id');
      var nameIn = document.getElementById('plan-name');
      var bestIn = document.getElementById('plan-best');
      var priceIn = document.getElementById('plan-price');
      var billingIn = document.getElementById('plan-billing');
      var monthlyIn = document.getElementById('plan-monthly');
      var tokenLimitIn = document.getElementById('plan-token-limit');
      var descIn = document.getElementById('plan-desc');
      var featuresIn = document.getElementById('plan-features');
      var ctaIn = document.getElementById('plan-cta');
      var popularIn = document.getElementById('plan-popular');

      var next1Btn = document.getElementById('plan-next-1');
      var back2Btn = document.getElementById('plan-back-2');
      var next2Btn = document.getElementById('plan-next-2');
      var back3Btn = document.getElementById('plan-back-3');

      var stepSubtitles = {
        1: 'Step 1 of 3 · Basic information & pricing',
        2: 'Step 2 of 3 · Description & included features',
        3: 'Step 3 of 3 · Review and confirm plan'
      };

      function setWizardStep(step) {
        planForm.querySelectorAll('.plan-wizard-pane').forEach(function (pane) {
          pane.hidden = parseInt(pane.getAttribute('data-plan-step'), 10) !== step;
        });
        planDialog.querySelectorAll('.plan-wizard-step').forEach(function (ind) {
          var s = parseInt(ind.getAttribute('data-step-ind'), 10);
          ind.classList.toggle('is-done', s < step);
          ind.classList.toggle('is-current', s === step);
        });
        if (planSub) planSub.textContent = stepSubtitles[step] || '';
      }

      function validateStep(step) {
        var pane = planForm.querySelector('[data-plan-step="' + step + '"]');
        if (!pane) return true;
        var fields = pane.querySelectorAll('input[required], textarea[required]');
        for (var i = 0; i < fields.length; i++) {
          if (!fields[i].checkValidity()) {
            fields[i].reportValidity();
            return false;
          }
        }
        return true;
      }

      function populateConfirmStep() {
        var tok = Math.max(0, parseInt(tokenLimitIn.value || '0', 10) || 0);
        var priceText = (priceIn.value.trim() + ' ' + billingIn.value.trim() + (monthlyIn.value.trim() ? ' ' + monthlyIn.value.trim() : '')).trim();
        document.getElementById('conf-name').textContent = nameIn.value.trim() + (popularIn.checked ? ' (Most popular)' : '');
        document.getElementById('conf-best').textContent = bestIn.value.trim();
        document.getElementById('conf-pricing').textContent = priceText;
        document.getElementById('conf-tokens').textContent = tok > 0 ? tok.toLocaleString() + ' tokens / month' : 'None (non-agent)';
        document.getElementById('conf-cta').textContent = ctaIn.value.trim();
        document.getElementById('conf-desc').textContent = descIn.value.trim();

        var listEl = document.getElementById('conf-features');
        listEl.textContent = '';
        featuresIn.value.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean).forEach(function (feat) {
          var li = document.createElement('li');
          li.textContent = feat;
          listEl.appendChild(li);
        });
      }

      if (next1Btn) {
        next1Btn.addEventListener('click', function () {
          if (validateStep(1)) setWizardStep(2);
        });
      }
      if (back2Btn) {
        back2Btn.addEventListener('click', function () { setWizardStep(1); });
      }
      if (next2Btn) {
        next2Btn.addEventListener('click', function () {
          if (validateStep(2)) {
            populateConfirmStep();
            setWizardStep(3);
          }
        });
      }
      if (back3Btn) {
        back3Btn.addEventListener('click', function () { setWizardStep(2); });
      }

      var deleteDialog = document.getElementById('delete-plan-dialog');
      var deleteNameEl = document.getElementById('delete-plan-name');
      var deleteIdIn = document.getElementById('delete-plan-id');
      var deleteCancel = document.getElementById('delete-plan-cancel');

      function openPlanModal(row) {
        if (row) {
          planTitle.textContent = 'Edit plan';
          if (planIdIn) planIdIn.value = row.getAttribute('data-id') || '';
          nameIn.value = row.getAttribute('data-name') || '';
          bestIn.value = row.getAttribute('data-best') || '';
          priceIn.value = row.getAttribute('data-price') || '';
          var bVal = row.getAttribute('data-billing') || 'setup';
          billingIn.value = bVal === 'setup' ? 'setup' : 'one-time setup';
          monthlyIn.value = row.getAttribute('data-monthly') || '';
          tokenLimitIn.value = row.getAttribute('data-token-limit') || '0';
          descIn.value = row.getAttribute('data-desc') || '';
          featuresIn.value = row.getAttribute('data-features') || '';
          ctaIn.value = row.getAttribute('data-cta') || '';
          popularIn.checked = row.getAttribute('data-popular') === '1';
        } else {
          planTitle.textContent = 'Add plan';
          planForm.reset();
          if (planIdIn) planIdIn.value = '';
          tokenLimitIn.value = '1000';
          ctaIn.value = 'Choose Plan';
          popularIn.checked = false;
        }
        setWizardStep(1);
        planDialog.hidden = false;
        nameIn.focus();
      }

      if (addBtn) {
        addBtn.addEventListener('click', function () { openPlanModal(null); });
      }
      if (cancelBtn) {
        cancelBtn.addEventListener('click', function () { planDialog.hidden = true; });
      }
      if (planDialog) {
        planDialog.addEventListener('click', function (e) {
          if (e.target === planDialog) planDialog.hidden = true;
        });
      }

      if (tbody) {
        tbody.addEventListener('click', function (e) {
          var editBtn = e.target.closest('.js-edit-plan-btn');
          var delBtn = e.target.closest('.js-delete-plan-btn');
          if (editBtn) {
            openPlanModal(editBtn.closest('.active-agent-row'));
          } else if (delBtn) {
            var row = delBtn.closest('.active-agent-row');
            if (deleteIdIn && row) {
              deleteIdIn.value = row.getAttribute('data-id') || '';
            }
            if (deleteNameEl && row) {
              deleteNameEl.textContent = row.getAttribute('data-name') || 'this plan';
            }
            if (deleteDialog) {
              deleteDialog.hidden = false;
              if (deleteCancel) deleteCancel.focus();
            }
          }
        });
      }

      if (deleteCancel) {
        deleteCancel.addEventListener('click', function () {
          deleteDialog.hidden = true;
        });
      }
      if (deleteDialog) {
        deleteDialog.addEventListener('click', function (e) {
          if (e.target === deleteDialog) {
            deleteDialog.hidden = true;
          }
        });
      }
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          if (planDialog && !planDialog.hidden) planDialog.hidden = true;
          if (deleteDialog && !deleteDialog.hidden) {
            deleteDialog.hidden = true;
          }
        }
      });
    })();
  </script>
</body>

</html>
