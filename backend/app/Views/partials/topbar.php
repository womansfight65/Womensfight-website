<?php
/** @var string|null $title set by the calling view before layout-head.php */
/** @var object|null $workspace set by the controller before requiring sidebar.php, if resolved yet */
$wfCrumb = isset($title) && $title !== '' ? $title : 'WF-Lead CRM';
$wfBusinessName = (isset($workspace) && !empty($workspace->name)) ? $workspace->name : 'WF-Lead CRM';
?>
<div class="app-topbar">
  <div class="app-topbar-crumbs">
    <span class="app-topbar-crumb-root"><?= \SaasCore\Support\Html::e($wfBusinessName) ?></span>
    <span class="app-topbar-sep">/</span>
    <span class="app-topbar-crumb-current"><?= \SaasCore\Support\Html::e($wfCrumb) ?></span>
  </div>
</div>
