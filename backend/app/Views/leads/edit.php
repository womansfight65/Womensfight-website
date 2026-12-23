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
  <p><a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>" class="btn-link">&larr; লিডে ফিরে যাও</a></p>

  <div class="dash-header">
    <div><h1>লিড এডিট করো</h1></div>
  </div>

  <div class="panel" style="max-width: 820px;">
    <form method="post" action="/crm-saas/leads/update">
      <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
      <input type="hidden" name="id" value="<?= (int) $lead->id ?>">
      <?php require __DIR__ . '/_form-fields.php'; ?>
      <div style="margin-top:16px;">
        <button type="submit">সংরক্ষণ করো</button>
      </div>
    </form>
  </div>

  <div class="panel" style="max-width: 820px;">
    <div class="panel-header"><h2 class="panel-title">বিপজ্জনক অঞ্চল</h2></div>
    <form method="post" action="/crm-saas/leads/delete" onsubmit="return confirm('এই লিডটি মুছে ফেলতে চাও? এটা আর ফিরিয়ে আনা যাবে না।');">
      <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
      <input type="hidden" name="id" value="<?= (int) $lead->id ?>">
      <button type="submit" class="btn-danger">লিড ডিলিট করো</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
