<?php
/**
 * Página de erro genérica.
 * @var int $code
 * @var string $title
 * @var string $message
 */
$code = $code ?? 500;
$title = $title ?? 'Erro';
$message = $message ?? '';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($code) ?> · <?= e($title) ?> · SmartExpense</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
    <div class="error-page">
        <div>
            <h1><?= e((string) $code) ?></h1>
            <h2 style="font-size:20px;"><?= e($title) ?></h2>
            <p><?= e($message ?: 'Não foi possível processar o seu pedido.') ?></p>
            <a href="<?= e(url('dashboard')) ?>" class="btn btn--primary"><i class="fa-solid fa-house"></i> Voltar ao dashboard</a>
        </div>
    </div>
</body>
</html>
