<?php

use SaasCore\Support\Html;

$title = 'কাস্টমার';
$activeNav = 'accounts';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';
?>
<div class="app-main">
  <div class="dash-header">
    <div>
      <h1>কাস্টমার</h1>
      <p>যেসব লিড কাস্টমারে রূপান্তর হয়েছে, বা যাদের সরাসরি কাস্টমার হিসেবে যোগ করা হয়েছে।</p>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><h2 class="panel-title">নতুন কাস্টমার যোগ করো</h2></div>
    <form method="post" action="/crm-saas/accounts/create" class="new-lead-form">
      <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
      <input type="text" name="name" placeholder="কাস্টমারের নাম" required>
      <input type="text" name="industry" placeholder="ব্যবসার ধরন">
      <input type="text" name="website" placeholder="ওয়েবসাইট">
      <input type="text" name="phone" placeholder="মোবাইল নম্বর">
      <button type="submit">কাস্টমার যোগ করো</button>
    </form>
  </div>

  <div class="panel">
    <table class="lead-table">
      <thead>
        <tr><th>নাম</th><th>ব্যবসার ধরন</th><th>ওয়েবসাইট</th><th>মোবাইল</th><th>যোগ হয়েছে</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($accounts as $account): ?>
          <?php $initial = mb_strtoupper(mb_substr($account->name !== '' ? $account->name : '?', 0, 1)); ?>
          <tr>
            <td>
              <a href="/crm-saas/accounts/show?id=<?= (int) $account->id ?>" class="name-with-avatar" style="text-decoration:none; color:inherit;">
                <span class="avatar-initial"><?= Html::e($initial) ?></span>
                <span><?= Html::e($account->name) ?></span>
              </a>
            </td>
            <td><?= Html::e($account->industry ?? '') ?></td>
            <td><?= Html::e($account->website ?? '') ?></td>
            <td><?= Html::e($account->phone ?? '') ?></td>
            <td><?= Html::e($account->created_at) ?></td>
            <td><a href="/crm-saas/accounts/edit?id=<?= (int) $account->id ?>" class="btn-link">এডিট</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$accounts): ?>
          <tr><td colspan="6" class="muted-note" style="text-align:center; padding:28px 0;">এখনো কোনো কাস্টমার নেই।</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
