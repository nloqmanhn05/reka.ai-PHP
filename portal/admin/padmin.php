<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

$authUser = require_role('admin');
$conn = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $newName = trim((string) ($_POST['full_name'] ?? ''));
    $newPhone = trim((string) ($_POST['phone'] ?? ''));
    $newCompany = trim((string) ($_POST['company'] ?? ''));

    if ($newName !== '') {
        db_exec($conn, 'UPDATE users SET name = ?, phone = ?, company = ? WHERE id = ?', [$newName, $newPhone, $newCompany, (int) $authUser['id']], 'sssi');

        $fresh = db_fetch_one($conn, 'SELECT * FROM users WHERE id = ? LIMIT 1', [(int) $authUser['id']], 'i');
        if ($fresh !== null) {
            login_user($fresh);
        }
    }
    header('Location: padmin.php');
    exit;
}

$user = [
    'full_name'    => $authUser['name'],
    'email'        => $authUser['email'],
    'phone'        => $authUser['phone'] !== '' ? $authUser['phone'] : 'N/A',
    'company'      => $authUser['company'] !== '' ? $authUser['company'] : 'N/A',
    'member_since' => $authUser['member_since'] !== '' ? $authUser['member_since'] : 'N/A',
];

$nav = [['admindashboard.php', 'grid', 'Dashboard'], ['user.php', 'people', 'Users'], ['plan.php', 'tags', 'Plans'], ['inquiry.php', 'inbox', 'Inquiry'], ['padmin.php', 'person', 'Profile']];

function ue(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Profile | reka.ai</title>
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
    <aside class="dash-rail" aria-label="Admin navigation">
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
          <div class="dash-avatar" id="rail-user-avatar" aria-hidden="true"><?= ue($authUser['initials']) ?></div>
          <div class="dash-user-info">
            <div class="dash-user-name" id="rail-user-name"><?= ue($user['full_name']) ?></div>
            <div class="dash-user-role">Admin Workspace</div>
          </div>
        </div>
        <a href="../../logout.php" class="dash-logout-btn" aria-label="Log out">
          <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
          <span class="dash-logout-label">Log out</span>
        </a>
      </div>
    </aside>

    <!-- Main area: container-free, read-only profile details -->
    <main class="dash-main">
      <header class="dash-top">
        <div class="profile-identity">
          <div class="dash-top-text">
            <h1 class="dash-greeting" id="profile-header-name"><?= ue($user['full_name']) ?></h1>
            <p class="dash-summary-line" id="profile-header-meta"><?= ue($user['email']) ?> · <?= ue($user['company']) ?></p>
          </div>
        </div>
        <button type="button" class="btn btn-ghost btn-sm" id="edit-account-btn">Edit</button>
      </header>

      <section class="dash-section dash-section-flush" style="padding: 0;" aria-label="Admin account details">
        <dl class="profile-dl" style="margin-top: 0; border-top: none;">
          <?php foreach ([['Full Name', 'full_name', 'val-full-name'], ['Email Address', 'email', 'val-email'], ['Phone / WhatsApp', 'phone', 'val-phone'], ['Company', 'company', 'val-company'], ['Member Since', 'member_since', '']] as [$dt, $key, $id]): ?>
            <div>
              <dt><?= $dt ?></dt>
              <dd<?= $id !== '' ? ' id="' . $id . '"' : '' ?>><?= ue($user[$key]) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      </section>
    </main>
  </div>

  <!-- Edit Account Details Modal -->
  <div id="edit-account-dialog" class="alert-dialog-overlay" role="dialog" aria-modal="true"
    aria-labelledby="edit-account-title" hidden>
    <div class="alert-dialog-content profile-edit-dialog-content">
      <div class="alert-dialog-header">
        <h3 id="edit-account-title" class="alert-dialog-title">Edit account details</h3>
        <p class="alert-dialog-description">Update your admin contact and company information.</p>
      </div>
      <form id="edit-account-form" method="POST" action="padmin.php" class="profile-edit-form">
        <input type="hidden" name="action" value="update_profile" />
        <div class="profile-form-group">
          <label for="input-full-name" class="profile-form-label">Full Name</label>
          <input type="text" id="input-full-name" name="full_name" class="profile-form-input" value="<?= ue($user['full_name']) ?>" required />
        </div>
        <div class="profile-form-group">
          <label for="input-email" class="profile-form-label">Email Address</label>
          <input type="email" id="input-email" name="email" class="profile-form-input" value="<?= ue($user['email']) ?>" readonly />
        </div>
        <div class="profile-form-group">
          <label for="input-phone" class="profile-form-label">Phone / WhatsApp</label>
          <input type="tel" id="input-phone" name="phone" class="profile-form-input" value="<?= ue($authUser['phone']) ?>" />
        </div>
        <div class="profile-form-group">
          <label for="input-company" class="profile-form-label">Company</label>
          <input type="text" id="input-company" name="company" class="profile-form-input" value="<?= ue($authUser['company']) ?>" />
        </div>
        <div class="alert-dialog-footer">
          <button type="button" class="alert-dialog-cancel" id="edit-account-cancel">Cancel</button>
          <button type="submit" class="alert-dialog-action profile-dialog-save">Save changes</button>
        </div>
      </form>
    </div>
  </div>

  <script src="../../assets/js/rail-state.js" defer></script>
  <script>
    (function () {
      var accountDialog = document.getElementById('edit-account-dialog');
      function hide() { accountDialog.hidden = true; }

      document.getElementById('edit-account-btn').addEventListener('click', function () {
        accountDialog.hidden = false;
        document.getElementById('input-full-name').focus();
      });
      document.getElementById('edit-account-cancel').addEventListener('click', hide);
      accountDialog.addEventListener('click', function (e) {
        if (e.target === accountDialog) hide();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') hide();
      });
    })();
  </script>
</body>

</html>
