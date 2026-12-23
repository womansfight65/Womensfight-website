<?php

use CrmSaas\Team\Roles;
use SaasCore\Support\Html;

$title = 'টিম';
$activeNav = 'team';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$roleLabels = Roles::labels();
$errorMessages = [
    'empty_email' => 'ইমেইল লিখুন।',
    'no_such_user' => 'এই ইমেইল দিয়ে কোনো ইউজার রেজিস্টার করা নেই। আগে তাকে সাইন আপ করতে বলুন।',
    'already_member' => 'এই ইউজার ইতিমধ্যে এই টিমে আছেন।',
    'cannot_change_owner' => 'মালিকের রোল পরিবর্তন করা যাবে না।',
    'cannot_remove_owner' => 'মালিককে টিম থেকে সরানো যাবে না।',
];
$teamError = $_GET['team_error'] ?? '';
?>
<div class="app-main">
  <div class="dash-header">
    <div>
      <h1>টিম</h1>
      <p>আপনার ওয়ার্কস্পেসে কে কে আছেন এবং তাদের রোল (মালিক/অ্যাডমিন/ম্যানেজার/কর্মচারী) পরিচালনা করুন। শুধু মালিক ও অ্যাডমিন এই পেজ দেখতে ও পরিবর্তন করতে পারেন।</p>
    </div>
  </div>

  <?php if ($teamError !== '' && isset($errorMessages[$teamError])): ?>
    <div class="panel" style="border-color: var(--crm-error); background: var(--crm-error-soft, #fef2f2);">
      <p style="margin:0; color: var(--crm-error);"><?= Html::e($errorMessages[$teamError]) ?></p>
    </div>
  <?php endif; ?>

  <div class="panel">
    <div class="panel-header"><h2 class="panel-title">টিম মেম্বার যোগ করো</h2></div>
    <p class="muted-note" style="margin-top:0;">যাকে যোগ করতে চান তার আগে থেকেই একটি অ্যাকাউন্ট (ইমেইল দিয়ে রেজিস্টার করা) থাকতে হবে — নতুন ইমেইলে auto-invite পাঠানোর ব্যবস্থা এখনো নেই।</p>
    <form method="post" action="/crm-saas/team/add" class="new-lead-form">
      <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
      <input type="email" name="email" placeholder="ইউজারের ইমেইল" required>
      <select name="role">
        <?php foreach (Roles::assignable() as $slug): ?>
          <option value="<?= Html::e($slug) ?>" <?= $slug === Roles::EMPLOYEE ? 'selected' : '' ?>><?= Html::e($roleLabels[$slug]) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit">যোগ করো</button>
    </form>
  </div>

  <div class="panel">
    <div class="panel-header"><h2 class="panel-title">বর্তমান টিম মেম্বার</h2></div>
    <table class="lead-table">
      <thead>
        <tr><th>নাম</th><th>ইমেইল</th><th>রোল</th><th>যোগ হয়েছে</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($members as $member): ?>
          <?php $memberRole = Roles::normalize($member->role); ?>
          <?php $initial = mb_strtoupper(mb_substr($member->name !== '' ? $member->name : '?', 0, 1)); ?>
          <tr>
            <td>
              <span class="name-with-avatar">
                <span class="avatar-initial sm"><?= Html::e($initial) ?></span>
                <span><?= Html::e($member->name) ?></span>
              </span>
            </td>
            <td><?= Html::e($member->email) ?></td>
            <td>
              <?php if ($memberRole === Roles::OWNER): ?>
                <span class="status-badge status-won"><?= Html::e($roleLabels[Roles::OWNER]) ?></span>
              <?php else: ?>
                <form method="post" action="/crm-saas/team/role" style="display:inline-flex; gap:6px; align-items:center;">
                  <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                  <input type="hidden" name="user_id" value="<?= (int) $member->id ?>">
                  <select name="role" onchange="this.form.submit()">
                    <?php foreach (Roles::assignable() as $slug): ?>
                      <option value="<?= Html::e($slug) ?>" <?= $slug === $memberRole ? 'selected' : '' ?>><?= Html::e($roleLabels[$slug]) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              <?php endif; ?>
            </td>
            <td><?= Html::e($member->created_at) ?></td>
            <td>
              <?php if ($memberRole !== Roles::OWNER): ?>
                <form method="post" action="/crm-saas/team/remove" onsubmit="return confirm('এই মেম্বারকে টিম থেকে সরাতে চান?');">
                  <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                  <input type="hidden" name="user_id" value="<?= (int) $member->id ?>">
                  <button type="submit" class="btn-link" style="color: var(--crm-error);">সরাও</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$members): ?>
          <tr><td colspan="5" class="muted-note" style="text-align:center; padding:28px 0;">কোনো টিম মেম্বার নেই।</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
