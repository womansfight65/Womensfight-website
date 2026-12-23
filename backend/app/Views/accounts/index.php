<?php

use SaasCore\Support\Html;

$title = 'Accounts';
$activeNav = 'accounts';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';
?>
<div class="app-main">
  <h1>Accounts</h1>
  <p>Companies or organizations your leads and customers belong to.</p>

  <form method="post" action="/crm-saas/accounts/create" class="new-lead-form">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="text" name="name" placeholder="Account name" required>
    <input type="text" name="industry" placeholder="Industry">
    <input type="text" name="website" placeholder="Website">
    <input type="text" name="phone" placeholder="Phone">
    <button type="submit">Add account</button>
  </form>

  <table class="lead-table">
    <thead>
      <tr><th>Name</th><th>Industry</th><th>Website</th><th>Phone</th><th>Created</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($accounts as $account): ?>
        <tr>
          <td><a href="/crm-saas/accounts/show?id=<?= (int) $account->id ?>"><?= Html::e($account->name) ?></a></td>
          <td><?= Html::e($account->industry ?? '') ?></td>
          <td><?= Html::e($account->website ?? '') ?></td>
          <td><?= Html::e($account->phone ?? '') ?></td>
          <td><?= Html::e($account->created_at) ?></td>
          <td><a href="/crm-saas/accounts/edit?id=<?= (int) $account->id ?>" class="btn-link">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$accounts): ?>
        <tr><td colspan="6">No accounts yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
