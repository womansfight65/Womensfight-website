<?php

use SaasCore\Support\Html;

$title = 'কাস্টমার এডিট করো';
$activeNav = 'accounts';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';
?>
<div class="app-main">
  <p><a href="/crm-saas/accounts/show?id=<?= (int) $account->id ?>">&larr; কাস্টমারে ফিরে যাও</a></p>
  <h1>কাস্টমার এডিট করো</h1>

  <form method="post" action="/crm-saas/accounts/update">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= (int) $account->id ?>">
    <label>Name<input type="text" name="name" value="<?= Html::e($account->name) ?>" required></label>
    <label>Industry<input type="text" name="industry" value="<?= Html::e($account->industry ?? '') ?>"></label>
    <label>Website<input type="text" name="website" value="<?= Html::e($account->website ?? '') ?>"></label>
    <label>Phone<input type="text" name="phone" value="<?= Html::e($account->phone ?? '') ?>"></label>
    <button type="submit">সংরক্ষণ করো</button>
  </form>

  <?php if (\CrmSaas\Team\Roles::can($currentRole, 'delete_records')): ?>
    <form method="post" action="/crm-saas/accounts/delete" onsubmit="return confirm('এই কাস্টমারটি মুছে ফেলতে চাও? এটা আর ফিরিয়ে আনা যাবে না।');" style="margin-top: 16px;">
      <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
      <input type="hidden" name="id" value="<?= (int) $account->id ?>">
      <button type="submit" class="btn-danger">কাস্টমার ডিলিট করো</button>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
