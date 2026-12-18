<?php
/**
 * Layout para páginas de autenticação.
 * @var string $childContent
 * @var string|null $title
 * @var string|null $pageScripts
 */
$authTitle = $title ?? 'Autenticação';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?= e(rtrim((string) config('url'), '/')) ?>">
    <title><?= e($authTitle) ?> · SmartExpense</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body data-base-url="<?= e(rtrim((string) config('url'), '/')) ?>"
      data-default-theme="<?= e(\App\Models\Setting::get('theme_default', 'light')) ?>"
      data-flash-error="<?= e((string) (\App\Core\Session::getFlash('error') ?? '')) ?>">
<?= $childContent ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (!empty($pageScripts)): ?><?= $pageScripts ?><?php endif; ?>
</body>
</html>
