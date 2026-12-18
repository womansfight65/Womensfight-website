<?php

use SaasCore\Support\Html;

$title = 'Overview';
$activeNav = 'overview';
require __DIR__ . '/partials/layout-head.php';
require __DIR__ . '/partials/sidebar.php';
?>
<div class="app-main">
  <h1><?= Html::e($workspace->name) ?></h1>

  <h2 class="section-title">লিডের সারাংশ</h2>
  <div class="stat-grid">
    <div class="stat-card accent-green">
      <div class="stat-value"><?= (int) $totalLeads ?></div>
      <div class="stat-label">মোট লিড</div>
    </div>
    <div class="stat-card accent-red">
      <div class="stat-value"><?= (int) $newThisMonth ?></div>
      <div class="stat-label">নতুন লিড (৩০ দিন)</div>
    </div>
    <div class="stat-card accent-green">
      <div class="stat-value"><?= (int) $newToday ?></div>
      <div class="stat-label">আজকের লিড</div>
    </div>
    <div class="stat-card accent-amber">
      <div class="stat-value"><?= (int) $followUpsToday ?></div>
      <div class="stat-label">আজকের ফলোআপ</div>
    </div>
    <div class="stat-card accent-red">
      <div class="stat-value"><?= (int) $followUpsOverdue ?></div>
      <div class="stat-label">সময় পার হওয়া ফলোআপ</div>
    </div>
  </div>

  <h2 class="section-title">উৎস অনুযায়ী</h2>
  <div class="stat-grid">
    <?php foreach ($sourceCounts as $slug => $count): ?>
      <div class="stat-card accent-green">
        <div class="stat-value"><?= (int) $count ?></div>
        <div class="stat-label"><?= Html::e($sourceLabels[$slug]) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <h2 class="section-title">
    কাজের ধরন অনুযায়ী
    <a href="/crm-saas/jobs" class="section-link">বিস্তারিত দেখো →</a>
  </h2>
  <div class="stat-grid">
    <div class="stat-card accent-green">
      <div class="stat-value">৳<?= number_format($jobSummary->totalCollected, 2) ?></div>
      <div class="stat-label">মোট আয় (আদায়)</div>
    </div>
    <div class="stat-card accent-brown">
      <div class="stat-value">৳<?= number_format($jobSummary->totalExpense, 2) ?></div>
      <div class="stat-label">মোট ব্যয়</div>
    </div>
    <div class="stat-card accent-green">
      <div class="stat-value">৳<?= number_format($jobSummary->totalProfit, 2) ?></div>
      <div class="stat-label">মোট প্রফিট</div>
    </div>
    <div class="stat-card accent-red">
      <div class="stat-value">৳<?= number_format($jobSummary->totalDue, 2) ?></div>
      <div class="stat-label">মোট বাকেয়া</div>
    </div>
  </div>
  <?php if ($jobSummary->unpricedCount > 0): ?>
    <p class="muted-note">
      <?= (int) $jobSummary->unpricedCount ?> টি কাজে চুক্তির টাকা দেওয়া নেই — সেগুলোর প্রফিট ও বাকেয়া এই হিসাবে ধরা হয়নি।
    </p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/layout-foot.php'; ?>
