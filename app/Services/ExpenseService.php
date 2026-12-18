<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\Currency;
use App\Models\Expense;
use App\Models\Setting;
use App\Models\User;

/**
 * Lógica de negócio do ciclo de vida das despesas e do fluxo de aprovação.
 */
final class ExpenseService
{
    /**
     * Cria uma despesa (em rascunho) e respectivos anexos.
     * @param array<string,mixed> $input
     * @param array<string,mixed> $files
     */
    public static function create(int $userId, array $input, array $files = []): int
    {
        return Database::transaction(function () use ($userId, $input, $files) {
            $expenseId = Database::insert('expenses', self::prepareData($userId, $input, true));

            self::storeAttachments($expenseId, $files, $userId);
            AuditService::log('create', 'expenses', $expenseId, null, ['code' => $input['code'] ?? null]);

            return $expenseId;
        });
    }

    /**
     * Actualiza uma despesa existente (apenas em estados editáveis).
     * @param array<string,mixed> $input
     * @param array<string,mixed> $files
     */
    public static function update(int $expenseId, array $input, array $files = []): void
    {
        $expense = Expense::find($expenseId);
        if (!$expense) {
            throw new \RuntimeException('Despesa não encontrada.');
        }

        Database::transaction(function () use ($expense, $input, $files, $expenseId) {
            $data = self::prepareData((int) $expense['user_id'], $input, false);
            Database::update('expenses', $data, ['id' => $expenseId]);
            self::storeAttachments($expenseId, $files, (int) $expense['user_id']);
            AuditService::log('update', 'expenses', $expenseId, $expense, $data);
        });
    }

    /**
     * Prepara os dados normalizados da despesa.
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    private static function prepareData(int $userId, array $input, bool $isNew): array
    {
        $currency = strtoupper((string) ($input['currency'] ?? config('currency.default', 'AOA')));
        $amount = (float) ($input['amount'] ?? 0);

        $rate = 1.0;
        if ($currency !== 'AOA') {
            $currencyRow = Currency::find($currency);
            $rate = $currencyRow ? (float) $currencyRow['exchange_to_aoa'] : 1.0;
        }

        $data = [
            'description'       => trim((string) ($input['description'] ?? '')),
            'category_id'       => !empty($input['category_id']) ? (int) $input['category_id'] : null,
            'subcategory_id'    => !empty($input['subcategory_id']) ? (int) $input['subcategory_id'] : null,
            'amount'            => $amount,
            'currency'          => $currency,
            'exchange_rate'     => $rate,
            'amount_aoa'        => round($amount * $rate, 2),
            'expense_date'      => (string) ($input['expense_date'] ?? date('Y-m-d')),
            'department_id'     => !empty($input['department_id']) ? (int) $input['department_id'] : null,
            'cost_center_id'    => !empty($input['cost_center_id']) ? (int) $input['cost_center_id'] : null,
            'payment_method_id' => !empty($input['payment_method_id']) ? (int) $input['payment_method_id'] : null,
            'supplier_id'       => !empty($input['supplier_id']) ? (int) $input['supplier_id'] : null,
            'invoice_number'    => trim((string) ($input['invoice_number'] ?? '')) ?: null,
            'notes'             => trim((string) ($input['notes'] ?? '')) ?: null,
        ];

        if ($isNew) {
            $data['code']    = Expense::generateCode();
            $data['user_id'] = $userId;
            $data['status']  = 'rascunho';
        }

        return $data;
    }

    /**
     * Guarda anexos associados a uma despesa.
     * @param array<string,mixed> $files
     */
    private static function storeAttachments(int $expenseId, array $files, int $userId): void
    {
        if (!isset($files['attachments'])) {
            return;
        }

        $entry = $files['attachments'];
        // Normalizar para lista de ficheiros
        if (!is_array($entry['name'])) {
            $entry = array_map(static fn ($v) => [$v], $entry);
        }

        $count = is_array($entry['name']) ? count($entry['name']) : 0;
        for ($i = 0; $i < $count; $i++) {
            $file = [
                'name'     => $entry['name'][$i],
                'type'     => $entry['type'][$i],
                'tmp_name' => $entry['tmp_name'][$i],
                'error'    => $entry['error'][$i],
                'size'     => $entry['size'][$i],
            ];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $result = UploadService::store($file, 'expenses/' . $expenseId);
            if ($result['success']) {
                Database::insert('expense_attachments', [
                    'expense_id'    => $expenseId,
                    'original_name' => $result['meta']['original_name'],
                    'stored_name'   => $result['meta']['stored_name'],
                    'mime_type'     => $result['meta']['mime_type'],
                    'size_bytes'    => $result['meta']['size_bytes'],
                    'uploaded_by'   => $userId,
                ]);
            } else {
                Logger::warning('Anexo rejeitado: ' . ($result['error'] ?? 'erro desconhecido'));
            }
        }
    }

    /**
     * Submete uma despesa para aprovação e gera a respectiva cadeia.
     */
    public static function submit(int $expenseId): void
    {
        $expense = Expense::find($expenseId);
        if (!$expense) {
            throw new \RuntimeException('Despesa não encontrada.');
        }
        if (!in_array($expense['status'], ['rascunho', 'rejeitada'], true)) {
            throw new \RuntimeException('Apenas despesas em rascunho ou rejeitadas podem ser submetidas.');
        }

        Database::transaction(function () use ($expense, $expenseId) {
            Database::update('expenses', [
                'status'       => 'pendente',
                'submitted_at' => date('Y-m-d H:i:s'),
            ], ['id' => $expenseId]);

            Database::delete('expense_approvals', ['expense_id' => $expenseId]);

            $levels = self::requiredLevels((float) $expense['amount_aoa']);
            for ($level = 1; $level <= $levels; $level++) {
                Database::insert('expense_approvals', [
                    'expense_id' => $expenseId,
                    'level'      => $level,
                    'decision'   => 'pendente',
                ]);
            }

            AuditService::log('submit', 'expenses', $expenseId, ['status' => $expense['status']], ['status' => 'pendente']);

            // Notificar responsáveis
            $approvers = self::approversFor(1, (int) ($expense['department_id'] ?? 0) ?: null);
            NotificationService::notifyMany(
                $approvers,
                'expense_submitted',
                'Nova despesa para aprovação',
                sprintf('%s — %s (%s)', $expense['code'], $expense['description'], money((float) $expense['amount_aoa'], 'AOA')),
                url('approvals')
            );
        });
    }

    /**
     * Aprova o nível actualmente pendente de uma despesa.
     */
    public static function approve(int $expenseId, int $approverId): void
    {
        self::decide($expenseId, $approverId, 'aprovada', null);
    }

    public static function reject(int $expenseId, int $approverId, string $reason): void
    {
        self::decide($expenseId, $approverId, 'rejeitada', $reason);
    }

    private static function decide(int $expenseId, int $approverId, string $decision, ?string $reason): void
    {
        $expense = Expense::find($expenseId);
        if (!$expense || $expense['status'] !== 'pendente') {
            throw new \RuntimeException('Despesa não está disponível para decisão.');
        }

        Database::transaction(function () use ($expense, $expenseId, $approverId, $decision, $reason) {
            $pending = Database::selectOne(
                'SELECT * FROM expense_approvals
                 WHERE expense_id = ? AND decision = "pendente"
                 ORDER BY level ASC LIMIT 1',
                [$expenseId]
            );
            if (!$pending) {
                throw new \RuntimeException('Não existem aprovações pendentes.');
            }

            Database::update('expense_approvals', [
                'approver_id' => $approverId,
                'decision'    => $decision,
                'reason'      => $reason,
                'decided_at'  => date('Y-m-d H:i:s'),
            ], ['id' => $pending['id']]);

            if ($decision === 'rejeitada') {
                Database::update('expenses', ['status' => 'rejeitada'], ['id' => $expenseId]);
                $newStatus = 'rejeitada';
            } else {
                $remaining = (int) Database::scalar(
                    'SELECT COUNT(*) FROM expense_approvals WHERE expense_id = ? AND decision = "pendente"',
                    [$expenseId]
                );
                if ($remaining === 0) {
                    Database::update('expenses', [
                        'status'      => 'aprovada',
                        'approved_at' => date('Y-m-d H:i:s'),
                    ], ['id' => $expenseId]);
                    $newStatus = 'aprovada';
                } else {
                    $newStatus = 'pendente';
                }
            }

            AuditService::log(
                $decision === 'aprovada' ? 'approve' : 'reject',
                'expenses',
                $expenseId,
                ['status' => 'pendente'],
                ['status' => $newStatus, 'reason' => $reason]
            );

            NotificationService::notify(
                (int) $expense['user_id'],
                'expense_' . $decision,
                $decision === 'aprovada' ? 'Despesa aprovada' : 'Despesa rejeitada',
                sprintf(
                    'A despesa %s foi %s.%s',
                    $expense['code'],
                    $decision === 'aprovada' ? 'aprovada' : 'rejeitada',
                    $reason ? ' Motivo: ' . $reason : ''
                ),
                url('expenses/' . $expenseId)
            );

            if ($newStatus === 'aprovada') {
                BudgetService::evaluateAlerts($expense);
            }
        });
    }

    public static function markPaid(int $expenseId): void
    {
        $expense = Expense::find($expenseId);
        if (!$expense || $expense['status'] !== 'aprovada') {
            throw new \RuntimeException('Apenas despesas aprovadas podem ser marcadas como pagas.');
        }
        Database::update('expenses', [
            'status'  => 'paga',
            'paid_at' => date('Y-m-d H:i:s'),
        ], ['id' => $expenseId]);
        AuditService::log('mark_paid', 'expenses', $expenseId, null, ['status' => 'paga']);
    }

    public static function cancel(int $expenseId): void
    {
        $expense = Expense::find($expenseId);
        if (!$expense) {
            throw new \RuntimeException('Despesa não encontrada.');
        }
        if (in_array($expense['status'], ['paga', 'cancelada'], true)) {
            throw new \RuntimeException('Esta despesa não pode ser cancelada.');
        }
        Database::update('expenses', ['status' => 'cancelada'], ['id' => $expenseId]);
        AuditService::log('cancel', 'expenses', $expenseId, ['status' => $expense['status']], ['status' => 'cancelada']);
    }

    /**
     * Determina o número de níveis de aprovação com base nos limites configurados.
     */
    public static function requiredLevels(float $amountAoa): int
    {
        $threshold1 = (float) (Setting::get('approval_threshold_1', '500000'));
        $threshold2 = (float) (Setting::get('approval_threshold_2', '2000000'));

        if ($amountAoa <= $threshold1) {
            return 1;
        }
        if ($amountAoa <= $threshold2) {
            return 2;
        }
        return 3;
    }

    /**
     * Devolve os IDs de utilizadores que podem decidir um dado nível.
     * @return array<int,int>
     */
    public static function approversFor(int $level, ?int $departmentId): array
    {
        if ($level === 1) {
            return array_map('intval', array_column(User::approvers($departmentId), 'id'));
        }
        // Nível 2: gestores financeiros e administradores
        $rows = Database::select(
            'SELECT DISTINCT u.id FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE r.slug IN ("gestor_financeiro","admin","super_admin") AND u.status = "active"'
        );
        return array_map('intval', array_column($rows, 'id'));
    }

    /** Utilizadores autorizados a decidir o nível pendente actual de uma despesa. */
    public static function canDecide(array $expense, int $userId, bool $canApprove): bool
    {
        if (!$canApprove) {
            return false;
        }
        $pending = Database::selectOne(
            'SELECT * FROM expense_approvals WHERE expense_id = ? AND decision = "pendente" ORDER BY level ASC LIMIT 1',
            [$expense['id']]
        );
        if (!$pending) {
            return false;
        }
        return in_array($userId, self::approversFor((int) $pending['level'], (int) ($expense['department_id'] ?? 0) ?: null), true);
    }
}
