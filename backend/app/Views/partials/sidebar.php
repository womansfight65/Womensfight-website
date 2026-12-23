<?php
/** @var string $activeNav set by the calling view: overview|tasks|leads|jobs|accounts|reports|team */
$activeNav = $activeNav ?? '';
/** @var string $currentRole normalized owner/admin/manager/employee role, set by the controller */
/** @var object|null $workspace set by the controller, used only to read disabled_modules here */
$currentRole = \CrmSaas\Team\Roles::normalize($currentRole ?? null);
$canViewFinancials = \CrmSaas\Team\Roles::can($currentRole, 'view_financials');
$canManageTeam = \CrmSaas\Team\Roles::can($currentRole, 'manage_team');
$canManageSettings = \CrmSaas\Team\Roles::can($currentRole, 'manage_settings');
$jobsModuleOn = \CrmSaas\Workspaces\Modules::isEnabled($workspace ?? null, \CrmSaas\Workspaces\Modules::JOBS);
$reportsModuleOn = \CrmSaas\Workspaces\Modules::isEnabled($workspace ?? null, \CrmSaas\Workspaces\Modules::REPORTS);

/** Minimal inline line-icon set (Lucide-style), stroke="currentColor" so it inherits nav link color. */
function wfIcon(string $name): string
{
    $paths = [
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>',
        'check-square' => '<path d="M9 11.5 11 13.5 15.5 9"/><rect x="3" y="3" width="18" height="18" rx="2.5"/>',
        'file-text' => '<path d="M14 2.5H7a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 2.5V8h5"/><path d="M8.5 13h7M8.5 16.5h7"/>',
        'briefcase' => '<rect x="2.5" y="7" width="19" height="13" rx="2"/><path d="M8 7V5.5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2V7"/>',
        'users' => '<path d="M17 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 5 18.5V20"/><circle cx="9.5" cy="8" r="3.5"/><path d="M19 20v-1.5a3.5 3.5 0 0 0-2.3-3.3"/><path d="M14.7 4.2A3.5 3.5 0 0 1 16 11"/>',
        'bar-chart' => '<path d="M5 20V11M12 20V4M19 20v-7"/><path d="M3 20h18"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'log-out' => '<path d="M9 20H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h3"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'chevrons-left' => '<path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/>',
        'chevrons-right' => '<path d="m13 17 5-5-5-5"/><path d="m6 17 5-5-5-5"/>',
        'moon' => '<path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M2.5 12h2M19.5 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"/>',
        'circle' => '<circle cx="12" cy="12" r="8.5"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'truck' => '<path d="M2.5 7h11v9h-11z"/><path d="M13.5 11h3.5l3 3v2h-6.5"/><circle cx="6.5" cy="18.5" r="1.6"/><circle cx="16.5" cy="18.5" r="1.6"/>',
        'refresh-cw' => '<path d="M4 12a8 8 0 0 1 14-5.3L20 9"/><path d="M20 4v5h-5"/><path d="M20 12a8 8 0 0 1-14 5.3L4 15"/><path d="M4 20v-5h5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="8.5"/><path d="m8.5 12.3 2.3 2.3 4.7-5"/>',
        'phone' => '<path d="M5 3.5h3l1.5 4-2 1.5a11 11 0 0 0 5 5l1.5-2 4 1.5v3a1.5 1.5 0 0 1-1.6 1.5A16.5 16.5 0 0 1 3.5 5.1 1.5 1.5 0 0 1 5 3.5Z"/>',
        'message-circle' => '<path d="M21 11.5a8.5 8.5 0 1 1-3.8-7.1L21 3.5l-1 4.2c.65 1.14 1 2.43 1 3.8Z"/>',
        'send' => '<path d="m3 11 18-8-8 18-2.5-7.5L3 11Z"/>',
        'calendar' => '<rect x="3" y="4.5" width="18" height="16" rx="2"/><path d="M8 3v3M16 3v3M3 9.5h18"/>',
        'flag' => '<path d="M5 3v18"/><path d="M5 4h11l-2 4 2 4H5"/>',
        'more-horizontal' => '<circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.3-4.3"/>',
        'list' => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="M4.5 6h.01M4.5 12h.01M4.5 18h.01"/>',
        'layout-grid' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="13" y="13" width="8" height="8" rx="1.5"/>',
        'x' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'shield' => '<path d="M12 3 4.5 5.5V11c0 5 3.2 8.5 7.5 10 4.3-1.5 7.5-5 7.5-10V5.5Z"/><path d="m8.8 12 2.3 2.3 4.1-4.6"/>',
    ];
    $inner = $paths[$name] ?? '';
    return '<svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</svg>';
}
?>
<div class="app-shell" id="wfAppShell">
  <aside class="app-sidebar" id="wfSidebar">
    <div class="app-sidebar-brand">
      <span class="app-sidebar-brand-mark">WF</span>
      <span class="app-sidebar-brand-text">WF-Lead CRM</span>
    </div>
    <nav class="app-sidebar-nav">
      <a href="/crm-saas/overview" class="<?= $activeNav === 'overview' ? 'active' : '' ?>" data-label="Overview"><?= wfIcon('home') ?><span class="nav-label">Overview</span></a>

      <div class="sidebar-group">
        <div class="app-sidebar-section">প্রতিদিনের কাজ</div>
        <a href="/crm-saas/tasks" class="<?= $activeNav === 'tasks' ? 'active' : '' ?>" data-label="Todo List"><?= wfIcon('check-square') ?><span class="nav-label">Todo List</span></a>
      </div>

      <div class="sidebar-group">
        <div class="app-sidebar-section">লিড/কাষ্টমার</div>
        <a href="/crm-saas/leads#add-lead-form" data-label="Lead যোগ করুন"><?= wfIcon('plus') ?><span class="nav-label">Lead যোগ করুন</span></a>
        <a href="/crm-saas/leads" class="<?= $activeNav === 'leads' ? 'active' : '' ?>" data-label="অর্ডার / লিড"><?= wfIcon('file-text') ?><span class="nav-label">অর্ডার / লিড</span></a>
        <a href="/crm-saas/accounts" class="<?= $activeNav === 'accounts' ? 'active' : '' ?>" data-label="কাস্টমার তালিকা"><?= wfIcon('users') ?><span class="nav-label">কাস্টমার তালিকা</span></a>
        <?php if ($canViewFinancials && $jobsModuleOn): ?>
          <a href="/crm-saas/jobs" class="<?= $activeNav === 'jobs' ? 'active' : '' ?>" data-label="কাজের হিসাব"><?= wfIcon('briefcase') ?><span class="nav-label">কাজের হিসাব</span></a>
        <?php endif; ?>
      </div>

      <?php if ($reportsModuleOn): ?>
        <div class="sidebar-group">
          <div class="app-sidebar-section">রিপোর্ট</div>
          <a href="/crm-saas/reports" class="<?= $activeNav === 'reports' ? 'active' : '' ?>" data-label="রিপোর্ট"><?= wfIcon('bar-chart') ?><span class="nav-label">রিপোর্ট</span></a>
        </div>
      <?php endif; ?>

      <?php if ($canManageTeam || $canManageSettings): ?>
        <div class="sidebar-group">
          <div class="app-sidebar-section">সেটিংস</div>
          <?php if ($canManageSettings): ?>
            <a href="/crm-saas/settings" class="<?= $activeNav === 'settings' ? 'active' : '' ?>" data-label="বিজনেস সেটিংস"><?= wfIcon('briefcase') ?><span class="nav-label">বিজনেস সেটিংস</span></a>
          <?php endif; ?>
          <?php if ($canManageTeam): ?>
            <a href="/crm-saas/team" class="<?= $activeNav === 'team' ? 'active' : '' ?>" data-label="টিম"><?= wfIcon('shield') ?><span class="nav-label">টিম</span></a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </nav>
    <div class="app-sidebar-footer">
      <button type="button" class="theme-toggle" id="wfThemeToggle" data-label="ডার্ক মোড">
        <span id="wfThemeToggleIcon"><?= wfIcon('moon') ?></span>
        <span id="wfThemeToggleLabel" class="nav-label">ডার্ক মোড</span>
      </button>
      <button type="button" class="theme-toggle" id="wfSidebarCollapseBtn" data-label="সংকুচিত করো">
        <span id="wfCollapseIcon"><?= wfIcon('chevrons-left') ?></span>
        <span class="nav-label">সংকুচিত করো</span>
      </button>
      <a href="/crm-saas/logout" class="theme-toggle" data-label="Log out"><?= wfIcon('log-out') ?><span class="nav-label">Log out</span></a>
    </div>
  </aside>
  <main class="app-content">
    <script>
    (function () {
      var btn = document.getElementById('wfThemeToggle');
      var iconWrap = document.getElementById('wfThemeToggleIcon');
      var label = document.getElementById('wfThemeToggleLabel');
      var icons = { moon: <?= json_encode(wfIcon('moon')) ?>, sun: <?= json_encode(wfIcon('sun')) ?> };

      function current() {
        return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      }

      function render() {
        if (current() === 'dark') {
          iconWrap.innerHTML = icons.sun;
          label.textContent = 'লাইট মোড';
        } else {
          iconWrap.innerHTML = icons.moon;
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

      var shell = document.getElementById('wfAppShell');
      var collapseBtn = document.getElementById('wfSidebarCollapseBtn');
      var collapseIcon = document.getElementById('wfCollapseIcon');
      var chevrons = { left: <?= json_encode(wfIcon('chevrons-left')) ?>, right: <?= json_encode(wfIcon('chevrons-right')) ?> };

      function renderCollapse() {
        if (shell.classList.contains('is-collapsed')) {
          collapseIcon.innerHTML = chevrons.right;
        } else {
          collapseIcon.innerHTML = chevrons.left;
        }
      }

      try {
        if (localStorage.getItem('wfSidebarCollapsed') === '1') {
          shell.classList.add('is-collapsed');
        }
      } catch (e) {}
      renderCollapse();

      collapseBtn.addEventListener('click', function () {
        shell.classList.toggle('is-collapsed');
        try { localStorage.setItem('wfSidebarCollapsed', shell.classList.contains('is-collapsed') ? '1' : '0'); } catch (e) {}
        renderCollapse();
      });
    })();
    </script>
    <?php require __DIR__ . '/topbar.php'; ?>
