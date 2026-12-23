<?php

use SaasCore\Support\Html;

$title = 'Reports';
$activeNav = 'reports';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';
?>
<div class="app-main">
  <h1>Reports</h1>

  <div class="period-tabs">
    <a href="/crm-saas/reports?period=week" class="<?= $period === 'week' ? 'active' : '' ?>">Last 7 days</a>
    <a href="/crm-saas/reports?period=month" class="<?= $period === 'month' ? 'active' : '' ?>">Last 30 days</a>
  </div>

  <h2>New leads by source</h2>
  <ul>
    <?php foreach ($bySource as $source => $count): ?>
      <li><?= Html::e($source) ?>: <?= (int) $count ?></li>
    <?php endforeach; ?>
    <?php if (!$bySource): ?>
      <li>No leads in this period.</li>
    <?php endif; ?>
  </ul>

  <h2>Leads by status (all time)</h2>
  <ul>
    <?php foreach ($byStatus as $status => $count): ?>
      <li><?= Html::e($status) ?>: <?= (int) $count ?></li>
    <?php endforeach; ?>
  </ul>

  <h2>Leads created in this period</h2>
  <table class="lead-table">
    <thead>
      <tr><th>Name</th><th>Source</th><th>Status</th><th>Created</th></tr>
    </thead>
    <tbody>
      <?php foreach ($leadsInPeriod as $lead): ?>
        <tr>
          <td><a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>"><?= Html::e($lead->name) ?></a></td>
          <td><?= Html::e($lead->source ?? '') ?></td>
          <td><?= Html::e($lead->status) ?></td>
          <td><?= Html::e($lead->created_at) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$leadsInPeriod): ?>
        <tr><td colspan="4">No leads in this period.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
