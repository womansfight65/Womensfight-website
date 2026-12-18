<?php

use SaasCore\Support\Html;

$title = 'Overview';
$activeNav = 'overview';
require __DIR__ . '/partials/layout-head.php';
require __DIR__ . '/partials/sidebar.php';

$period = $period ?? 'all';
$periodLabels = ['all' => 'সব সময়', 'week' => 'গত ৭ দিন', 'month' => 'গত ৩০ দিন'];
?>
<div class="app-main">
  <h1><?= Html::e($workspace->name) ?></h1>

  <div class="period-tabs">
    <a href="/crm-saas/overview?period=all" class="<?= $period === 'all' ? 'active' : '' ?>">সব সময়</a>
    <a href="/crm-saas/overview?period=week" class="<?= $period === 'week' ? 'active' : '' ?>">গত ৭ দিন</a>
    <a href="/crm-saas/overview?period=month" class="<?= $period === 'month' ? 'active' : '' ?>">গত ৩০ দিন</a>
  </div>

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

  <h2 class="section-title">উৎস অনুযায়ী (<?= Html::e($periodLabels[$period]) ?>)</h2>
  <div class="overview-chart-row">
    <div class="stat-grid overview-stat-col">
      <?php foreach ($sourceCounts as $slug => $count): ?>
        <div class="stat-card accent-green">
          <div class="stat-value"><?= (int) $count ?></div>
          <div class="stat-label"><?= Html::e($sourceLabels[$slug]) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="overview-chart-box">
      <canvas id="sourcePieChart"></canvas>
    </div>
  </div>

  <h2 class="section-title">
    কাজের ধরন অনুযায়ী (<?= Html::e($periodLabels[$period]) ?>)
    <a href="/crm-saas/jobs" class="section-link">বিস্তারিত দেখো →</a>
  </h2>
  <div class="overview-chart-row">
    <div class="stat-grid overview-stat-col">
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
    <div class="overview-chart-box">
      <canvas id="jobsColumnChart"></canvas>
    </div>
  </div>
  <?php if ($jobSummary->unpricedCount > 0): ?>
    <p class="muted-note">
      <?= (int) $jobSummary->unpricedCount ?> টি কাজে চুক্তির টাকা দেওয়া নেই — সেগুলোর প্রফিট ও বাকেয়া এই হিসাবে ধরা হয়নি।
    </p>
  <?php endif; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('sourcePieChart'), {
  type: 'pie',
  data: {
    labels: <?= json_encode(array_values($sourceLabels)) ?>,
    datasets: [{
      data: <?= json_encode(array_values($sourceCounts)) ?>,
      backgroundColor: ['#2e7d32', '#1565c0', '#6a1b9a', '#ef6c00', '#8d1b3d'],
    }],
  },
  options: { responsive: true, plugins: { legend: { position: 'bottom' } } },
});

new Chart(document.getElementById('jobsColumnChart'), {
  type: 'bar',
  data: {
    labels: ['আয় (আদায়)', 'ব্যয়', 'প্রফিট', 'বাকেয়া'],
    datasets: [{
      label: 'টাকা (৳)',
      data: [
        <?= (float) $jobSummary->totalCollected ?>,
        <?= (float) $jobSummary->totalExpense ?>,
        <?= (float) $jobSummary->totalProfit ?>,
        <?= (float) $jobSummary->totalDue ?>
      ],
      backgroundColor: ['#2e7d32', '#8d5524', '#2e7d32', '#b42318'],
    }],
  },
  options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } },
});
</script>
<?php require __DIR__ . '/partials/layout-foot.php'; ?>
