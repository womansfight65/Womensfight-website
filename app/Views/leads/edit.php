<?php

use CrmSaas\Leads\LeadSources;
use SaasCore\Support\Html;

$title = 'লিড এডিট করো';
$activeNav = 'leads';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$sourceLabels = LeadSources::labels();
?>
<div class="app-main">
  <p><a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>">&larr; লিডে ফিরে যাও</a></p>
  <h1>লিড এডিট করো</h1>

  <form method="post" action="/crm-saas/leads/update">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= (int) $lead->id ?>">
    <label>নাম<input type="text" name="name" value="<?= Html::e($lead->name) ?>"></label>
    <label>মোবাইল নম্বর<input type="text" name="phone" value="<?= Html::e($lead->phone ?? '') ?>"></label>
    <label>ঠিকানা<input type="text" name="address" value="<?= Html::e($lead->address ?? '') ?>"></label>
    <label>উৎস
      <select name="source">
        <option value="">উৎস বেছে নাও</option>
        <?php foreach ($sourceLabels as $slug => $label): ?>
          <option value="<?= Html::e($slug) ?>" <?= $lead->source === $slug ? 'selected' : '' ?>><?= Html::e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>কোন প্রোডাক্ট নিবে<input type="text" name="product_name" value="<?= Html::e($lead->product_name ?? '') ?>"></label>
    <label>অর্ডারের তারিখ<input type="date" name="order_date" value="<?= Html::e($lead->order_date ?? '') ?>"></label>
    <label>ডেলিভারির তারিখ<input type="date" name="delivery_date" value="<?= Html::e($lead->delivery_date ?? '') ?>"></label>
    <label>Email<input type="email" name="email" value="<?= Html::e($lead->email ?? '') ?>"></label>
    <label>Account
      <select name="account_id">
        <option value="">No account</option>
        <?php foreach ($accounts as $account): ?>
          <option value="<?= (int) $account->id ?>" <?= (int) ($lead->account_id ?? 0) === (int) $account->id ? 'selected' : '' ?>><?= Html::e($account->name) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button type="submit">সংরক্ষণ করো</button>
  </form>

  <form method="post" action="/crm-saas/leads/delete" onsubmit="return confirm('এই লিডটি মুছে ফেলতে চাও? এটা আর ফিরিয়ে আনা যাবে না।');" style="margin-top: 16px;">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= (int) $lead->id ?>">
    <button type="submit" class="btn-danger">লিড ডিলিট করো</button>
  </form>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
