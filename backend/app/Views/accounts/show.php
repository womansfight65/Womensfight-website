<?php

use CrmSaas\Leads\LeadSources;
use SaasCore\Support\Html;

$title = $account->name;
$activeNav = 'accounts';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$sourceLabels = LeadSources::labels();

$jobTotalCollected = 0.0;
$jobTotalExpense = 0.0;
$jobTotalDue = 0.0;
foreach ($jobs as $job) {
    $jobTotalCollected += (float) $job->amount_collected;
    $jobTotalExpense += (float) $job->expense;
    if ($job->amount_total !== null) {
        $jobTotalDue += (float) $job->amount_total - (float) $job->amount_collected;
    }
}
?>
<div class="app-main">
  <p><a href="/crm-saas/accounts">&larr; কাস্টমার তালিকায় ফিরে যাও</a></p>
  <h1><?= Html::e($account->name) ?></h1>
  <p>
    <?= Html::e($account->industry ?? '') ?>
    <?= $account->website ? ' · ' . Html::e($account->website) : '' ?>
    <?= $account->phone ? ' · ' . Html::e($account->phone) : '' ?>
  </p>
  <p>
    <a href="/crm-saas/accounts/edit?id=<?= (int) $account->id ?>" class="btn-link">এডিট করো</a>
  </p>

  <div class="stat-grid">
    <div class="stat-card accent-green">
      <div class="stat-value">৳<?= number_format($jobTotalCollected, 2) ?></div>
      <div class="stat-label">মোট আদায়</div>
    </div>
    <div class="stat-card accent-brown">
      <div class="stat-value">৳<?= number_format($jobTotalExpense, 2) ?></div>
      <div class="stat-label">মোট ব্যয়</div>
    </div>
    <div class="stat-card accent-red">
      <div class="stat-value">৳<?= number_format($jobTotalDue, 2) ?></div>
      <div class="stat-label">মোট বাকেয়া</div>
    </div>
  </div>

  <h2>লিড</h2>
  <table class="lead-table">
    <thead>
      <tr><th>নাম</th><th>ইমেইল</th><th>মোবাইল</th><th>উৎস</th><th>Status</th></tr>
    </thead>
    <tbody>
      <?php foreach ($leads as $lead): ?>
        <tr>
          <td><a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>"><?= Html::e($lead->name) ?></a></td>
          <td><?= Html::e($lead->email ?? '') ?></td>
          <td><?= Html::e($lead->phone ?? '') ?></td>
          <td><?= Html::e($lead->source ? ($sourceLabels[$lead->source] ?? $lead->source) : '') ?></td>
          <td><?= Html::e($lead->status) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$leads): ?>
        <tr><td colspan="5">এই কাস্টমারের ক্ষেত্রে কোনো লিড নেই।</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <h2>কাজ</h2>
  <table class="lead-table">
    <thead>
      <tr><th>কাজের ধরন</th><th>মোট</th><th>আদায়</th><th>ব্যয়</th><th>বাকেয়া</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($jobs as $job): ?>
        <tr>
          <td><?= Html::e($job->job_type ?? '') ?></td>
          <td><?= $job->amount_total !== null ? '৳' . number_format((float) $job->amount_total, 2) : '—' ?></td>
          <td>৳<?= number_format((float) $job->amount_collected, 2) ?></td>
          <td>৳<?= number_format((float) $job->expense, 2) ?></td>
          <td><?= $job->amount_total !== null ? '৳' . number_format((float) $job->amount_total - (float) $job->amount_collected, 2) : '—' ?></td>
          <td><a href="/crm-saas/jobs/edit?id=<?= (int) $job->id ?>" class="btn-link">এডিট</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$jobs): ?>
        <tr><td colspan="6">এই কাস্টমারের ক্ষেত্রে কোনো কাজ নেই।</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
