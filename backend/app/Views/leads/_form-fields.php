<?php

/**
 * Shared Phase-1 premium Lead Form fields (Sections A–E), included by both
 * the "Add Lead" drawer (leads/index.php) and the full-page editor
 * (leads/edit.php).
 *
 * Expects in scope: $lead (object|null, null = add mode), $accounts,
 * $members, $sourceLabels.
 */

use CrmSaas\Leads\LeadFormOptions;
use SaasCore\Support\Html;

function wfLeadVal(?object $lead, string $key, string $default = ''): string
{
    if ($lead === null || !isset($lead->$key) || $lead->$key === null) {
        return $default;
    }
    return (string) $lead->$key;
}

$interestLevels = LeadFormOptions::interestLevels();
$priorities = LeadFormOptions::priorities();
$paymentMethods = LeadFormOptions::paymentMethods();
$paymentStatuses = LeadFormOptions::paymentStatuses();
$isEdit = $lead !== null;
?>
<details class="drawer-section" open>
  <summary><?= wfIcon('users') ?> কাস্টমারের তথ্য</summary>
  <div class="form-grid">
    <label class="full-width">নাম<span class="required-mark">*</span>
      <input type="text" name="name" required value="<?= Html::e(wfLeadVal($lead, 'name')) ?>" placeholder="কাস্টমারের পূর্ণ নাম">
    </label>
    <label>মোবাইল নম্বর<span class="required-mark">*</span>
      <input type="tel" name="phone" required value="<?= Html::e(wfLeadVal($lead, 'phone')) ?>" placeholder="01XXXXXXXXX">
    </label>
    <label>বিকল্প মোবাইল নম্বর
      <input type="tel" name="alt_phone" value="<?= Html::e(wfLeadVal($lead, 'alt_phone')) ?>" placeholder="01XXXXXXXXX">
    </label>
    <label>ইমেইল
      <input type="email" name="email" value="<?= Html::e(wfLeadVal($lead, 'email')) ?>" placeholder="example@mail.com">
    </label>
    <label>কোম্পানি / ব্যবসার নাম
      <input type="text" name="company_name" value="<?= Html::e(wfLeadVal($lead, 'company_name')) ?>">
    </label>
    <label class="full-width">ঠিকানা
      <input type="text" name="address" value="<?= Html::e(wfLeadVal($lead, 'address')) ?>">
    </label>
  </div>
</details>

<details class="drawer-section" open>
  <summary><?= wfIcon('file-text') ?> লিডের তথ্য</summary>
  <div class="form-grid">
    <label>লিডের উৎস
      <select name="source">
        <option value="">উৎস বেছে নাও</option>
        <?php foreach ($sourceLabels as $slug => $label): ?>
          <option value="<?= Html::e($slug) ?>" <?= wfLeadVal($lead, 'source') === $slug ? 'selected' : '' ?>><?= Html::e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>প্রোডাক্ট / সার্ভিস
      <input type="text" name="product_name" value="<?= Html::e(wfLeadVal($lead, 'product_name')) ?>">
    </label>
    <label>আগ্রহের মাত্রা
      <select name="interest_level">
        <option value="">নির্বাচন করা হয়নি</option>
        <?php foreach ($interestLevels as $slug => $label): ?>
          <option value="<?= Html::e($slug) ?>" <?= wfLeadVal($lead, 'interest_level') === $slug ? 'selected' : '' ?>><?= Html::e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>অগ্রাধিকার
      <select name="priority">
        <?php foreach ($priorities as $slug => $label): ?>
          <option value="<?= Html::e($slug) ?>" <?= (wfLeadVal($lead, 'priority', 'medium') === $slug) ? 'selected' : '' ?>><?= Html::e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="full-width">কাস্টমারের প্রয়োজনীয়তা
      <textarea name="requirements" rows="2" placeholder="কাস্টমার ঠিক কী চায় তার সংক্ষিপ্ত বিবরণ"><?= Html::e(wfLeadVal($lead, 'requirements')) ?></textarea>
    </label>
    <?php if ($isEdit): ?>
      <p class="muted-note full-width" style="margin:0;">লিড সংগ্রহের তারিখ: <?= Html::e(substr(wfLeadVal($lead, 'created_at'), 0, 16)) ?> (স্বয়ংক্রিয়, পরিবর্তনযোগ্য নয়)</p>
    <?php endif; ?>
  </div>
</details>

<details class="drawer-section">
  <summary><?= wfIcon('briefcase') ?> অর্ডার ও আর্থিক তথ্য <span class="muted-note" style="font-weight:400;">(ঐচ্ছিক)</span></summary>
  <div class="form-grid">
    <label>প্রোডাক্ট/সার্ভিস মূল্য
      <input type="number" step="0.01" min="0" name="product_price" id="wfLeadPrice" value="<?= Html::e(wfLeadVal($lead, 'product_price')) ?>" placeholder="৳">
    </label>
    <label>ডিসকাউন্ট
      <input type="number" step="0.01" min="0" name="discount" id="wfLeadDiscount" value="<?= Html::e(wfLeadVal($lead, 'discount', '0')) ?>" placeholder="৳">
    </label>
    <label>মোট পরিমাণ (স্বয়ংক্রিয়)
      <input type="text" id="wfLeadTotal" disabled value="<?= Html::e(wfLeadVal($lead, 'total_amount')) ?>" placeholder="৳">
    </label>
    <label>পরিশোধিত পরিমাণ
      <input type="number" step="0.01" min="0" name="paid_amount" id="wfLeadPaid" value="<?= Html::e(wfLeadVal($lead, 'paid_amount', '0')) ?>" placeholder="৳">
    </label>
    <label>বাকি পরিমাণ (স্বয়ংক্রিয়)
      <input type="text" id="wfLeadDue" disabled value="<?= Html::e(wfLeadVal($lead, 'due_amount')) ?>" placeholder="৳">
    </label>
    <label>পেমেন্ট পদ্ধতি
      <select name="payment_method">
        <option value="">নির্বাচন করা হয়নি</option>
        <?php foreach ($paymentMethods as $slug => $label): ?>
          <option value="<?= Html::e($slug) ?>" <?= wfLeadVal($lead, 'payment_method') === $slug ? 'selected' : '' ?>><?= Html::e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>পেমেন্ট স্ট্যাটাস
      <select name="payment_status">
        <?php foreach ($paymentStatuses as $slug => $label): ?>
          <option value="<?= Html::e($slug) ?>" <?= (wfLeadVal($lead, 'payment_status', 'unpaid') === $slug) ? 'selected' : '' ?>><?= Html::e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
</details>

<details class="drawer-section" open>
  <summary><?= wfIcon('calendar') ?> ফলোআপ ও ডেলিভারি</summary>
  <div class="form-grid">
    <label>অর্ডারের তারিখ
      <input type="date" name="order_date" value="<?= Html::e(wfLeadVal($lead, 'order_date')) ?>">
    </label>
    <label>ডেলিভারির তারিখ
      <input type="date" name="delivery_date" value="<?= Html::e(wfLeadVal($lead, 'delivery_date')) ?>">
    </label>
    <label>পরবর্তী ফলোআপ তারিখ ও সময়
      <input type="datetime-local" name="next_follow_up_at" value="<?= Html::e(str_replace(' ', 'T', substr(wfLeadVal($lead, 'next_follow_up_at'), 0, 16))) ?>">
    </label>
    <label>দায়িত্বপ্রাপ্ত কর্মী
      <select name="assigned_user_id">
        <option value="">নির্বাচন করা হয়নি</option>
        <?php foreach ($members as $member): ?>
          <option value="<?= (int) $member->id ?>" <?= (int) wfLeadVal($lead, 'assigned_user_id') === (int) $member->id ? 'selected' : '' ?>><?= Html::e($member->name) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="full-width">সংশ্লিষ্ট অ্যাকাউন্ট / কাস্টমার
      <select name="account_id">
        <option value="">নির্বাচন করা হয়নি</option>
        <?php foreach ($accounts as $account): ?>
          <option value="<?= (int) $account->id ?>" <?= (int) wfLeadVal($lead, 'account_id') === (int) $account->id ? 'selected' : '' ?>><?= Html::e($account->name) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <p class="muted-note" style="margin:8px 0 0;">রিমাইন্ডার: ফলোআপ তারিখ পার হয়ে গেলে বা আজকের হলে Overview ও Leads পেজে স্বয়ংক্রিয়ভাবে হাইলাইট হবে।</p>
</details>

<details class="drawer-section">
  <summary><?= wfIcon('message-circle') ?> অতিরিক্ত তথ্য <span class="muted-note" style="font-weight:400;">(ঐচ্ছিক)</span></summary>
  <div class="form-grid">
    <label class="full-width">কাস্টমার নোট
      <textarea name="notes" rows="2"><?= Html::e(wfLeadVal($lead, 'notes')) ?></textarea>
    </label>
    <label class="full-width">বিশেষ নির্দেশনা
      <textarea name="special_instructions" rows="2"><?= Html::e(wfLeadVal($lead, 'special_instructions')) ?></textarea>
    </label>
  </div>
  <p class="muted-note" style="margin:8px 0 0;">ফাইল/ইমেজ অ্যাটাচমেন্ট ও Custom Field ফিচার পরবর্তী ধাপে আসবে।</p>
</details>

<script>
(function () {
  var price = document.getElementById('wfLeadPrice');
  var discount = document.getElementById('wfLeadDiscount');
  var paid = document.getElementById('wfLeadPaid');
  var total = document.getElementById('wfLeadTotal');
  var due = document.getElementById('wfLeadDue');
  if (!price) return;

  function recalc() {
    var p = parseFloat(price.value) || 0;
    var d = parseFloat(discount.value) || 0;
    var pd = parseFloat(paid.value) || 0;
    var t = Math.max(0, p - d);
    var du = Math.max(0, t - pd);
    total.value = p ? t.toFixed(2) : '';
    due.value = p ? du.toFixed(2) : '';
  }

  [price, discount, paid].forEach(function (el) { el.addEventListener('input', recalc); });
  recalc();
})();
</script>
