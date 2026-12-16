<?php $title = 'Log in'; require __DIR__ . '/partials/layout-head.php'; ?>
<main class="auth-page">
  <h1>WF-Lead CRM</h1>
  <?php if (!empty($error)): ?>
    <p class="error"><?= \SaasCore\Support\Html::e($error) ?></p>
  <?php endif; ?>
  <form method="post" action="/crm-saas/login">
    <input type="hidden" name="csrf_token" value="<?= \SaasCore\Support\Html::e($auth->csrfToken()) ?>">
    <label>Email<input type="email" name="email" required></label>
    <label>Password<input type="password" name="password" required></label>
    <button type="submit">Log in</button>
  </form>
  <p><a href="/crm-saas/register">Create an account</a></p>
</main>
</body>
</html>
