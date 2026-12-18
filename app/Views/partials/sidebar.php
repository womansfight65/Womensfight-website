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
      <button type="button" class="theme-toggle" id="wfThemeToggle">
        <span id="wfThemeToggleIcon">🌙</span>
        <span id="wfThemeToggleLabel">ডার্ক মোড</span>
      </button>
      <a href="/crm-saas/logout">Log out</a>
    </div>
  </aside>
  <main class="app-content">
    <script>
    (function () {
      var btn = document.getElementById('wfThemeToggle');
      var icon = document.getElementById('wfThemeToggleIcon');
      var label = document.getElementById('wfThemeToggleLabel');

      function current() {
        return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      }

      function render() {
        if (current() === 'dark') {
          icon.textContent = '☀️';
          label.textContent = 'লাইট মোড';
        } else {
          icon.textContent = '🌙';
          label.textContent = 'ডার্ক মোড';
        }
      }

      btn.addEventListener('click', function () {
        var next = current() === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem('wfCrmTheme', next); } catch (e) {}
        render();
      });

      render();
    })();
    </script>
