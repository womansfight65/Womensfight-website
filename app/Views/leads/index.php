<?php

use CrmSaas\Leads\LeadSources;
use SaasCore\Support\Html;

$title = 'Leads';
$activeNav = 'leads';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$accountNames = [];
foreach ($accounts as $account) {
    $accountNames[(int) $account->id] = $account->name;
}
$sourceLabels = LeadSources::labels();
?>
<div class="app-main">
  <h1>Leads</h1>

  <form method="post" action="/crm-saas/leads/create" class="new-lead-form">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="text" name="name" placeholder="Name" required>
    <input type="email" name="email" placeholder="Email">
    <input type="text" name="phone" placeholder="Phone">
    <select name="source">
      <option value="">উৎস বেছে নাও</option>
      <?php foreach ($sourceLabels as $slug => $label): ?>
        <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="account_id">
      <option value="">No account</option>
      <?php foreach ($accounts as $account): ?>
        <option value="<?= (int) $account->id ?>"><?= Html::e($account->name) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit">Add lead</button>
  </form>

  <table class="lead-table">
    <thead>
      <tr><th>Name</th><th>Account</th><th>Email</th><th>Phone</th><th>Source</th><th>Status</th><th>Created</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($leads as $lead): ?>
        <tr>
          <td><a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>"><?= Html::e($lead->name) ?></a></td>
          <td><?= Html::e($accountNames[(int) ($lead->account_id ?? 0)] ?? '') ?></td>
          <td><?= Html::e($lead->email ?? '') ?></td>
          <td><?= Html::e($lead->phone ?? '') ?></td>
          <td><?= Html::e($lead->source ? ($sourceLabels[$lead->source] ?? $lead->source) : '') ?></td>
          <td><?= Html::e($lead->status) ?></td>
          <td><?= Html::e($lead->created_at) ?></td>
          <td><a href="/crm-saas/leads/edit?id=<?= (int) $lead->id ?>" class="btn-link">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$leads): ?>
        <tr><td colspan="8">No leads yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
