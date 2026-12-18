<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Validação de dados no servidor.
 */
final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];

    /** @var array<string,mixed> */
    private array $data;

    /** @var array<string,array<int,string>> */
    private array $labels = [];

    /**
     * @param array<string,mixed> $data
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * @param array<string,string> $rules  ex.: ['email' => 'required|email']
     * @param array<string,string> $labels rótulos legíveis por campo
     */
    public static function make(array $data, array $rules, array $labels = []): self
    {
        $validator = new self($data);
        foreach ($rules as $field => $ruleString) {
            $validator->validateField($field, explode('|', $ruleString), $labels[$field] ?? $field);
        }
        return $validator;
    }

    private function validateField(string $field, array $rules, string $label): void
    {
        $value = $this->data[$field] ?? null;
        $isEmpty = $value === null || $value === '' || (is_array($value) && $value === []);

        foreach ($rules as $rule) {
            if ($rule === '') {
                continue;
            }
            [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

            // Campos opcionais só são validados se preenchidos (excepto required)
            if ($name !== 'required' && $isEmpty) {
                continue;
            }

            $failed = match ($name) {
                'required' => $isEmpty,
                'email'    => !filter_var((string) $value, FILTER_VALIDATE_EMAIL),
                'numeric'  => !is_numeric($value),
                'integer'  => filter_var($value, FILTER_VALIDATE_INT) === false,
                'min'      => is_numeric($value) ? ((float) $value < (float) $param) : (mb_strlen((string) $value) < (int) $param),
                'max'      => is_numeric($value) ? ((float) $value > (float) $param) : (mb_strlen((string) $value) > (int) $param),
                'date'     => strtotime((string) $value) === false,
                'in'       => !in_array((string) $value, explode(',', (string) $param), true),
                'confirmed' => ($this->data[$field . '_confirmation'] ?? null) !== $value,
                'password' => !self::isStrongPassword((string) $value),
                default    => false,
            };

            if ($failed) {
                $this->errors[$field] = $this->message($name, $label, $param);
                break;
            }
        }
    }

    private function message(string $rule, string $label, ?string $param): string
    {
        return match ($rule) {
            'required' => "O campo {$label} é obrigatório.",
            'email'    => "O campo {$label} deve ser um email válido.",
            'numeric'  => "O campo {$label} deve ser numérico.",
            'integer'  => "O campo {$label} deve ser um número inteiro.",
            'min'      => "O campo {$label} deve ter no mínimo {$param} caracteres/valor.",
            'max'      => "O campo {$label} deve ter no máximo {$param} caracteres/valor.",
            'date'     => "O campo {$label} deve conter uma data válida.",
            'in'       => "O valor do campo {$label} é inválido.",
            'confirmed' => "A confirmação do campo {$label} não coincide.",
            'password' => "A palavra-passe deve ter no mínimo 8 caracteres, incluindo maiúscula, minúscula, número e símbolo.",
            default    => "O campo {$label} é inválido.",
        };
    }

    public static function isStrongPassword(string $password): bool
    {
        return (bool) preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $password);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string,string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors === [] ? null : reset($this->errors);
    }
}
