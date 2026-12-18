<?php

use SaasCore\Support\Html;

$title = 'Overview';
$activeNav = 'overview';
require __DIR__ . '/partials/layout-head.php';
require __DIR__ . '/partials/sidebar.php';

$period = $period ?? 'all';
$periodLabels = [
    'all' => 'লাইফটাইম',
    'week' => 'সাপ্তাহিক',
    'month' => 'মাসিক',
    'year' => 'বাৎসরিক',
];

$sourceTotal = array_sum($sourceCounts);
$jobHasData = $jobSummary->jobCount > 0;
?>
<div class="app-main">
  <h1><?= Html::e($workspace->name) ?></h1>

  <div class="period-tabs">
    <?php foreach ($periodLabels as $key => $label): ?>
      <a href="/crm-saas/overview?period=<?= Html::e($key) ?>" class="<?= $period === $key ? 'active' : '' ?>"><?= Html::e($label) ?></a>
    <?php endforeach; ?>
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
  <div class="stat-grid">
    <?php foreach ($sourceCounts as $slug => $count): ?>
      <div class="stat-card accent-green">
        <div class="stat-value"><?= (int) $count ?></div>
        <div class="stat-label"><?= Html::e($sourceLabels[$slug]) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="overview-chart-box">
    <?php if ($sourceTotal > 0): ?>
      <canvas id="sourcePieChart"></canvas>
    <?php else: ?>
      <p class="muted-note overview-empty-state">এখনো কোনো লিড নেই — লিড যোগ করলে এখানে উৎস অনুযায়ী চার্ট দেখা যাবে।</p>
    <?php endif; ?>
  </div>

  <h2 class="section-title">
    কাজের ধরন অনুযায়ী (<?= Html::e($periodLabels[$period]) ?>)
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
  <div class="overview-chart-box">
    <?php if ($jobHasData): ?>
      <canvas id="jobsCurveChart"></canvas>
    <?php else: ?>
      <p class="muted-note overview-empty-state">এখনো কোনো কাজ যোগ করা হয়নি — কাজ যোগ করলে এখানে আয়/ব্যয়/প্রফিট/বাকেয়ার চার্ট দেখা যাবে।</p>
    <?php endif; ?>
  </div>
  <?php if ($jobSummary->unpricedCount > 0): ?>
    <p class="muted-note">
      <?= (int) $jobSummary->unpricedCount ?> টি কাজে চুক্তির টাকা দেওয়া নেই — সেগুলোর প্রফিট ও বাকেয়া এই হিসাবে ধরা হয়নি।
    </p>
  <?php endif; ?>
</div>

<script src="/crm-saas/assets/vendor/chart.umd.js"></script>
<script>
(function () {
  var style = getComputedStyle(document.documentElement);
  var textColor = style.getPropertyValue('--crm-text').trim() || '#1f1f1f';
  var gridColor = style.getPropertyValue('--crm-border').trim() || '#e3ddd8';

  Chart.defaults.color = textColor;
  Chart.defaults.borderColor = gridColor;
  Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", sans-serif';

  var sourcePieEl = document.getElementById('sourcePieChart');
  if (sourcePieEl) {
    new Chart(sourcePieEl, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_values($sourceLabels)) ?>,
        datasets: [{
          data: <?= json_encode(array_values($sourceCounts)) ?>,
          backgroundColor: ['#2e7d32', '#1565c0', '#6a1b9a', '#ef6c00', '#c2185b'],
          borderColor: style.getPropertyValue('--crm-card-bg').trim() || '#fff',
          borderWidth: 2,
        }],
      },
      options: {
        responsive: true,
        cutout: '55%',
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } } },
      },
    });
  }

  var jobsCurveEl = document.getElementById('jobsCurveChart');
  if (jobsCurveEl) {
    var jobValues = [
      <?= (float) $jobSummary->totalCollected ?>,
      <?= (float) $jobSummary->totalExpense ?>,
      <?= (float) $jobSummary->totalProfit ?>,
      <?= (float) $jobSummary->totalDue ?>
    ];
    var jobMax = Math.max.apply(null, jobValues);

    new Chart(jobsCurveEl, {
      type: 'line',
      data: {
        labels: ['আয় (আদায়)', 'ব্যয়', 'প্রফিট', 'বাকেয়া'],
        datasets: [{
          label: 'টাকা (৳)',
          data: jobValues,
          borderColor: '#7a1538',
          backgroundColor: 'rgba(122, 21, 56, 0.15)',
          pointBackgroundColor: '#7a1538',
          pointRadius: 5,
          pointHoverRadius: 7,
          tension: 0.4,
          fill: true,
        }],
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: {
            beginAtZero: true,
            suggestedMax: jobMax * 1.2,
            grid: { color: gridColor },
            ticks: { color: textColor },
          },
          x: { grid: { display: false }, ticks: { color: textColor } },
        },
      },
    });
  }
})();
</script>
<?php require __DIR__ . '/partials/layout-foot.php'; ?>
