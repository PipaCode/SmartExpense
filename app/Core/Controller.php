<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Controlador base com utilitários de resposta.
 */
abstract class Controller
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Renderiza uma view com layout.
     * @param array<string,mixed> $data
     */
    protected function view(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        echo View::render($view, $data, $layout);
    }

    /**
     * Devolve uma resposta JSON.
     * @param array<string,mixed> $data
     */
    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function redirect(string $path): never
    {
        redirect($path);
    }

    /**
     * Redireciona de volta guardando os dados do formulário e os erros.
     * @param array<string,string> $errors
     * @param array<string,mixed>  $input
     */
    protected function backWithErrors(array $errors, array $input = []): never
    {
        Session::set('_old', $input);
        Session::set('_errors', $errors);
        back();
    }

    /**
     * Valida os dados do pedido.
     * @param array<string,mixed>  $data
     * @param array<string,string> $rules
     * @param array<string,string> $labels
     * @return array<string,mixed> dados válidos
     */
    protected function validate(array $data, array $rules, array $labels = []): array
    {
        $validator = Validator::make($data, $rules, $labels);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $data);
        }
        return $data;
    }
}
