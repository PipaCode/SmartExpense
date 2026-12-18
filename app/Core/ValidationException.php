<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Excepção lançada quando a validação de dados falha.
 */
final class ValidationException extends \RuntimeException
{
    /** @param array<string,string> $errors @param array<string,mixed> $input */
    public function __construct(
        public readonly array $errors,
        public readonly array $input = []
    ) {
        parent::__construct('Erro de validação.');
    }
}
