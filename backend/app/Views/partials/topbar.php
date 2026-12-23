<?php
/** @var string|null $title set by the calling view before layout-head.php */
$wfCrumb = isset($title) && $title !== '' ? $title : 'WF-Lead CRM';
?>
<div class="app-topbar">
  <div class="app-topbar-crumbs">
    <span class="app-topbar-crumb-root">WF-Lead CRM</span>
    <span class="app-topbar-sep">/</span>
    <span class="app-topbar-crumb-current"><?= \SaasCore\Support\Html::e($wfCrumb) ?></span>
  </div>
</div>
