<?php $title = 'Create account'; require __DIR__ . '/partials/layout-head.php'; ?>
<main class="auth-page">
  <h1>WF-Lead CRM</h1>
  <?php if (!empty($error)): ?>
    <p class="error"><?= \SaasCore\Support\Html::e($error) ?></p>
  <?php endif; ?>
  <form method="post" action="/crm-saas/register">
    <input type="hidden" name="csrf_token" value="<?= \SaasCore\Support\Html::e($auth->csrfToken()) ?>">
    <label>Name<input type="text" name="name" required></label>
    <label>Email<input type="email" name="email" required></label>
    <label>Password<input type="password" name="password" minlength="8" required></label>
    <button type="submit">Create account</button>
  </form>
  <p><a href="/crm-saas/login">Log in instead</a></p>
</main>
</body>
</html>
