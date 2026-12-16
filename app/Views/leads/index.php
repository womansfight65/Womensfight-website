<?php

use SaasCore\Support\Html;

$title = 'Leads';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/nav.php';
?>
<main class="app-main">
  <h1>Leads</h1>

  <form method="post" action="/crm-saas/leads/create" class="new-lead-form">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="text" name="name" placeholder="Name" required>
    <input type="email" name="email" placeholder="Email">
    <input type="text" name="phone" placeholder="Phone">
    <input type="text" name="source" placeholder="Source">
    <button type="submit">Add lead</button>
  </form>

  <table class="lead-table">
    <thead>
      <tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Created</th></tr>
    </thead>
    <tbody>
      <?php foreach ($leads as $lead): ?>
        <tr>
          <td><a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>"><?= Html::e($lead->name) ?></a></td>
          <td><?= Html::e($lead->email ?? '') ?></td>
          <td><?= Html::e($lead->phone ?? '') ?></td>
          <td><?= Html::e($lead->status) ?></td>
          <td><?= Html::e($lead->created_at) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</main>
</body>
</html>
