<?php

declare(strict_types=1);

/**
 * SmartExpense — Ponto de entrada na Vercel.
 *
 * O runtime `vercel-php` executa este ficheiro como serverless function.
 * Todo o tráfego (excepto ficheiros estáticos) é encaminhado para o
 * controlador frontal da aplicação em `public/index.php`.
 */

require __DIR__ . '/../public/index.php';
