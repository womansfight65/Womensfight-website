<?php

use SaasCore\Support\Html;

$title = 'Dashboard';
require __DIR__ . '/partials/layout-head.php';
require __DIR__ . '/partials/nav.php';
?>
<main class="app-main">
  <h1><?= Html::e($workspace->name) ?></h1>
  <p><?= count($leads) ?> lead(s) in this workspace.</p>
  <ul class="lead-list-preview">
    <?php foreach (array_slice($leads, 0, 5) as $lead): ?>
      <li>
        <a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>"><?= Html::e($lead->name) ?></a>
        — <?= Html::e($lead->status) ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <p><a href="/crm-saas/leads">View all leads →</a></p>
</main>
</body>
</html>
