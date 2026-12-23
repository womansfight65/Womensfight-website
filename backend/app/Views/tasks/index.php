<?php

use CrmSaas\Tasks\TaskRepository;
use SaasCore\Support\Html;

$title = 'Todo List';
$activeNav = 'tasks';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$statusKeys = array_keys(TaskRepository::STATUSES);

$columnIcons = [
    'awaiting' => 'circle',
    'in_progress' => 'clock',
    'delivered' => 'truck',
    'in_revision' => 'refresh-cw',
    'completed' => 'check-circle',
];

$channelIcons = [
    'call' => 'phone',
    'sms' => 'message-circle',
    'whatsapp' => 'message-circle',
    'messenger' => 'send',
    'other' => 'calendar',
];

$allTasks = [];
foreach ($tasksByStatus as $bucket) {
    foreach ($bucket as $t) {
        $allTasks[] = $t;
    }
}
$totalTasks = count($allTasks);
$awaitingCount = count($tasksByStatus['awaiting']);
$inProgressCount = count($tasksByStatus['in_progress']);
$completedCount = count($tasksByStatus['completed']);
$todayCount = 0;
foreach ($allTasks as $t) {
    if ($t->due_date === $today || ($t->follow_up_at && substr($t->follow_up_at, 0, 10) === $today)) {
        $todayCount++;
    }
}

function wfTaskWhatsappNumber(string $phone): string
{
    $digits = preg_replace('/\D/', '', $phone);
    if (str_starts_with($digits, '0')) {
        return '880' . substr($digits, 1);
    }
    return $digits;
}

/** @return array{0: string, 1: string} chip text, chip css class */
function wfTaskDueChip(?string $dueDate, string $today): array
{
    if ($dueDate === null) {
        return ['', ''];
    }
    if ($dueDate < $today) {
        $days = (new DateTimeImmutable($today))->diff(new DateTimeImmutable($dueDate))->days;
        return [$days . ' দিন পার হয়েছে', 'due-late'];
    }
    if ($dueDate === $today) {
        return ['আজকে', 'due-today'];
    }
    return [$dueDate, ''];
}

function wfTaskCustomerName(object $task): string
{
    return $task->lead_name ?? '';
}

function wfTaskCustomerPhone(object $task): string
{
    return $task->customer_phone ?? ($task->lead_phone ?? '');
}
?>
<div class="app-main">
  <div class="dash-header">
    <div>
      <h1 style="display:flex; align-items:center; gap:10px;"><?= wfIcon('check-square') ?> Todo List</h1>
      <p>প্রতিদিনের কাজ, ফলোআপ ও ডেলিভারি পরিচালনা করুন এক জায়গায়।</p>
    </div>
    <div class="dash-header-actions">
      <span class="muted-note" style="font-weight:600;"><?= wfIcon('calendar') ?> <?= Html::e((new DateTimeImmutable('today'))->format('d M, Y')) ?></span>
      <button type="button" class="btn-primary" id="wfOpenTaskDrawer">+ নতুন কাজ যুক্ত করুন</button>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card clickable" data-stat-filter="">
      <div class="stat-label">📋 মোট কাজ</div>
      <div class="stat-value"><?= (int) $totalTasks ?></div>
    </div>
    <div class="stat-card clickable accent-brown" data-stat-filter="status:awaiting">
      <div class="stat-label">🕑 অপেক্ষমাণ কাজ</div>
      <div class="stat-value"><?= (int) $awaitingCount ?></div>
    </div>
    <div class="stat-card clickable accent-amber" data-stat-filter="status:in_progress">
      <div class="stat-label">⏳ চলমান কাজ</div>
      <div class="stat-value"><?= (int) $inProgressCount ?></div>
    </div>
    <div class="stat-card clickable" data-stat-filter="due:today">
      <div class="stat-label">📅 আজকের কাজ</div>
      <div class="stat-value"><?= (int) $todayCount ?></div>
    </div>
    <div class="stat-card clickable accent-green" data-stat-filter="status:completed">
      <div class="stat-label">✅ সম্পন্ন কাজ</div>
      <div class="stat-value"><?= (int) $completedCount ?></div>
    </div>
  </div>

  <div class="table-toolbar">
    <input type="search" id="wfTaskSearch" placeholder="কাজের নাম, কাস্টমারের নাম বা মোবাইল নম্বর দিয়ে খুঁজুন">
    <input type="date" id="wfTaskDateFilter" title="তারিখ অনুযায়ী ফিল্টার">
    <select id="wfTaskStatusFilter">
      <option value="">সব স্ট্যাটাস</option>
      <?php foreach (TaskRepository::STATUSES as $slug => $label): ?>
        <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <select id="wfTaskPriorityFilter">
      <option value="">সব অগ্রাধিকার</option>
      <?php foreach (TaskRepository::PRIORITIES as $slug => $label): ?>
        <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <select id="wfTaskAssigneeFilter">
      <option value="">সব কর্মী</option>
      <?php foreach ($members as $member): ?>
        <option value="<?= (int) $member->id ?>"><?= Html::e($member->name) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="button" class="btn-ghost" id="wfTaskResetFilters">ফিল্টার মুছো</button>
    <div class="chart-toggle" style="margin-left:auto;">
      <button type="button" class="active" data-task-view="kanban"><?= wfIcon('layout-grid') ?> Kanban</button>
      <button type="button" data-task-view="list"><?= wfIcon('list') ?> List</button>
    </div>
  </div>

  <div class="kanban-board" id="wfTaskKanban">
    <?php foreach ($statusKeys as $statusIndex => $statusKey): ?>
      <div class="kanban-col status-<?= Html::e($statusKey) ?>" data-column="<?= Html::e($statusKey) ?>">
        <div class="kanban-col-header">
          <span class="kanban-col-title"><?= wfIcon($columnIcons[$statusKey]) ?> <?= Html::e(TaskRepository::STATUSES[$statusKey]) ?> <span class="kanban-count" data-col-count><?= count($tasksByStatus[$statusKey]) ?></span></span>
          <div class="kanban-col-header-actions">
            <button type="button" class="kanban-add-btn" data-quick-add-toggle="<?= Html::e($statusKey) ?>">+</button>
            <div class="row-menu">
              <button type="button" class="row-menu-btn" data-row-menu-toggle>⋯</button>
              <div class="row-menu-list">
                <button type="button" data-collapse-col>কলাম সংকুচিত করো</button>
              </div>
            </div>
          </div>
        </div>

        <div class="kanban-quick-add" id="quickAdd-<?= Html::e($statusKey) ?>">
          <form method="post" action="/crm-saas/tasks/create">
            <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
            <input type="hidden" name="status" value="<?= Html::e($statusKey) ?>">
            <input type="text" name="title" placeholder="কাজের নাম" required>
            <select name="channel">
              <?php foreach (TaskRepository::CHANNELS as $slug => $label): ?>
                <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <select name="lead_id">
              <option value="">কোনো লিড নেই</option>
              <?php foreach ($leads as $lead): ?>
                <option value="<?= (int) $lead->id ?>"><?= Html::e($lead->name !== '' ? $lead->name : '(নাম নেই)') ?></option>
              <?php endforeach; ?>
            </select>
            <input type="date" name="due_date" value="<?= Html::e($today) ?>">
            <button type="submit">কাজ যোগ করো</button>
          </form>
        </div>

        <div class="kanban-col-body" data-column-body="<?= Html::e($statusKey) ?>">
          <?php foreach ($tasksByStatus[$statusKey] as $task):
              [$dueText, $dueClass] = wfTaskDueChip($task->due_date, $today);
              $customerName = wfTaskCustomerName($task);
              $customerPhone = wfTaskCustomerPhone($task);
              $priority = $task->priority ?? 'medium';
              $assignedInitial = $task->assigned_name ? mb_strtoupper(mb_substr($task->assigned_name, 0, 1)) : '';
          ?>
            <div class="kanban-card <?= $statusKey === 'completed' ? 'is-done' : '' ?>"
                 draggable="true"
                 data-task-id="<?= (int) $task->id ?>"
                 data-title="<?= Html::e(mb_strtolower($task->title)) ?>"
                 data-customer="<?= Html::e(mb_strtolower($customerName)) ?>"
                 data-phone="<?= Html::e($customerPhone) ?>"
                 data-status="<?= Html::e($statusKey) ?>"
                 data-priority="<?= Html::e($priority) ?>"
                 data-assigned="<?= (int) ($task->assigned_user_id ?? 0) ?>"
                 data-due="<?= Html::e($task->due_date ?? '') ?>">
              <div class="kanban-card-top">
                <div class="kanban-card-title"><?= Html::e($task->title) ?></div>
                <span class="priority-badge priority-<?= Html::e($priority) ?>"><?= Html::e(TaskRepository::PRIORITIES[$priority] ?? $priority) ?></span>
              </div>
              <?php if ($task->description): ?>
                <p class="kanban-card-desc"><?= Html::e($task->description) ?></p>
              <?php endif; ?>
              <div class="kanban-tags">
                <?php if ($customerName !== ''): ?>
                  <span class="kanban-tag"><?= wfIcon('users') ?> <?= Html::e($customerName) ?></span>
                <?php endif; ?>
                <?php if ($dueText !== ''): ?>
                  <span class="kanban-tag <?= $dueClass ?>"><?= wfIcon('calendar') ?> <?= Html::e($dueText) ?></span>
                <?php endif; ?>
                <?php if ($task->follow_up_at): ?>
                  <span class="kanban-tag"><?= wfIcon('clock') ?> ফলোআপ: <?= Html::e(substr($task->follow_up_at, 0, 16)) ?></span>
                <?php endif; ?>
              </div>
              <div class="kanban-card-meta">
                <div class="kanban-card-quicklinks">
                  <?php if ($customerPhone !== ''): ?>
                    <a href="tel:<?= Html::e($customerPhone) ?>" title="কল করো"><?= wfIcon('phone') ?></a>
                    <a href="https://wa.me/<?= Html::e(wfTaskWhatsappNumber($customerPhone)) ?>" target="_blank" rel="noopener" title="WhatsApp"><?= wfIcon('message-circle') ?></a>
                  <?php endif; ?>
                </div>
                <?php if ($task->assigned_name): ?>
                  <span class="avatar-initial sm" title="<?= Html::e($task->assigned_name) ?>"><?= Html::e($assignedInitial) ?></span>
                <?php endif; ?>
              </div>
              <div class="kanban-card-actions">
                <div class="row-menu">
                  <button type="button" class="row-menu-btn" data-row-menu-toggle>⋯</button>
                  <div class="row-menu-list">
                    <button type="button" data-edit-task="<?= (int) $task->id ?>">এডিট করো</button>
                    <?php foreach (TaskRepository::STATUSES as $slug => $label): ?>
                      <?php if ($slug !== $statusKey): ?>
                        <form method="post" action="/crm-saas/tasks/move">
                          <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                          <input type="hidden" name="id" value="<?= (int) $task->id ?>">
                          <input type="hidden" name="status" value="<?= Html::e($slug) ?>">
                          <button type="submit"><?= wfIcon($columnIcons[$slug]) ?> &rarr; <?= Html::e($label) ?></button>
                        </form>
                      <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (\CrmSaas\Team\Roles::can($currentRole, 'delete_records')): ?>
                      <form method="post" action="/crm-saas/tasks/delete" onsubmit="return confirm('এই কাজটি ডিলিট করবে?');">
                        <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $task->id ?>">
                        <button type="submit" class="danger">ডিলিট করো</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <script type="application/json" class="wf-task-data"><?= json_encode([
                  'id' => (int) $task->id,
                  'title' => $task->title,
                  'description' => $task->description ?? '',
                  'channel' => $task->channel,
                  'lead_id' => $task->lead_id ?? '',
                  'customer_phone' => $task->customer_phone ?? '',
                  'start_date' => $task->start_date ?? '',
                  'due_date' => $task->due_date ?? '',
                  'follow_up_at' => $task->follow_up_at ? substr($task->follow_up_at, 0, 16) : '',
                  'priority' => $priority,
                  'assigned_user_id' => $task->assigned_user_id ?? '',
                  'status' => $statusKey,
              ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
            </div>
          <?php endforeach; ?>

          <?php if (!$tasksByStatus[$statusKey]): ?>
            <div class="kanban-empty" data-empty-state>
              <div class="kanban-empty-icon"><?= wfIcon($columnIcons[$statusKey]) ?></div>
              <div>এখনো কোনো কাজ নেই</div>
              <button type="button" data-quick-add-toggle="<?= Html::e($statusKey) ?>">+ নতুন কাজ যুক্ত করুন</button>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="panel" id="wfTaskListView" style="display:none;">
    <table class="lead-table" id="wfTaskListTable">
      <thead>
        <tr><th>কাজের নাম</th><th>কাস্টমার</th><th>মোবাইল</th><th>স্ট্যাটাস</th><th>অগ্রাধিকার</th><th>ডেডলাইন</th><th>দায়িত্বপ্রাপ্ত</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($allTasks as $task):
            $customerName = wfTaskCustomerName($task);
            $customerPhone = wfTaskCustomerPhone($task);
            $priority = $task->priority ?? 'medium';
        ?>
          <tr class="wf-task-list-row"
              data-title="<?= Html::e(mb_strtolower($task->title)) ?>"
              data-customer="<?= Html::e(mb_strtolower($customerName)) ?>"
              data-phone="<?= Html::e($customerPhone) ?>"
              data-status="<?= Html::e($task->status) ?>"
              data-priority="<?= Html::e($priority) ?>"
              data-assigned="<?= (int) ($task->assigned_user_id ?? 0) ?>"
              data-due="<?= Html::e($task->due_date ?? '') ?>">
            <td><?= Html::e($task->title) ?></td>
            <td><?= Html::e($customerName) ?></td>
            <td><?= Html::e($customerPhone) ?></td>
            <td><span class="status-badge status-<?= Html::e($task->status) ?>"><?= Html::e(TaskRepository::STATUSES[$task->status] ?? $task->status) ?></span></td>
            <td><span class="priority-badge priority-<?= Html::e($priority) ?>"><?= Html::e(TaskRepository::PRIORITIES[$priority] ?? $priority) ?></span></td>
            <td><?= Html::e($task->due_date ?? '') ?></td>
            <td><?= Html::e($task->assigned_name ?? '') ?></td>
            <td>
              <?php if (\CrmSaas\Team\Roles::can($currentRole, 'delete_records')): ?>
                <form method="post" action="/crm-saas/tasks/delete" onsubmit="return confirm('এই কাজটি ডিলিট করবে?');">
                  <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $task->id ?>">
                  <button type="submit" class="btn-secondary">ডিলিট</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$allTasks): ?>
          <tr><td colspan="8" class="muted-note" style="text-align:center; padding:28px 0;">এখনো কোনো কাজ নেই।</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="drawer-overlay" id="wfTaskDrawerOverlay">
  <div class="drawer-panel">
    <div class="drawer-header">
      <h2 id="wfTaskDrawerTitle">নতুন কাজ</h2>
      <button type="button" class="drawer-close" id="wfCloseTaskDrawer">&times;</button>
    </div>
    <form method="post" action="/crm-saas/tasks/create" id="wfTaskForm" onsubmit="return wfSubmitTaskForm(this);">
      <div class="drawer-body">
        <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
        <input type="hidden" name="id" id="wfTaskFormId">

        <label>কাজের নাম<span class="required-mark">*</span>
          <input type="text" name="title" id="wfTaskTitle" required placeholder="কাজের শিরোনাম">
        </label>
        <label>কাস্টমার নির্বাচন
          <select name="lead_id" id="wfTaskLeadId">
            <option value="">কোনো লিড নেই</option>
            <?php foreach ($leads as $lead): ?>
              <option value="<?= (int) $lead->id ?>"><?= Html::e($lead->name !== '' ? $lead->name : '(নাম নেই)') ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>মোবাইল নম্বর (লিড না থাকলে)
          <input type="tel" name="customer_phone" id="wfTaskPhone" placeholder="01XXXXXXXXX">
        </label>
        <label>কাজের বিবরণ
          <textarea name="description" id="wfTaskDescription" rows="3" placeholder="কাজের সংক্ষিপ্ত বিবরণ"></textarea>
        </label>
        <label>কাজের ধরন
          <select name="channel" id="wfTaskChannel">
            <?php foreach (TaskRepository::CHANNELS as $slug => $label): ?>
              <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>শুরুর তারিখ
          <input type="date" name="start_date" id="wfTaskStartDate">
        </label>
        <label>শেষ করার তারিখ
          <input type="date" name="due_date" id="wfTaskDueDate">
        </label>
        <label>ফলোআপ তারিখ ও সময়
          <input type="datetime-local" name="follow_up_at" id="wfTaskFollowUp">
        </label>
        <label>অগ্রাধিকার
          <select name="priority" id="wfTaskPriority">
            <?php foreach (TaskRepository::PRIORITIES as $slug => $label): ?>
              <option value="<?= Html::e($slug) ?>" <?= $slug === 'medium' ? 'selected' : '' ?>><?= Html::e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>দায়িত্বপ্রাপ্ত কর্মী
          <select name="assigned_user_id" id="wfTaskAssignee">
            <option value="">নির্বাচন করা হয়নি</option>
            <?php foreach ($members as $member): ?>
              <option value="<?= (int) $member->id ?>"><?= Html::e($member->name) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>স্ট্যাটাস
          <select name="status" id="wfTaskStatus">
            <?php foreach (TaskRepository::STATUSES as $slug => $label): ?>
              <option value="<?= Html::e($slug) ?>"><?= Html::e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <p class="muted-note">রিমাইন্ডার: উপরের ফলোআপ/ডেডলাইন তারিখ পার হয়ে গেলে বা আজকের দিনের হলে Kanban কার্ডে এবং সামারি কার্ডে সেটা স্বয়ংক্রিয়ভাবে হাইলাইট হবে।</p>
      </div>
      <div class="drawer-footer">
        <button type="button" class="btn-secondary" id="wfCancelTaskDrawer">বাতিল</button>
        <button type="submit" id="wfSaveTaskBtn">সংরক্ষণ করো</button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var csrfToken = <?= json_encode($auth->csrfToken()) ?>;

  /* ---------- Drawer (add / edit) ---------- */
  var overlay = document.getElementById('wfTaskDrawerOverlay');
  var form = document.getElementById('wfTaskForm');
  var drawerTitle = document.getElementById('wfTaskDrawerTitle');

  function openDrawer() { overlay.classList.add('open'); }
  function closeDrawer() { overlay.classList.remove('open'); }

  function resetForm() {
    form.reset();
    document.getElementById('wfTaskFormId').value = '';
    form.action = '/crm-saas/tasks/create';
    drawerTitle.textContent = 'নতুন কাজ';
  }

  document.getElementById('wfOpenTaskDrawer').addEventListener('click', function () {
    resetForm();
    openDrawer();
  });
  document.getElementById('wfCloseTaskDrawer').addEventListener('click', closeDrawer);
  document.getElementById('wfCancelTaskDrawer').addEventListener('click', closeDrawer);
  overlay.addEventListener('click', function (e) { if (e.target === overlay) closeDrawer(); });

  window.wfSubmitTaskForm = function (f) {
    var btn = document.getElementById('wfSaveTaskBtn');
    btn.disabled = true;
    btn.textContent = 'সংরক্ষণ হচ্ছে...';
    return true;
  };

  document.querySelectorAll('[data-edit-task]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var card = btn.closest('.kanban-card');
      var dataEl = card.querySelector('.wf-task-data');
      var data = JSON.parse(dataEl.textContent);

      document.getElementById('wfTaskFormId').value = data.id;
      document.getElementById('wfTaskTitle').value = data.title;
      document.getElementById('wfTaskDescription').value = data.description;
      document.getElementById('wfTaskChannel').value = data.channel;
      document.getElementById('wfTaskLeadId').value = data.lead_id;
      document.getElementById('wfTaskPhone').value = data.customer_phone;
      document.getElementById('wfTaskStartDate').value = data.start_date;
      document.getElementById('wfTaskDueDate').value = data.due_date;
      document.getElementById('wfTaskFollowUp').value = data.follow_up_at;
      document.getElementById('wfTaskPriority').value = data.priority;
      document.getElementById('wfTaskAssignee').value = data.assigned_user_id;
      document.getElementById('wfTaskStatus').value = data.status;

      form.action = '/crm-saas/tasks/update';
      drawerTitle.textContent = 'কাজ এডিট করো';
      openDrawer();
    });
  });

  /* ---------- Quick-add toggles ---------- */
  document.querySelectorAll('[data-quick-add-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var el = document.getElementById('quickAdd-' + btn.getAttribute('data-quick-add-toggle'));
      if (el) el.classList.toggle('open');
    });
  });

  /* ---------- Row / column three-dot menus ---------- */
  var menus = document.querySelectorAll('.row-menu');
  menus.forEach(function (menu) {
    var btn = menu.querySelector('[data-row-menu-toggle]');
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var wasOpen = menu.classList.contains('open');
      menus.forEach(function (m) { m.classList.remove('open'); });
      if (!wasOpen) menu.classList.add('open');
    });
  });
  document.addEventListener('click', function () {
    menus.forEach(function (m) { m.classList.remove('open'); });
  });

  document.querySelectorAll('[data-collapse-col]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      btn.closest('.kanban-col').classList.toggle('is-collapsed');
    });
  });

  /* ---------- Drag & drop ---------- */
  var kanban = document.getElementById('wfTaskKanban');
  var dragged = null;

  kanban.querySelectorAll('.kanban-card').forEach(function (card) {
    card.addEventListener('dragstart', function () {
      dragged = card;
      setTimeout(function () { card.classList.add('dragging'); }, 0);
    });
    card.addEventListener('dragend', function () {
      card.classList.remove('dragging');
      dragged = null;
    });
  });

  kanban.querySelectorAll('[data-column-body]').forEach(function (body) {
    body.addEventListener('dragover', function (e) {
      e.preventDefault();
      body.classList.add('drag-over');
    });
    body.addEventListener('dragleave', function () {
      body.classList.remove('drag-over');
    });
    body.addEventListener('drop', function (e) {
      e.preventDefault();
      body.classList.remove('drag-over');
      if (!dragged) return;

      var fromStatus = dragged.getAttribute('data-status');
      var toStatus = body.getAttribute('data-column-body');
      if (fromStatus === toStatus) return;

      var taskId = dragged.getAttribute('data-task-id');
      var fromBody = dragged.parentElement;
      body.appendChild(dragged);
      dragged.setAttribute('data-status', toStatus);
      updateColumnCounts();

      var fd = new FormData();
      fd.append('csrf_token', csrfToken);
      fd.append('id', taskId);
      fd.append('status', toStatus);

      fetch('/crm-saas/tasks/move', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'fetch' }
      }).then(function (res) { return res.json(); }).then(function (data) {
        if (!data.ok) throw new Error(data.error || 'ব্যর্থ হয়েছে');
        wfShowToast('success', 'কাজের স্ট্যাটাস আপডেট হয়েছে।');
      }).catch(function () {
        fromBody.appendChild(dragged);
        dragged.setAttribute('data-status', fromStatus);
        updateColumnCounts();
        wfShowToast('error', 'স্ট্যাটাস পরিবর্তন করা যায়নি, আবার চেষ্টা করুন।');
      });
    });
  });

  function updateColumnCounts() {
    kanban.querySelectorAll('.kanban-col').forEach(function (col) {
      var status = col.getAttribute('data-column');
      var count = col.querySelectorAll('[data-column-body="' + status + '"] .kanban-card').length;
      var countEl = col.querySelector('[data-col-count]');
      if (countEl) countEl.textContent = count;
    });
  }

  function wfShowToast(type, text) {
    var wrap = document.getElementById('wfToastWrap');
    if (!wrap) return;
    var toast = document.createElement('div');
    toast.className = 'wf-toast ' + type;
    toast.textContent = text;
    wrap.appendChild(toast);
    setTimeout(function () { toast.remove(); }, 4000);
  }

  /* ---------- Kanban / List view toggle ---------- */
  var kanbanWrap = document.getElementById('wfTaskKanban');
  var listWrap = document.getElementById('wfTaskListView');
  document.querySelectorAll('[data-task-view]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('[data-task-view]').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      if (btn.getAttribute('data-task-view') === 'list') {
        kanbanWrap.style.display = 'none';
        listWrap.style.display = '';
      } else {
        kanbanWrap.style.display = '';
        listWrap.style.display = 'none';
      }
    });
  });

  /* ---------- Search & filters ---------- */
  var searchInput = document.getElementById('wfTaskSearch');
  var dateFilter = document.getElementById('wfTaskDateFilter');
  var statusFilter = document.getElementById('wfTaskStatusFilter');
  var priorityFilter = document.getElementById('wfTaskPriorityFilter');
  var assigneeFilter = document.getElementById('wfTaskAssigneeFilter');
  var resetBtn = document.getElementById('wfTaskResetFilters');
  var statCards = document.querySelectorAll('[data-stat-filter]');

  function matches(el) {
    var q = (searchInput.value || '').trim().toLowerCase();
    if (q && el.dataset.title.indexOf(q) === -1 && el.dataset.customer.indexOf(q) === -1 && el.dataset.phone.indexOf(q) === -1) return false;
    if (dateFilter.value && el.dataset.due !== dateFilter.value) return false;
    if (statusFilter.value && el.dataset.status !== statusFilter.value) return false;
    if (priorityFilter.value && el.dataset.priority !== priorityFilter.value) return false;
    if (assigneeFilter.value && el.dataset.assigned !== assigneeFilter.value) return false;
    return true;
  }

  function applyFilters() {
    kanban.querySelectorAll('.kanban-card').forEach(function (card) {
      card.classList.toggle('kanban-card-hidden', !matches(card));
    });
    kanban.querySelectorAll('.kanban-col').forEach(function (col) {
      var status = col.getAttribute('data-column');
      var body = col.querySelector('[data-column-body="' + status + '"]');
      var visible = body.querySelectorAll('.kanban-card:not(.kanban-card-hidden)').length;
      var empty = body.querySelector('[data-empty-state]');
      if (empty) empty.style.display = visible === 0 ? '' : 'none';
    });
    document.querySelectorAll('.wf-task-list-row').forEach(function (row) {
      row.classList.toggle('kanban-card-hidden', !matches(row));
    });
  }

  [searchInput, dateFilter, statusFilter, priorityFilter, assigneeFilter].forEach(function (el) {
    el.addEventListener('input', applyFilters);
    el.addEventListener('change', applyFilters);
  });

  resetBtn.addEventListener('click', function () {
    searchInput.value = '';
    dateFilter.value = '';
    statusFilter.value = '';
    priorityFilter.value = '';
    assigneeFilter.value = '';
    statCards.forEach(function (c) { c.classList.remove('active'); });
    applyFilters();
  });

  statCards.forEach(function (card) {
    card.addEventListener('click', function () {
      statCards.forEach(function (c) { c.classList.remove('active'); });
      var rule = card.getAttribute('data-stat-filter');
      statusFilter.value = '';
      dateFilter.value = '';
      if (rule) {
        var parts = rule.split(':');
        if (parts[0] === 'status') statusFilter.value = parts[1];
        if (parts[0] === 'due' && parts[1] === 'today') dateFilter.value = <?= json_encode($today) ?>;
        card.classList.add('active');
      }
      applyFilters();
    });
  });
})();
</script>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
