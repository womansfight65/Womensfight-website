<?php

use CrmSaas\Leads\LeadSources;
use SaasCore\Support\Html;

$title = 'ক্লাইন্ট অর্ডার';
$activeNav = 'leads';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$accountNames = [];
foreach ($accounts as $account) {
    $accountNames[(int) $account->id] = $account->name;
}
$sourceLabels = LeadSources::labels();
$totalLeads = count($leads);

$statusLabels = [
    'new' => 'নতুন',
    'contacted' => 'যোগাযোগ হয়েছে',
    'qualified' => 'সম্ভাবনাময়',
    'won' => 'সম্পন্ন',
    'lost' => 'বাতিল',
];

$totalOrders = array_sum($statusCounts);
$runningOrders = ($statusCounts['contacted'] ?? 0) + ($statusCounts['qualified'] ?? 0);
$completedOrders = $statusCounts['won'] ?? 0;
$pendingOrders = $statusCounts['new'] ?? 0;
?>
<div class="app-main">
  <div class="dash-header">
    <div>
      <h1>ক্লাইন্ট অর্ডার</h1>
      <p>আপনার সব লিড ও অর্ডারের সম্পূর্ণ তালিকা, এক জায়গা থেকে পরিচালনা করুন।</p>
    </div>
    <div class="dash-header-actions">
      <button type="button" class="btn-primary" id="wfOpenLeadDrawer">+ নতুন অর্ডার</button>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-label">📋 মোট অর্ডার</div>
      <div class="stat-value"><?= (int) $totalOrders ?></div>
    </div>
    <div class="stat-card accent-amber">
      <div class="stat-label">⏳ চলমান অর্ডার</div>
      <div class="stat-value"><?= (int) $runningOrders ?></div>
    </div>
    <div class="stat-card accent-green">
      <div class="stat-label">✅ সম্পন্ন অর্ডার</div>
      <div class="stat-value"><?= (int) $completedOrders ?></div>
    </div>
    <div class="stat-card accent-brown">
      <div class="stat-label">🕑 অপেক্ষমাণ অর্ডার</div>
      <div class="stat-value"><?= (int) $pendingOrders ?></div>
    </div>
  </div>

  <div class="panel">
    <div class="table-toolbar">
      <input type="search" id="wfLeadSearch" placeholder="নাম বা মোবাইল নম্বর দিয়ে খুঁজুন">
      <select id="wfLeadStatusFilter">
        <option value="">সব স্ট্যাটাস</option>
        <?php foreach ($statusLabels as $slug => $label): ?>
          <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="wfLeadSourceFilter">
        <option value="">সব উৎস</option>
        <?php foreach ($sourceLabels as $slug => $label): ?>
          <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="button" class="btn-ghost" id="wfLeadClearFilters">ফিল্টার মুছো</button>
    </div>

    <table class="lead-table" id="wfLeadTable">
      <thead>
        <tr>
          <th>ক্রমিক</th><th>নাম</th><th>মোবাইল</th><th>প্রোডাক্ট</th><th>উৎস</th>
          <th>অর্ডারের তারিখ</th><th>ডেলিভারির তারিখ</th><th>স্ট্যাটাস</th><th>কাস্টমার</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($leads as $index => $lead): ?>
          <?php
            $initial = mb_strtoupper(mb_substr($lead->name !== '' ? $lead->name : '?', 0, 1));
            $statusSlug = $lead->status ?? 'new';
          ?>
          <tr data-name="<?= Html::e(mb_strtolower($lead->name)) ?>" data-phone="<?= Html::e($lead->phone ?? '') ?>" data-status="<?= Html::e($statusSlug) ?>" data-source="<?= Html::e($lead->source ?? '') ?>">
            <td><?= $totalLeads - $index ?></td>
            <td>
              <a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>" class="name-with-avatar" style="text-decoration:none; color:inherit;">
                <span class="avatar-initial"><?= Html::e($initial) ?></span>
                <span><?= Html::e($lead->name) ?></span>
              </a>
            </td>
            <td><?= Html::e($lead->phone ?? '') ?></td>
            <td><?= Html::e($lead->product_name ?? '') ?></td>
            <td><?= Html::e($lead->source ? ($sourceLabels[$lead->source] ?? $lead->source) : '') ?></td>
            <td><?= Html::e($lead->order_date ?? '') ?></td>
            <td><?= Html::e($lead->delivery_date ?? '') ?></td>
            <td><span class="status-badge status-<?= Html::e($statusSlug) ?>"><?= Html::e($statusLabels[$statusSlug] ?? $statusSlug) ?></span></td>
            <td>
              <?php if ($lead->account_id): ?>
                <a href="/crm-saas/accounts/show?id=<?= (int) $lead->account_id ?>" class="btn-link">কাস্টমার দেখো</a>
              <?php else: ?>
                <form method="post" action="/crm-saas/leads/convert" onsubmit="return confirm('এই লিডকে কাস্টমারে রূপান্তর করবে?');">
                  <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $lead->id ?>">
                  <button type="submit" class="btn-link" style="background: none; border: none; color: var(--crm-primary); cursor: pointer; padding: 0; font-size: 13px;">কাস্টমারে রূপান্তর করো</button>
                </form>
              <?php endif; ?>
            </td>
            <td>
              <div class="row-menu">
                <button type="button" class="row-menu-btn" data-row-menu-toggle>⋯</button>
                <div class="row-menu-list">
                  <a href="/crm-saas/leads/show?id=<?= (int) $lead->id ?>">বিস্তারিত দেখো</a>
                  <a href="/crm-saas/leads/edit?id=<?= (int) $lead->id ?>">এডিট করো</a>
                  <form method="post" action="/crm-saas/leads/delete" onsubmit="return confirm('এই লিডটি ডিলিট করবে?');">
                    <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $lead->id ?>">
                    <button type="submit" class="danger">ডিলিট করো</button>
                  </form>
                </div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$leads): ?>
          <tr><td colspan="10" class="muted-note" style="text-align:center; padding:28px 0;">এখনো কোনো লিড/অর্ডার নেই। &laquo;+ নতুন অর্ডার&raquo; চেপে প্রথমটি যোগ করুন।</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
    <div class="pagination" id="wfLeadPagination"></div>
  </div>
</div>

<div class="drawer-overlay" id="wfLeadDrawerOverlay">
  <div class="drawer-panel">
    <div class="drawer-header">
      <h2>নতুন অর্ডার / লিড</h2>
      <button type="button" class="drawer-close" id="wfCloseLeadDrawer">&times;</button>
    </div>
    <form method="post" action="/crm-saas/leads/create" id="add-lead-form" onsubmit="return wfSubmitLeadForm(this);">
      <div class="drawer-body">
        <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">

        <div class="drawer-section-title">কাস্টমারের তথ্য</div>
        <label>নাম<span class="required-mark">*</span>
          <input type="text" name="name" required placeholder="কাস্টমারের পূর্ণ নাম">
        </label>
        <label>মোবাইল নম্বর<span class="required-mark">*</span>
          <input type="tel" name="phone" required placeholder="01XXXXXXXXX">
        </label>
        <label>ইমেইল (ঐচ্ছিক)
          <input type="email" name="email" placeholder="example@mail.com">
        </label>
        <label>ঠিকানা
          <input type="text" name="address" placeholder="ঠিকানা লিখুন">
        </label>

        <div class="drawer-section-title">অর্ডারের তথ্য</div>
        <label>লিডের উৎস
          <select name="source">
            <option value="">উৎস বেছে নাও</option>
            <?php foreach ($sourceLabels as $slug => $label): ?>
              <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>প্রোডাক্ট / সার্ভিস
          <input type="text" name="product_name" placeholder="কোন প্রোডাক্ট/সার্ভিস নিবে">
        </label>
        <label>অর্ডারের তারিখ
          <input type="date" name="order_date">
        </label>
        <label>ডেলিভারির তারিখ
          <input type="date" name="delivery_date">
        </label>
        <label>সংশ্লিষ্ট অ্যাকাউন্ট (ঐচ্ছিক)
          <select name="account_id">
            <option value="">নির্বাচন করুন নাই</option>
            <?php foreach ($accounts as $account): ?>
              <option value="<?= (int) $account->id ?>"><?= Html::e($account->name) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="drawer-footer">
        <button type="button" class="btn-secondary" id="wfCancelLeadDrawer">বাতিল</button>
        <button type="submit" id="wfSaveLeadBtn">সংরক্ষণ করো</button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var overlay = document.getElementById('wfLeadDrawerOverlay');
  var openBtn = document.getElementById('wfOpenLeadDrawer');
  var closeBtn = document.getElementById('wfCloseLeadDrawer');
  var cancelBtn = document.getElementById('wfCancelLeadDrawer');

  function openDrawer() { overlay.classList.add('open'); }
  function closeDrawer() { overlay.classList.remove('open'); }

  if (openBtn) openBtn.addEventListener('click', openDrawer);
  if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
  if (cancelBtn) cancelBtn.addEventListener('click', closeDrawer);
  overlay.addEventListener('click', function (e) { if (e.target === overlay) closeDrawer(); });

  if (window.location.hash === '#add-lead-form') { openDrawer(); }

  window.wfSubmitLeadForm = function (form) {
    var btn = document.getElementById('wfSaveLeadBtn');
    btn.disabled = true;
    btn.textContent = 'সংরক্ষণ হচ্ছে...';
    return true;
  };

  var rowMenus = document.querySelectorAll('.row-menu');
  rowMenus.forEach(function (menu) {
    var btn = menu.querySelector('[data-row-menu-toggle]');
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var wasOpen = menu.classList.contains('open');
      rowMenus.forEach(function (m) { m.classList.remove('open'); });
      if (!wasOpen) menu.classList.add('open');
    });
  });
  document.addEventListener('click', function () {
    rowMenus.forEach(function (m) { m.classList.remove('open'); });
  });

  var searchInput = document.getElementById('wfLeadSearch');
  var statusFilter = document.getElementById('wfLeadStatusFilter');
  var sourceFilter = document.getElementById('wfLeadSourceFilter');
  var clearBtn = document.getElementById('wfLeadClearFilters');
  var table = document.getElementById('wfLeadTable');
  var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-name]'));
  var pageSize = 10;
  var currentPage = 1;
  var paginationEl = document.getElementById('wfLeadPagination');

  function filteredRows() {
    var q = (searchInput.value || '').trim().toLowerCase();
    var status = statusFilter.value;
    var source = sourceFilter.value;
    return rows.filter(function (row) {
      if (q && row.dataset.name.indexOf(q) === -1 && row.dataset.phone.indexOf(q) === -1) return false;
      if (status && row.dataset.status !== status) return false;
      if (source && row.dataset.source !== source) return false;
      return true;
    });
  }

  function render() {
    var visible = filteredRows();
    rows.forEach(function (row) { row.style.display = 'none'; });

    var totalPages = Math.max(1, Math.ceil(visible.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;

    var start = (currentPage - 1) * pageSize;
    visible.slice(start, start + pageSize).forEach(function (row) { row.style.display = ''; });

    paginationEl.innerHTML = '';
    if (totalPages > 1) {
      for (var p = 1; p <= totalPages; p++) {
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = String(p);
        if (p === currentPage) b.className = 'active';
        (function (page) {
          b.addEventListener('click', function () { currentPage = page; render(); });
        })(p);
        paginationEl.appendChild(b);
      }
    }
  }

  [searchInput, statusFilter, sourceFilter].forEach(function (el) {
    el.addEventListener('input', function () { currentPage = 1; render(); });
    el.addEventListener('change', function () { currentPage = 1; render(); });
  });

  clearBtn.addEventListener('click', function () {
    searchInput.value = '';
    statusFilter.value = '';
    sourceFilter.value = '';
    currentPage = 1;
    render();
  });

  render();
})();
</script>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
