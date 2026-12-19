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

$inquiries = $pdo->query(
    'SELECT id, name, email, company, plan, meeting_date, meeting_time
     FROM inquiries
     ORDER BY created_at DESC, id DESC'
)->fetchAll();

function che(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Client Inquiries — Admin — reka.ai</title>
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
          <a href="plan.php" class="dash-nav-item">
            <i class="bi bi-tags" aria-hidden="true"></i>
            <span class="dash-nav-label">Plans</span>
          </a>
          <a href="inquiry.php" class="dash-nav-item is-active" aria-current="page">
            <i class="bi bi-inbox-fill" aria-hidden="true"></i>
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
          <div class="dash-avatar" aria-hidden="true"><?= che($user['initials']) ?></div>
          <div class="dash-user-info">
            <div class="dash-user-name"><?= che($user['full_name']) ?></div>
            <div class="dash-user-role"><?= che($user['role']) ?></div>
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
          <h1 class="dash-greeting">Client <em>Inquiries</em></h1>
        </div>
      </header>

      <section class="dash-section dash-section-flush" style="padding-top: 0;" aria-label="Client inquiries">
        <div class="active-agents-table-wrap" style="margin-top: 0;">
          <table class="active-agents-table admin-clients-table">
            <thead>
              <tr>
                <th>Contact Person</th>
                <th>Email Address</th>
                <th>Company Name</th>
                <th>Plan</th>
                <th>Meeting Date</th>
                <th>Meeting Time</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($inquiries)): ?>
                <tr class="active-agent-row">
                  <td colspan="6"><span class="agent-col-sub">No inquiries found.</span></td>
                </tr>
              <?php else: ?>
                <?php foreach ($inquiries as $inq): ?>
                  <tr class="active-agent-row">
                    <td>
                      <strong class="agent-col-val"><?= che((string) $inq['name']) ?></strong>
                    </td>
                    <td>
                      <span class="agent-col-val"><?= che((string) $inq['email']) ?></span>
                    </td>
                    <td>
                      <span class="agent-col-val"><?= trim((string) $inq['company']) !== '' ? che((string) $inq['company']) : '—' ?></span>
                    </td>
                    <td>
                      <span class="agent-col-val"><?= che((string) $inq['plan']) ?></span>
                    </td>
                    <td>
                      <span class="agent-col-val"><?= che(date('d M Y', strtotime((string) $inq['meeting_date']))) ?></span>
                    </td>
                    <td>
                      <span class="agent-col-val"><?= che(date('g:i A', strtotime((string) $inq['meeting_time']))) ?></span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <script src="../../src/js/rail-state.js" defer></script>
</body>

</html>
