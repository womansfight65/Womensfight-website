<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($title) ? \SaasCore\Support\Html::e($title) . ' – ' : '' ?>WF-Lead CRM</title>
<link rel="stylesheet" href="/crm-saas/assets/app.css">
<script>
(function () {
  try {
    var saved = localStorage.getItem('wfCrmTheme');
    if (saved === 'dark' || saved === 'light') {
      document.documentElement.setAttribute('data-theme', saved);
    }
  } catch (e) {}
})();
</script>
</head>
<body>
