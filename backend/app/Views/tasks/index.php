<?php

use CrmSaas\Tasks\TaskRepository;
use SaasCore\Support\Html;

$title = 'প্রতিদিনের কাজ';
$activeNav = 'tasks';
require __DIR__ . '/../partials/layout-head.php';
require __DIR__ . '/../partials/sidebar.php';

$today = (new DateTimeImmutable('today'))->format('Y-m-d');

function wfTaskWhatsappNumber(string $phone): string
{
    $digits = preg_replace('/\D/', '', $phone);
    if (str_starts_with($digits, '0')) {
        return '880' . substr($digits, 1);
    }
    return $digits;
}

function wfTaskDueLabel(?string $dueDate, string $today): array
{
    if ($dueDate === null) {
        return ['', ''];
    }
    if ($dueDate < $today) {
        return [' · মেয়াদ পার হয়েছে', 'decision-sub'];
    }
    if ($dueDate === $today) {
        return [' · আজকে', ''];
    }
    return [' · ' . $dueDate, ''];
}
?>
<div class="app-main">
  <div class="dash-header">
    <div>
      <h1>প্রতিদিনের কাজ</h1>
      <p>আজকের কাজ, মোবাইল/WhatsApp/মেসেঞ্জার মেসেজ করার রিমাইন্ডার — সব এক জায়গায়।</p>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><p class="panel-title">নতুন কাজ যোগ করো</p></div>
    <form method="post" action="/crm-saas/tasks/create" class="new-lead-form">
      <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
      <input type="text" name="title" placeholder="কাজের নাম (যেমনঃ রহিমকে ফলোআপ করো)" required>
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

  <div class="panel">
    <div class="panel-header"><p class="panel-title">বাকি কাজ (<?= count($pendingTasks) ?>)</p></div>
    <?php if ($pendingTasks): ?>
      <ul class="decision-list">
        <?php foreach ($pendingTasks as $task):
            [$dueLabel, $dueClass] = wfTaskDueLabel($task->due_date, $today);
            $icon = ['call' => '📞', 'sms' => '📱', 'whatsapp' => '🟢', 'messenger' => '💬', 'other' => '📝'][$task->channel] ?? '📝';
        ?>
          <li>
            <span class="decision-icon"><?= $icon ?></span>
            <span class="decision-text">
              <span class="decision-title"><?= Html::e($task->title) ?></span><br>
              <span class="decision-sub">
                <?= Html::e(TaskRepository::CHANNELS[$task->channel] ?? $task->channel) ?>
                <?php if ($task->lead_name): ?>
                  · <?= Html::e($task->lead_name) ?>
                <?php endif; ?>
                <span class="<?= $dueClass ?>"><?= $dueLabel ?></span>
              </span>
            </span>
            <?php if ($task->lead_phone && $task->channel === 'whatsapp'): ?>
              <a href="https://wa.me/<?= Html::e(wfTaskWhatsappNumber($task->lead_phone)) ?>" target="_blank" rel="noopener" class="btn-link">WhatsApp খোলো</a>
            <?php elseif ($task->lead_phone && $task->channel === 'sms'): ?>
              <a href="sms:<?= Html::e($task->lead_phone) ?>" class="btn-link">মেসেজ লেখো</a>
            <?php elseif ($task->lead_phone && $task->channel === 'call'): ?>
              <a href="tel:<?= Html::e($task->lead_phone) ?>" class="btn-link">কল করো</a>
            <?php endif; ?>
            <form method="post" action="/crm-saas/tasks/complete" style="display: inline;">
              <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
              <input type="hidden" name="id" value="<?= (int) $task->id ?>">
              <button type="submit" class="btn-secondary">সম্পন্ন</button>
            </form>
            <form method="post" action="/crm-saas/tasks/delete" style="display: inline;" onsubmit="return confirm('মুছে ফেলবে?');">
              <input type="hidden" name="csrf_token" value="<?= Html::e($auth->csrfToken()) ?>">
              <input type="hidden" name="id" value="<?= (int) $task->id ?>">
              <button type="submit" class="btn-danger">মুছো</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="muted-note overview-empty-state">কোনো কাজ বাকি নেই — উপরে থেকে নতুন কাজ যোগ করো।</p>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div class="panel-header"><p class="panel-title">সম্পন্ন হওয়া কাজ</p></div>
    <?php if ($completedTasks): ?>
      <ul class="activity-feed">
        <?php foreach ($completedTasks as $task): ?>
          <li>
            <span class="activity-dot"></span>
            <span style="flex: 1;">
              <strong><?= Html::e($task->title) ?></strong>
              <?php if ($task->lead_name): ?> — <?= Html::e($task->lead_name) ?><?php endif; ?>
            </span>
            <span class="activity-time"><?= Html::e(substr((string) $task->completed_at, 0, 16)) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="muted-note overview-empty-state">এখনো কোনো কাজ সম্পন্ন করা হয়নি।</p>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../partials/layout-foot.php'; ?>
