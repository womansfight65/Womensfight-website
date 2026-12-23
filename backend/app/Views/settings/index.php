<?php

use CrmSaas\Workspaces\Modules;
use SaasCore\Support\Html;

$title = 'বিজনেস সেটিংস';
$activeNav = 'settings';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$settingsErrors = [
    'empty_name' => 'ব্যবসার নাম ফাঁকা রাখা যাবে না।',
];
$settingsError = $_GET['settings_error'] ?? '';
$disabledModules = Modules::disabledList($workspace);
?>
<div class="app-main">
  <div class="dash-header">
    <div>
      <h1>বিজনেস সেটিংস</h1>
      <p>আপনার ব্যবসার তথ্য এবং কোন মডিউল চালু/বন্ধ থাকবে তা এখান থেকে নিয়ন্ত্রণ করুন।</p>
    </div>
  </div>

  <?php if ($settingsError !== '' && isset($settingsErrors[$settingsError])): ?>
    <div class="panel" style="border-color: var(--crm-error);">
      <p style="margin:0; color: var(--crm-error);"><?= Html::e($settingsErrors[$settingsError]) ?></p>
    </div>
  <?php endif; ?>

  <div class="panel">
    <div class="panel-header"><h2 class="panel-title">বিজনেস প্রোফাইল</h2></div>
    <form method="post" action="/crm-saas/settings/profile" class="form-grid">
      <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
      <label>ব্যবসার নাম <span class="required-mark">*</span>
        <input type="text" name="name" value="<?= Html::e($workspace->name) ?>" required>
      </label>
      <label>ব্যবসার ধরন
        <input type="text" name="business_category" value="<?= Html::e($workspace->business_category ?? '') ?>" placeholder="যেমন: Clothing, Digital Agency, Land Consultancy">
      </label>
      <label class="full-width">ঠিকানা
        <input type="text" name="address" value="<?= Html::e($workspace->address ?? '') ?>">
      </label>
      <label>ফোন নম্বর
        <input type="text" name="phone" value="<?= Html::e($workspace->phone ?? '') ?>">
      </label>
      <label>ইমেইল
        <input type="email" name="email" value="<?= Html::e($workspace->email ?? '') ?>">
      </label>
      <label>ওয়েবসাইট
        <input type="text" name="website" value="<?= Html::e($workspace->website ?? '') ?>">
      </label>
      <label>লোগো URL
        <input type="text" name="logo_url" value="<?= Html::e($workspace->logo_url ?? '') ?>" placeholder="https://...">
      </label>
      <div class="full-width">
        <button type="submit" class="btn-primary">সংরক্ষণ করো</button>
      </div>
    </form>
  </div>

  <div class="panel">
    <div class="panel-header"><h2 class="panel-title">মডিউল ম্যানেজার</h2></div>
    <p class="muted-note" style="margin-top:0;">যে মডিউল দরকার নেই, সেটা বন্ধ করে দিন — সাইডবার থেকে লিংক সরে যাবে এবং সংশ্লিষ্ট পেজে সরাসরি গেলেও তা বন্ধ থাকবে। বন্ধ করলে পুরনো কোনো ডেটা মুছে যাবে না।</p>
    <form method="post" action="/crm-saas/settings/modules">
      <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
      <?php foreach (Modules::optional() as $slug => $label): ?>
        <label style="display:flex; align-items:center; gap:10px; margin-bottom:12px;">
          <input type="checkbox" name="enabled_modules[]" value="<?= Html::e($slug) ?>" <?= in_array($slug, $disabledModules, true) ? '' : 'checked' ?>>
          <span><?= Html::e($label) ?></span>
        </label>
      <?php endforeach; ?>
      <button type="submit" class="btn-primary">মডিউল সংরক্ষণ করো</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
