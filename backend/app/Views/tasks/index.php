<?php

use CrmSaas\Tasks\TaskRepository;
use SaasCore\Support\Html;

$title = 'প্রতিদিনের কাজ';
$activeNav = 'tasks';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$statusKeys = array_keys(TaskRepository::STATUSES);

$columnIcons = [
    'awaiting' => '⚪',
    'in_progress' => '🟠',
    'delivered' => '🔵',
    'in_revision' => '🟣',
    'completed' => '✅',
];

$channelIcons = [
    'call' => '📞',
    'sms' => '📱',
    'whatsapp' => '🟢',
    'messenger' => '💬',
    'other' => '📝',
];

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
?>
<div class="app-main">
  <div class="dash-header">
    <div>
      <h1>প্রতিদিনের কাজ</h1>
      <p>আজকের কাজ, মোবাইল/WhatsApp/মেসেঞ্জার মেসেজ করার রিমাইন্ডার — সব এক জায়গায়।</p>
    </div>
  </div>

  <div class="kanban-board">
    <?php foreach ($statusKeys as $statusIndex => $statusKey): ?>
      <div class="kanban-col">
        <div class="kanban-col-header">
          <span class="kanban-col-title"><?= $columnIcons[$statusKey] ?> <?= Html::e(TaskRepository::STATUSES[$statusKey]) ?> <span class="kanban-count"><?= count($tasksByStatus[$statusKey]) ?></span></span>
          <button type="button" class="kanban-add-btn" onclick="document.getElementById('quickAdd-<?= Html::e($statusKey) ?>').classList.toggle('open')">+ যোগ করো</button>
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

        <?php foreach ($tasksByStatus[$statusKey] as $task):
            [$dueText, $dueClass] = wfTaskDueChip($task->due_date, $today);
            $prevStatus = $statusIndex > 0 ? $statusKeys[$statusIndex - 1] : '';
            $nextStatus = $statusIndex < count($statusKeys) - 1 ? $statusKeys[$statusIndex + 1] : '';
        ?>
          <div class="kanban-card <?= $statusKey === 'completed' ? 'is-done' : '' ?>">
            <div class="kanban-card-title"><?= Html::e($task->title) ?></div>
            <div class="kanban-tags">
              <span class="kanban-tag"><?= $channelIcons[$task->channel] ?? '📝' ?> <?= Html::e(TaskRepository::CHANNELS[$task->channel] ?? $task->channel) ?></span>
              <?php if ($task->lead_name): ?>
                <span class="kanban-tag">🧾 <?= Html::e($task->lead_name) ?></span>
              <?php endif; ?>
              <?php if ($dueText !== ''): ?>
                <span class="kanban-tag <?= $dueClass ?>">🗓️ <?= Html::e($dueText) ?></span>
              <?php endif; ?>
            </div>
            <?php if ($task->lead_phone && $task->channel === 'whatsapp'): ?>
              <p><a href="https://wa.me/<?= Html::e(wfTaskWhatsappNumber($task->lead_phone)) ?>" target="_blank" rel="noopener" class="btn-link">WhatsApp খোলো</a></p>
            <?php elseif ($task->lead_phone && $task->channel === 'sms'): ?>
              <p><a href="sms:<?= Html::e($task->lead_phone) ?>" class="btn-link">মেসেজ লেখো</a></p>
            <?php elseif ($task->lead_phone && $task->channel === 'call'): ?>
              <p><a href="tel:<?= Html::e($task->lead_phone) ?>" class="btn-link">কল করো</a></p>
            <?php endif; ?>
            <div class="kanban-card-actions">
              <div class="kanban-move-btns">
                <form method="post" action="/crm-saas/tasks/move">
                  <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $task->id ?>">
                  <input type="hidden" name="status" value="<?= Html::e($prevStatus) ?>">
                  <button type="submit" <?= $prevStatus === '' ? 'disabled' : '' ?>>◀</button>
                </form>
                <form method="post" action="/crm-saas/tasks/move">
                  <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $task->id ?>">
                  <input type="hidden" name="status" value="<?= Html::e($nextStatus) ?>">
                  <button type="submit" <?= $nextStatus === '' ? 'disabled' : '' ?>>▶</button>
                </form>
              </div>
              <form method="post" action="/crm-saas/tasks/delete" onsubmit="return confirm('মুছে ফেলবে?');">
                <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
                <input type="hidden" name="id" value="<?= (int) $task->id ?>">
                <button type="submit" class="kanban-delete-btn">🗑</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>

        <?php if (!$tasksByStatus[$statusKey]): ?>
          <p class="muted-note" style="text-align: center; padding: 16px 0;">কোনো কাজ নেই</p>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
