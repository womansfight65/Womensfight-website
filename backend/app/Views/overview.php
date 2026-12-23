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
$jobHasData = $jobSummary->jobCount > 0 && (
    $jobSummary->totalCollected > 0
    || $jobSummary->totalExpense > 0
    || $jobSummary->totalProfit != 0
    || $jobSummary->totalDue != 0
);

function wfRelativeTime(string $datetime): string
{
    $diff = (new DateTimeImmutable())->getTimestamp() - (new DateTimeImmutable($datetime))->getTimestamp();
    if ($diff < 60) {
        return 'এইমাত্র';
    }
    if ($diff < 3600) {
        return (int) floor($diff / 60) . ' মিনিট আগে';
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . ' ঘণ্টা আগে';
    }
    return (int) floor($diff / 86400) . ' দিন আগে';
}
?>
<div class="app-main">
  <div class="dash-header">
    <div>
      <h1><?= Html::e($workspace->name) ?></h1>
      <p>লিড, কাজ, আর যা নজরে রাখা দরকার — সব এক জায়গায়।</p>
    </div>
    <div class="dash-header-actions">
      <div class="period-tabs">
        <?php foreach ($periodLabels as $key => $label): ?>
          <a href="/crm-saas/overview?period=<?= Html::e($key) ?>" class="<?= $period === $key ? 'active' : '' ?>"><?= Html::e($label) ?></a>
        <?php endforeach; ?>
      </div>
      <a href="/crm-saas/jobs" class="btn-accent">সব কাজ দেখো →</a>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-label">💰 মোট আয়</div>
      <div class="stat-value">৳<?= number_format($jobSummary->totalCollected, 2) ?></div>
      <div class="stat-sub">আদায় হওয়া টাকা, এই সময়ে</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">📦 কাজ</div>
      <div class="stat-value"><?= (int) $jobSummary->jobCount ?></div>
      <div class="stat-sub">এই সময়ে যোগ হওয়া কাজ</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">📊 গড় কাজের মূল্য</div>
      <div class="stat-value">৳<?= number_format($averageOrderValue, 2) ?></div>
      <div class="stat-sub">প্রতি কাজে গড় আদায়</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">🧑‍💼 নতুন কাস্টমার</div>
      <div class="stat-value"><?= (int) $newAccounts ?></div>
      <div class="stat-sub">নতুন কাস্টমার যোগ হয়েছে</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">⏰ ফলোআপ বাকি</div>
      <div class="stat-value"><?= (int) $followUpsOverdue ?></div>
      <div class="stat-sub">সময় পার হওয়া ফলোআপ</div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header">
      <div>
        <p class="panel-title">কাজের ধরন অনুযায়ী (<?= Html::e($periodLabels[$period]) ?>)</p>
      </div>
      <a href="/crm-saas/jobs" class="section-link">বিস্তারিত দেখো →</a>
    </div>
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
    <?php if ($jobHasData): ?>
      <canvas id="jobsCurveChart" height="90"></canvas>
    <?php elseif ($jobSummary->jobCount > 0): ?>
      <p class="muted-note overview-empty-state">এই কাজগুলোতে এখনো টাকার হিসাব (আয়/ব্যয়) যোগ করা হয়নি — যোগ করলে এখানে চার্ট দেখা যাবে।</p>
    <?php else: ?>
      <p class="muted-note overview-empty-state">এখনো কোনো কাজ যোগ করা হয়নি — কাজ যোগ করলে এখানে আয়/ব্যয়/প্রফিট/বাকেয়ার চার্ট দেখা যাবে।</p>
    <?php endif; ?>
    <?php if ($jobSummary->unpricedCount > 0): ?>
      <p class="muted-note">
        <?= (int) $jobSummary->unpricedCount ?> টি কাজে চুক্তির টাকা দেওয়া নেই — সেগুলোর প্রফিট ও বাকেয়া এই হিসাবে ধরা হয়নি।
      </p>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div class="panel-header">
      <div>
        <p class="panel-title">দৈনিক আয়</p>
        <p class="panel-subtitle">প্রতিদিন যে টাকা এলো, আর যত কাজ যোগ হলো</p>
      </div>
      <div class="chart-toggle">
        <button type="button" id="revenueToggleBtn" class="active">আয়</button>
        <button type="button" id="ordersToggleBtn">কাজ</button>
      </div>
    </div>
    <canvas id="revenueChart" height="90"></canvas>
  </div>

  <div class="panel">
    <div class="panel-header">
      <div>
        <p class="panel-title">উৎস অনুযায়ী (<?= Html::e($periodLabels[$period]) ?>)</p>
        <p class="panel-subtitle">প্রতিটা উৎস থেকে কত লিড এসেছে</p>
      </div>
    </div>
    <?php if ($sourceTotal > 0): ?>
      <div class="donut-layout">
        <div class="donut-canvas-wrap">
          <canvas id="sourcePieChart"></canvas>
          <div class="donut-center">
            <div class="donut-center-value"><?= (int) $sourceTotal ?></div>
            <div class="donut-center-label">মোট লিড</div>
          </div>
        </div>
        <ul class="donut-legend">
          <?php
          $sourceColors = ['#2e7d32', '#1565c0', '#6a1b9a', '#ef6c00', '#c2185b'];
          $colorIndex = 0;
          foreach ($sourceCounts as $slug => $count):
              $pct = $sourceTotal > 0 ? round($count / $sourceTotal * 100) : 0;
          ?>
            <li>
              <span class="dot" style="background: <?= Html::e($sourceColors[$colorIndex % count($sourceColors)]) ?>"></span>
              <span class="donut-legend-label"><?= Html::e($sourceLabels[$slug]) ?></span>
              <span class="donut-legend-amount"><?= $pct ?>%</span>
            </li>
          <?php $colorIndex++; endforeach; ?>
        </ul>
        <ul class="service-bars">
          <?php
          $sortedSources = $sourceCounts;
          arsort($sortedSources);
          foreach ($sortedSources as $slug => $count):
              $pct = $sourceTotal > 0 ? round($count / $sourceTotal * 100) : 0;
          ?>
            <li>
              <div class="service-bar-top">
                <span><?= Html::e($sourceLabels[$slug]) ?></span>
                <span><?= $pct ?>% · <?= (int) $count ?></span>
              </div>
              <div class="service-bar-track"><div class="service-bar-fill" style="width: <?= $pct ?>%"></div></div>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php else: ?>
      <p class="muted-note overview-empty-state">এখনো কোনো লিড নেই — লিড যোগ করলে এখানে উৎস অনুযায়ী চার্ট দেখা যাবে।</p>
    <?php endif; ?>
  </div>

  <div class="panel-row-2">
    <div class="panel">
      <div class="panel-header"><p class="panel-title">মনোযোগ দরকার</p></div>
      <ul class="decision-list">
        <li>
          <a href="/crm-saas/leads">
            <span class="decision-icon">📅</span>
            <span class="decision-text">
              <span class="decision-title"><?= (int) $followUpsToday ?> টা আজকের ফলোআপ</span><br>
              <span class="decision-sub">আজকেই যোগাযোগ করার কথা</span>
            </span>
            <span class="decision-arrow">→</span>
          </a>
        </li>
        <li>
          <a href="/crm-saas/leads">
            <span class="decision-icon">⏰</span>
            <span class="decision-text">
              <span class="decision-title"><?= (int) $followUpsOverdue ?> টা সময় পার হওয়া ফলোআপ</span><br>
              <span class="decision-sub">নির্ধারিত তারিখ পেরিয়ে গেছে</span>
            </span>
            <span class="decision-arrow">→</span>
          </a>
        </li>
        <li>
          <a href="/crm-saas/leads">
            <span class="decision-icon">🆕</span>
            <span class="decision-text">
              <span class="decision-title"><?= (int) $newStatusCount ?> টা নতুন লিড</span><br>
              <span class="decision-sub">এখনো যোগাযোগ করা হয়নি</span>
            </span>
            <span class="decision-arrow">→</span>
          </a>
        </li>
        <li>
          <a href="/crm-saas/jobs">
            <span class="decision-icon">💸</span>
            <span class="decision-text">
              <span class="decision-title"><?= (int) $jobSummary->unpricedCount ?> টা কাজে মূল্য নির্ধারণ বাকি</span><br>
              <span class="decision-sub">চুক্তির টাকা এখনো ঠিক হয়নি</span>
            </span>
            <span class="decision-arrow">→</span>
          </a>
        </li>
      </ul>
    </div>

    <div class="panel">
      <div class="panel-header"><p class="panel-title">মেয়াদ পার হওয়া ফলোআপ</p></div>
      <?php if ($overdueLeads): ?>
        <ul class="decision-list">
          <?php foreach ($overdueLeads as $lead):
              $daysOver = (int) floor(((new DateTimeImmutable())->getTimestamp() - (new DateTimeImmutable($lead->next_follow_up_at))->getTimestamp()) / 86400);
          ?>
            <li>
              <a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>">
                <span class="decision-icon">⚠️</span>
                <span class="decision-text">
                  <span class="decision-title"><?= Html::e($lead->name !== '' ? $lead->name : '(নাম নেই)') ?></span><br>
                  <span class="decision-sub"><?= $daysOver ?> দিন পার হয়েছে</span>
                </span>
                <span class="decision-arrow">→</span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted-note overview-empty-state">কোনো ফলোআপের মেয়াদ পার হয়নি।</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><p class="panel-title">সাম্প্রতিক কার্যক্রম</p></div>
    <?php if ($recentActivities): ?>
      <ul class="activity-feed">
        <?php foreach ($recentActivities as $activity): ?>
          <li>
            <span class="activity-dot"></span>
            <span style="flex: 1;">
              <strong><?= Html::e($activity->lead_name) ?></strong> — <?= Html::e($activity->note) ?>
            </span>
            <span class="activity-time"><?= Html::e(wfRelativeTime($activity->created_at)) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="muted-note overview-empty-state">এখনো কোনো কার্যক্রম নেই।</p>
    <?php endif; ?>
  </div>
</div>

<script src="/crm-saas/assets/vendor/chart.umd.js"></script>
<script>
(function () {
  var style = getComputedStyle(document.documentElement);
  var textColor = style.getPropertyValue('--crm-text').trim() || '#1f1f1f';
  var gridColor = style.getPropertyValue('--crm-border').trim() || '#e3ddd8';
  var accentColor = style.getPropertyValue('--crm-accent').trim() || '#ff5a1f';
  var cardBg = style.getPropertyValue('--crm-card-bg').trim() || '#fff';

  Chart.defaults.color = textColor;
  Chart.defaults.borderColor = gridColor;
  Chart.defaults.font.family = '"Hind Siliguri", system-ui, -apple-system, "Segoe UI", sans-serif';

  var revenueEl = document.getElementById('revenueChart');
  if (revenueEl) {
    var revenueLabels = <?= json_encode($revenueLabels) ?>;
    var revenueSeries = <?= json_encode($revenueSeries) ?>;
    var ordersSeries = <?= json_encode($ordersSeries) ?>;

    var revenueChart = new Chart(revenueEl, {
      type: 'bar',
      data: {
        labels: revenueLabels,
        datasets: [{
          label: 'আয় (৳)',
          data: revenueSeries,
          backgroundColor: accentColor,
          borderRadius: 4,
          maxBarThickness: 28,
        }],
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor } },
          x: { grid: { display: false }, ticks: { color: textColor, maxRotation: 0, autoSkip: true } },
        },
      },
    });

    var revenueBtn = document.getElementById('revenueToggleBtn');
    var ordersBtn = document.getElementById('ordersToggleBtn');
    revenueBtn.addEventListener('click', function () {
      revenueChart.data.datasets[0].data = revenueSeries;
      revenueChart.data.datasets[0].label = 'আয় (৳)';
      revenueChart.update();
      revenueBtn.classList.add('active');
      ordersBtn.classList.remove('active');
    });
    ordersBtn.addEventListener('click', function () {
      revenueChart.data.datasets[0].data = ordersSeries;
      revenueChart.data.datasets[0].label = 'কাজের সংখ্যা';
      revenueChart.update();
      ordersBtn.classList.add('active');
      revenueBtn.classList.remove('active');
    });
  }

  var sourcePieEl = document.getElementById('sourcePieChart');
  if (sourcePieEl) {
    new Chart(sourcePieEl, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_values($sourceLabels)) ?>,
        datasets: [{
          data: <?= json_encode(array_values($sourceCounts)) ?>,
          backgroundColor: ['#2e7d32', '#1565c0', '#6a1b9a', '#ef6c00', '#c2185b'],
          borderColor: cardBg,
          borderWidth: 2,
        }],
      },
      options: {
        responsive: true,
        cutout: '68%',
        plugins: { legend: { display: false } },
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
