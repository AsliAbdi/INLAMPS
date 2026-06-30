<?php
/**
 * INLAPMS – Shared HTML Header Template
 * Usage: include with $pageTitle set beforehand
 */
$pageTitle = $pageTitle ?? APP_NAME;
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= csrfToken() ?>">
  <title><?= htmlspecialchars($pageTitle) ?> – <?= APP_NAME ?></title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <!-- Custom CSS -->
  <link href="<?= asset('css/inlapms.css') ?>" rel="stylesheet">
</head>
<body>

<?php if ($flash): ?>
<!-- Flash message rendered via JS below -->
<script>
  window.__flash = { type: <?= json_encode($flash['type']) ?>, message: <?= json_encode($flash['message']) ?> };
</script>
<?php endif; ?>