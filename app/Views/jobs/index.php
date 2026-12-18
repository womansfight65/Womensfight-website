<?php

use SaasCore\Support\Html;

$title = 'Jobs';
$activeNav = 'jobs';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';
?>
<div class="app-main">
  <h1>কাজের হিসাব</h1>

  <div class="period-tabs">
    <a href="/crm-saas/jobs?period=all" class="<?= $period === 'all' ? 'active' : '' ?>">সব সময়</a>
    <a href="/crm-saas/jobs?period=week" class="<?= $period === 'week' ? 'active' : '' ?>">গত ৭ দিন</a>
    <a href="/crm-saas/jobs?period=month" class="<?= $period === 'month' ? 'active' : '' ?>">গত ৩০ দিন</a>
  </div>

  <div class="stat-grid">
    <div class="stat-card accent-green">
      <div class="stat-value">৳<?= number_format($summary->totalCollected, 2) ?></div>
      <div class="stat-label">মোট আয় (আদায়)</div>
    </div>
    <div class="stat-card accent-brown">
      <div class="stat-value">৳<?= number_format($summary->totalExpense, 2) ?></div>
      <div class="stat-label">মোট ব্যয়</div>
    </div>
    <div class="stat-card accent-green">
      <div class="stat-value">৳<?= number_format($summary->totalProfit, 2) ?></div>
      <div class="stat-label">মোট প্রফিট</div>
    </div>
    <div class="stat-card accent-red">
      <div class="stat-value">৳<?= number_format($summary->totalDue, 2) ?></div>
      <div class="stat-label">মোট বাকেয়া</div>
    </div>
  </div>

  <?php if ($summary->unpricedCount > 0): ?>
    <p class="muted-note">
      <?= (int) $summary->unpricedCount ?> টি কাজে চুক্তির টাকা দেওয়া নেই — সেগুলোর প্রফিট ও বাকেয়া এই হিসাবে ধরা হয়নি।
    </p>
  <?php endif; ?>

  <h2>নতুন কাজ যোগ করো</h2>
  <form method="post" action="/crm-saas/jobs/create" class="new-lead-form">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="text" name="job_type" placeholder="কাজের ধরন">
    <select name="lead_id">
      <option value="">লিড (ঐচ্ছিক)</option>
      <?php foreach ($leadOptions as $lead): ?>
        <option value="<?= (int) $lead->id ?>"><?= Html::e($lead->name) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="account_id">
      <option value="">অ্যাকাউন্ট (ঐচ্ছিক)</option>
      <?php foreach ($accountOptions as $account): ?>
        <option value="<?= (int) $account->id ?>"><?= Html::e($account->name) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="number" step="0.01" name="amount_total" placeholder="চুক্তির মোট টাকা (ঐচ্ছিক)">
    <input type="number" step="0.01" name="amount_collected" placeholder="আদায়কৃত টাকা" value="0">
    <input type="number" step="0.01" name="expense" placeholder="ব্যয়" value="0">
    <button type="submit">যোগ করো</button>
  </form>

  <table class="lead-table">
    <thead>
      <tr><th>কাজের ধরন</th><th>মোট</th><th>আদায়</th><th>ব্যয়</th><th>বাকেয়া</th><th>তারিখ</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($jobs as $job): ?>
        <tr>
          <td><?= Html::e($job->job_type ?? '') ?></td>
          <td><?= $job->amount_total !== null ? '৳' . number_format((float) $job->amount_total, 2) : '—' ?></td>
          <td>৳<?= number_format((float) $job->amount_collected, 2) ?></td>
          <td>৳<?= number_format((float) $job->expense, 2) ?></td>
          <td><?= $job->amount_total !== null ? '৳' . number_format((float) $job->amount_total - (float) $job->amount_collected, 2) : '—' ?></td>
          <td><?= Html::e($job->created_at) ?></td>
          <td><a href="/crm-saas/jobs/edit?id=<?= (int) $job->id ?>" class="btn-link">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$jobs): ?>
        <tr><td colspan="7">এই সময়ে কোনো কাজ নেই।</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
