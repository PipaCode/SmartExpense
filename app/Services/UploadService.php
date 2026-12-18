<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Validação e armazenamento seguro de ficheiros carregados.
 */
final class UploadService
{
    /**
     * Guarda um ficheiro carregado no directório de uploads.
     * @param array<string,mixed> $file entrada de $_FILES
     * @return array{success:bool,error?:string,meta?:array<string,mixed>}
     */
    public static function store(array $file, string $subdir = ''): array
    {
        $cfg = config('uploads');

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Falha no carregamento do ficheiro (código ' . ($file['error'] ?? '?') . ').'];
        }

        if (($file['size'] ?? 0) > $cfg['max_size']) {
            return ['success' => false, 'error' => 'O ficheiro excede o tamanho máximo permitido (' . round($cfg['max_size'] / 1048576, 1) . ' MB).'];
        }

        $originalName = (string) ($file['name'] ?? 'ficheiro');
        $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, $cfg['allowed_ext'], true)) {
            return ['success' => false, 'error' => 'Tipo de ficheiro não permitido. Extensões aceites: ' . implode(', ', $cfg['allowed_ext']) . '.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        if (!in_array($mime, $cfg['allowed_mimes'], true)) {
            return ['success' => false, 'error' => 'O conteúdo do ficheiro não corresponde a um formato permitido.'];
        }

        $dir = rtrim($cfg['path'], '/') . ($subdir !== '' ? '/' . trim($subdir, '/') : '');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            return ['success' => false, 'error' => 'Não foi possível preparar o directório de armazenamento.'];
        }

        $storedName = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $storedName)) {
            return ['success' => false, 'error' => 'Não foi possível guardar o ficheiro.'];
        }

        return [
            'success' => true,
            'meta' => [
                'original_name' => $originalName,
                'stored_name'   => ($subdir !== '' ? trim($subdir, '/') . '/' : '') . $storedName,
                'mime_type'     => $mime,
                'size_bytes'    => (int) $file['size'],
            ],
        ];
    }

    public static function absolutePath(string $storedName): string
    {
        return rtrim((string) config('uploads.path'), '/') . '/' . ltrim($storedName, '/');
    }

    public static function exists(string $storedName): bool
    {
        return is_file(self::absolutePath($storedName));
    }
}
