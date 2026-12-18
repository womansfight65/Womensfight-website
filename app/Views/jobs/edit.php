<?php

use SaasCore\Support\Html;

$title = 'কাজ এডিট করো';
$activeNav = 'jobs';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';
?>
<div class="app-main">
  <p><a href="/crm-saas/jobs">&larr; কাজের তালিকায় ফিরে যাও</a></p>
  <h1>কাজ এডিট করো</h1>

  <form method="post" action="/crm-saas/jobs/update" class="new-lead-form">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= (int) $job->id ?>">
    <input type="text" name="job_type" placeholder="কাজের ধরন" value="<?= Html::e($job->job_type ?? '') ?>">
    <select name="lead_id">
      <option value="">লিড (ঐচ্ছিক)</option>
      <?php foreach ($leadOptions as $lead): ?>
        <option value="<?= (int) $lead->id ?>" <?= (int) ($job->lead_id ?? 0) === (int) $lead->id ? 'selected' : '' ?>><?= Html::e($lead->name) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="account_id">
      <option value="">অ্যাকাউন্ট (ঐচ্ছিক)</option>
      <?php foreach ($accountOptions as $account): ?>
        <option value="<?= (int) $account->id ?>" <?= (int) ($job->account_id ?? 0) === (int) $account->id ? 'selected' : '' ?>><?= Html::e($account->name) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="number" step="0.01" name="amount_total" placeholder="চুক্তির মোট টাকা (ঐচ্ছিক)" value="<?= $job->amount_total !== null ? Html::e((string) $job->amount_total) : '' ?>">
    <input type="number" step="0.01" name="amount_collected" placeholder="আদায়কৃত টাকা" value="<?= Html::e((string) $job->amount_collected) ?>">
    <input type="number" step="0.01" name="expense" placeholder="ব্যয়" value="<?= Html::e((string) $job->expense) ?>">
    <button type="submit">সংরক্ষণ করো</button>
  </form>

  <form method="post" action="/crm-saas/jobs/delete" onsubmit="return confirm('এই কাজটি মুছে ফেলতে চাও? এটা আর ফিরিয়ে আনা যাবে না।');" style="margin-top: 16px;">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= (int) $job->id ?>">
    <button type="submit" class="btn-danger">কাজ ডিলিট করো</button>
  </form>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
