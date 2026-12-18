<?php
/**
 * Layout principal da aplicação SmartExpense.
 * @var string $childContent
 * @var string|null $title
 * @var string|null $pageTitle
 * @var string|null $pageSubtitle
 * @var string|null $pageActions  HTML de acções de topo (opcional)
 * @var string|null $contentClass
 */

use App\Models\Notification;

$user = auth()->user();
$unread = $user ? Notification::unreadCount((int) $user['id']) : 0;
$pageTitle = $pageTitle ?? ($title ?? 'Dashboard');
$initials = '';
if ($user) {
    $parts = preg_split('/\s+/', trim((string) $user['name'])) ?: [];
    $initials = strtoupper(substr($parts[0] ?? '', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?= e(rtrim((string) config('url'), '/')) ?>">
    <title><?= e($pageTitle) ?> · SmartExpense</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body data-base-url="<?= e(rtrim((string) config('url'), '/')) ?>"
      data-default-theme="<?= e(\App\Models\Setting::get('theme_default', 'light')) ?>"
      data-flash-success="<?= e((string) (\App\Core\Session::getFlash('success') ?? '')) ?>"
      data-flash-error="<?= e((string) (\App\Core\Session::getFlash('error') ?? '')) ?>">
<div class="app">
    <?php require BASE_PATH . '/resources/views/partials/sidebar.php'; ?>
    <div class="overlay-backdrop"></div>

    <div class="main">
        <?php require BASE_PATH . '/resources/views/partials/topbar.php'; ?>

        <main class="content <?= e($contentClass ?? '') ?>">
            <div class="page-head">
                <div>
                    <div class="breadcrumb">
                        <a href="<?= e(url('dashboard')) ?>">SmartExpense</a>
                        <span>/</span>
                        <span><?= e($pageTitle) ?></span>
                    </div>
                    <h2><?= e($pageTitle) ?></h2>
                    <?php if (!empty($pageSubtitle)): ?><p><?= e($pageSubtitle) ?></p><?php endif; ?>
                </div>
                <?php if (!empty($pageActions)): ?>
                    <div class="flex gap-2 wrap"><?= $pageActions ?></div>
                <?php endif; ?>
            </div>

            <?php if ($msg = \App\Core\Session::get('_errors')): ?>
                <div class="alert alert--error mb-3">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div>
                        <strong>Foram encontrados erros:</strong>
                        <ul style="margin:6px 0 0 16px;">
                            <?php foreach ($msg as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php \App\Core\Session::remove('_errors'); ?>
            <?php endif; ?>

            <?= $childContent ?>
        </main>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (!empty($pageScripts)): ?><?= $pageScripts ?><?php endif; ?>
</body>
</html>
