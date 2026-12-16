<?php $title = 'Create workspace'; require __DIR__ . '/partials/layout-head.php'; ?>
<main class="auth-page">
  <h1>Create your workspace</h1>
  <p>A workspace keeps your leads, team and subscription separate from other accounts.</p>
  <?php if (!empty($error)): ?>
    <p class="error"><?= \SaasCore\Support\Html::e($error) ?></p>
  <?php endif; ?>
  <form method="post" action="/crm-saas/onboarding">
    <input type="hidden" name="csrf_token" value="<?= \SaasCore\Support\Html::e($auth->csrfToken()) ?>">
    <label>Workspace name<input type="text" name="workspace_name" required></label>
    <button type="submit">Create workspace</button>
  </form>
</main>
</body>
</html>
