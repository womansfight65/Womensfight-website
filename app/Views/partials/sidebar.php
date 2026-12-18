<?php
/** @var string $activeNav set by the calling view: overview|leads|accounts|reports */
$activeNav = $activeNav ?? '';
?>
<div class="app-shell">
  <aside class="app-sidebar">
    <div class="app-sidebar-brand">WF-Lead CRM</div>
    <nav class="app-sidebar-nav">
      <a href="/crm-saas/overview" class="<?= $activeNav === 'overview' ? 'active' : '' ?>">Overview</a>
      <a href="/crm-saas/leads" class="<?= $activeNav === 'leads' ? 'active' : '' ?>">Leads</a>
      <a href="/crm-saas/accounts" class="<?= $activeNav === 'accounts' ? 'active' : '' ?>">Accounts</a>
      <a href="/crm-saas/jobs" class="<?= $activeNav === 'jobs' ? 'active' : '' ?>">Jobs</a>
      <a href="/crm-saas/reports" class="<?= $activeNav === 'reports' ? 'active' : '' ?>">Reports</a>
    </nav>
    <div class="app-sidebar-footer">
      <a href="/crm-saas/logout">Log out</a>
    </div>
  </aside>
  <main class="app-content">
