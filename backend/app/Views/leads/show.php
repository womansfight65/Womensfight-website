<?php

use CrmSaas\Leads\LeadFormOptions;
use CrmSaas\Leads\LeadSources;
use SaasCore\Support\Html;

$title = $lead->name !== '' ? $lead->name : 'Lead';
$activeNav = 'leads';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$statusLabels = [
    'new' => 'নতুন',
    'contacted' => 'যোগাযোগ হয়েছে',
    'qualified' => 'সম্ভাবনাময়',
    'won' => 'সম্পন্ন',
    'lost' => 'বাতিল',
];
$statusSlug = $lead->status ?? 'new';
?>
<div class="app-main">
  <p><a href="/crm-saas/leads" class="btn-link">&larr; ক্লাইন্ট অর্ডারে ফিরে যাও</a></p>

  <div class="dash-header">
    <div>
      <h1><?= Html::e($lead->name !== '' ? $lead->name : '(নাম নেই)') ?></h1>
      <p>
        <?= $lead->phone ? 'মোবাইল: ' . Html::e($lead->phone) : '' ?>
        <?= $lead->address ? ' · ঠিকানা: ' . Html::e($lead->address) : '' ?>
        <?= $lead->email ? ' · ' . Html::e($lead->email) : '' ?>
        <?= $lead->source ? ' · উৎস: ' . Html::e(LeadSources::label($lead->source)) : '' ?>
      </p>
    </div>
    <div class="dash-header-actions">
      <span class="status-badge status-<?= Html::e($statusSlug) ?>"><?= Html::e($statusLabels[$statusSlug] ?? $statusSlug) ?></span>
      <?php if (!empty($lead->priority)): ?>
        <span class="priority-badge priority-<?= Html::e($lead->priority) ?>"><?= Html::e(LeadFormOptions::priorities()[$lead->priority] ?? $lead->priority) ?></span>
      <?php endif; ?>
      <a href="/crm-saas/leads/edit?id=<?= (int) $lead->id ?>" class="btn-primary">এডিট করো</a>
    </div>
  </div>

  <div class="panel">
    <p class="muted-note" style="margin:0 0 4px;">
      <?= $lead->company_name ? 'প্রতিষ্ঠান: ' . Html::e($lead->company_name) : '' ?>
      <?= $lead->alt_phone ? ' · বিকল্প নম্বর: ' . Html::e($lead->alt_phone) : '' ?>
      <?= $lead->product_name ? ' · প্রোডাক্ট: ' . Html::e($lead->product_name) : '' ?>
      <?= $lead->order_date ? ' · অর্ডারের তারিখ: ' . Html::e($lead->order_date) : '' ?>
      <?= $lead->delivery_date ? ' · ডেলিভারির তারিখ: ' . Html::e($lead->delivery_date) : '' ?>
      <?= $lead->next_follow_up_at ? ' · পরবর্তী ফলোআপ: ' . Html::e($lead->next_follow_up_at) : '' ?>
    </p>
    <?php if (!empty($lead->requirements)): ?>
      <p class="muted-note" style="margin:0 0 4px;">প্রয়োজনীয়তা: <?= Html::e($lead->requirements) ?></p>
    <?php endif; ?>
    <?php if (!empty($lead->notes)): ?>
      <p class="muted-note" style="margin:0 0 4px;">নোট: <?= Html::e($lead->notes) ?></p>
    <?php endif; ?>
    <?php if (!empty($lead->special_instructions)): ?>
      <p class="muted-note" style="margin:0;">বিশেষ নির্দেশনা: <?= Html::e($lead->special_instructions) ?></p>
    <?php endif; ?>
  </div>

  <?php if ($lead->product_price !== null): ?>
    <div class="panel">
      <div class="panel-header"><h2 class="panel-title">আর্থিক তথ্য</h2></div>
      <div class="stat-grid">
        <div class="stat-card">
          <div class="stat-label">মোট পরিমাণ</div>
          <div class="stat-value">৳<?= Html::e(number_format((float) $lead->total_amount, 2)) ?></div>
        </div>
        <div class="stat-card accent-green">
          <div class="stat-label">পরিশোধিত</div>
          <div class="stat-value">৳<?= Html::e(number_format((float) $lead->paid_amount, 2)) ?></div>
        </div>
        <div class="stat-card accent-red">
          <div class="stat-label">বাকি</div>
          <div class="stat-value">৳<?= Html::e(number_format((float) $lead->due_amount, 2)) ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">পেমেন্ট স্ট্যাটাস</div>
          <div class="stat-value" style="font-size:16px;"><?= Html::e(LeadFormOptions::paymentStatuses()[$lead->payment_status] ?? $lead->payment_status) ?></div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="panel">
    <div class="panel-header"><h2 class="panel-title">স্ট্যাটাস ও ফলোআপ আপডেট করো</h2></div>
    <form method="post" action="/crm-saas/leads/activity">
      <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
      <input type="hidden" name="lead_id" value="<?= (int) $lead->id ?>">
      <label>স্ট্যাটাস
        <select name="status">
          <?php foreach ($statusLabels as $slug => $label): ?>
            <option value="<?= Html::e($slug) ?>" <?= $slug === $statusSlug ? 'selected' : '' ?>><?= Html::e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>পরবর্তী ফলোআপ তারিখ
        <input type="date" name="next_follow_up_at" value="<?= $lead->next_follow_up_at ? Html::e(substr($lead->next_follow_up_at, 0, 10)) : '' ?>">
      </label>
      <label>নোট<textarea name="note" rows="3"></textarea></label>
      <button type="submit">সংরক্ষণ করো</button>
    </form>
  </div>

  <div class="panel">
    <div class="panel-header"><h2 class="panel-title">কার্যকলাপ</h2></div>
    <ul class="activity-feed">
      <?php foreach ($activities as $activity): ?>
        <li><span class="activity-dot"></span><span><?= Html::e($activity->created_at) ?> — <?= Html::e($activity->note) ?></span></li>
      <?php endforeach; ?>
      <?php if (!$activities): ?>
        <li class="muted-note">এখনো কোনো কার্যকলাপ নেই।</li>
      <?php endif; ?>
    </ul>
  </div>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
