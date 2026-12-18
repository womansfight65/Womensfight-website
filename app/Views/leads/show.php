<?php

use CrmSaas\Leads\LeadSources;
use SaasCore\Support\Html;

$title = $lead->name !== '' ? $lead->name : 'Lead';
$activeNav = 'leads';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';
?>
<div class="app-main">
  <p><a href="/crm-saas/leads">&larr; Back to leads</a></p>
  <h1><?= Html::e($lead->name !== '' ? $lead->name : '(নাম নেই)') ?></h1>
  <p>
    <?= $lead->phone ? 'মোবাইল: ' . Html::e($lead->phone) : '' ?>
    <?= $lead->address ? ' · ঠিকানা: ' . Html::e($lead->address) : '' ?>
    <?= $lead->email ? ' · ' . Html::e($lead->email) : '' ?>
    <?= $lead->source ? ' · উৎস: ' . Html::e(LeadSources::label($lead->source)) : '' ?>
  </p>
  <p>
    <?= $lead->product_name ? 'প্রোডাক্ট: ' . Html::e($lead->product_name) : '' ?>
    <?= $lead->order_date ? ' · অর্ডারের তারিখ: ' . Html::e($lead->order_date) : '' ?>
    <?= $lead->delivery_date ? ' · ডেলিভারির তারিখ: ' . Html::e($lead->delivery_date) : '' ?>
    <?= $lead->next_follow_up_at ? ' · পরবর্তী ফলোআপ: ' . Html::e($lead->next_follow_up_at) : '' ?>
  </p>
  <p><a href="/crm-saas/leads/edit?id=<?= (int) $lead->id ?>" class="btn-link">এডিট করো</a></p>

  <form method="post" action="/crm-saas/leads/activity" class="lead-activity-form">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="hidden" name="lead_id" value="<?= (int) $lead->id ?>">
    <label>Status
      <select name="status">
        <?php foreach (['new', 'contacted', 'qualified', 'won', 'lost'] as $status): ?>
          <option value="<?= Html::e($status) ?>" <?= $status === $lead->status ? 'selected' : '' ?>><?= Html::e($status) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>পরবর্তী ফলোআপ তারিখ
      <input type="date" name="next_follow_up_at" value="<?= $lead->next_follow_up_at ? Html::e(substr($lead->next_follow_up_at, 0, 10)) : '' ?>">
    </label>
    <label>Note<textarea name="note" rows="3"></textarea></label>
    <button type="submit">Save</button>
  </form>

  <h2>Activity</h2>
  <ul class="activity-list">
    <?php foreach ($activities as $activity): ?>
      <li><?= Html::e($activity->created_at) ?> — <?= Html::e($activity->note) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
