<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Motor de templates simples com suporte a layouts e secções.
 */
final class View
{
    /** @var array<string,mixed> */
    private static array $shared = [];

    private string $layout = '';

    public function __construct(private string $viewPath)
    {
    }

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    /**
     * Renderiza uma view dentro de um layout.
     * @param array<string,mixed> $data
     */
    public static function render(string $view, array $data = [], string $layout = 'layouts/app'): string
    {
        $instance = new self($view);
        $instance->layout = $layout;
        $content = $instance->renderView($view, array_merge(self::$shared, $data));
        return $content;
    }

    /**
     * @param array<string,mixed> $data
     */
    private function renderView(string $view, array $data): string
    {
        $file = BASE_PATH . '/resources/views/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View não encontrada: {$view}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;

        if ($this->layout === '') {
            return (string) ob_get_clean();
        }

        // Renderizar a view filha e injectar no layout
        $childContent = (string) ob_get_clean();
        $layoutFile = BASE_PATH . '/resources/views/' . str_replace('.', '/', $this->layout) . '.php';
        if (!is_file($layoutFile)) {
            return $childContent;
        }
        ob_start();
        require $layoutFile;
        return (string) ob_get_clean();
    }

    /**
     * Renderiza apenas o conteúdo da view (sem layout) — útil para parciais.
     * @param array<string,mixed> $data
     */
    public static function partial(string $view, array $data = []): string
    {
        $instance = new self($view);
        return $instance->renderView($view, array_merge(self::$shared, $data));
    }
}
