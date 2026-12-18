<?php

use SaasCore\Support\Html;

$title = 'Overview';
$activeNav = 'overview';
require __DIR__ . '/partials/layout-head.php';
require __DIR__ . '/partials/sidebar.php';
?>
<div class="app-main">
  <h1><?= Html::e($workspace->name) ?></h1>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-value"><?= (int) $totalLeads ?></div>
      <div class="stat-label">Total leads</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= (int) $newThisWeek ?></div>
      <div class="stat-label">New this week</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= (int) $newThisMonth ?></div>
      <div class="stat-label">New this month</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= (int) $totalAccounts ?></div>
      <div class="stat-label">Accounts</div>
    </div>
  </div>

  <h2>Leads by status</h2>
  <ul>
    <?php foreach ($byStatus as $status => $count): ?>
      <li><?= Html::e($status) ?>: <?= (int) $count ?></li>
    <?php endforeach; ?>
    <?php if (!$byStatus): ?>
      <li>No leads yet.</li>
    <?php endif; ?>
  </ul>

  <h2>Recent leads</h2>
  <ul>
    <?php foreach ($recentLeads as $lead): ?>
      <li><a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>"><?= Html::e($lead->name) ?></a> — <?= Html::e($lead->status) ?></li>
    <?php endforeach; ?>
    <?php if (!$recentLeads): ?>
      <li>No leads yet — <a href="/crm-saas/leads">add your first lead</a>.</li>
    <?php endif; ?>
  </ul>
</div>
<?php require __DIR__ . '/partials/layout-foot.php'; ?>
