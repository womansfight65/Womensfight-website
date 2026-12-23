<?php

use CrmSaas\Leads\LeadSources;
use SaasCore\Support\Html;

$title = 'ক্লাইন্ট অর্ডার';
$activeNav = 'leads';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$accountNames = [];
foreach ($accounts as $account) {
    $accountNames[(int) $account->id] = $account->name;
}
$sourceLabels = LeadSources::labels();
$totalLeads = count($leads);
?>
<div class="app-main">
  <h1>ক্লাইন্ট অর্ডার</h1>

  <form method="post" action="/crm-saas/leads/create" id="add-lead-form" class="new-lead-form">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="text" name="name" placeholder="নাম">
    <input type="text" name="phone" placeholder="মোবাইল নম্বর">
    <input type="text" name="address" placeholder="ঠিকানা">
    <select name="source">
      <option value="">উৎস বেছে নাও</option>
      <?php foreach ($sourceLabels as $slug => $label): ?>
        <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="product_name" placeholder="কোন প্রোডাক্ট নিবে">
    <label>অর্ডারের তারিখ<input type="date" name="order_date"></label>
    <label>ডেলিভারির তারিখ<input type="date" name="delivery_date"></label>
    <input type="email" name="email" placeholder="Email (ঐচ্ছিক)">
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
      <tr>
        <th>ক্রমিক</th><th>নাম</th><th>মোবাইল</th><th>ঠিকানা</th><th>প্রোডাক্ট</th><th>উৎস</th>
        <th>অর্ডারের তারিখ</th><th>ডেলিভারির তারিখ</th><th>Status</th><th>কাস্টমার</th><th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($leads as $index => $lead): ?>
        <tr>
          <td><?= $totalLeads - $index ?></td>
          <td><a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>"><?= Html::e($lead->name) ?></a></td>
          <td><?= Html::e($lead->phone ?? '') ?></td>
          <td><?= Html::e($lead->address ?? '') ?></td>
          <td><?= Html::e($lead->product_name ?? '') ?></td>
          <td><?= Html::e($lead->source ? ($sourceLabels[$lead->source] ?? $lead->source) : '') ?></td>
          <td><?= Html::e($lead->order_date ?? '') ?></td>
          <td><?= Html::e($lead->delivery_date ?? '') ?></td>
          <td><?= Html::e($lead->status) ?></td>
          <td>
            <?php if ($lead->account_id): ?>
              <a href="/crm-saas/accounts/show?id=<?= (int) $lead->account_id ?>" class="btn-link">কাস্টমার দেখো</a>
            <?php else: ?>
              <form method="post" action="/crm-saas/leads/convert" onsubmit="return confirm('এই লিডকে কাস্টমারে রূপান্তর করবে?');">
                <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                <input type="hidden" name="id" value="<?= (int) $lead->id ?>">
                <button type="submit" class="btn-link" style="background: none; border: none; color: var(--crm-primary); cursor: pointer; padding: 0; font-size: 13px;">কাস্টমারে রূপান্তর করো</button>
              </form>
            <?php endif; ?>
          </td>
          <td><a href="/crm-saas/leads/edit?id=<?= (int) $lead->id ?>" class="btn-link">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$leads): ?>
        <tr><td colspan="10">No leads yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
