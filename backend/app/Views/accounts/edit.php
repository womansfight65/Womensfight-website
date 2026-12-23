<?php

use SaasCore\Support\Html;

$title = 'অ্যাকাউন্ট এডিট করো';
$activeNav = 'accounts';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';
?>
<div class="app-main">
  <p><a href="/crm-saas/accounts/show?id=<?= (int) $account->id ?>">&larr; অ্যাকাউন্টে ফিরে যাও</a></p>
  <h1>অ্যাকাউন্ট এডিট করো</h1>

  <form method="post" action="/crm-saas/accounts/update">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= (int) $account->id ?>">
    <label>Name<input type="text" name="name" value="<?= Html::e($account->name) ?>" required></label>
    <label>Industry<input type="text" name="industry" value="<?= Html::e($account->industry ?? '') ?>"></label>
    <label>Website<input type="text" name="website" value="<?= Html::e($account->website ?? '') ?>"></label>
    <label>Phone<input type="text" name="phone" value="<?= Html::e($account->phone ?? '') ?>"></label>
    <button type="submit">সংরক্ষণ করো</button>
  </form>

  <form method="post" action="/crm-saas/accounts/delete" onsubmit="return confirm('এই অ্যাকাউন্টটি মুছে ফেলতে চাও? এটা আর ফিরিয়ে আনা যাবে না।');" style="margin-top: 16px;">
    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= (int) $account->id ?>">
    <button type="submit" class="btn-danger">অ্যাকাউন্ট ডিলিট করো</button>
  </form>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
