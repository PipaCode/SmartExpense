<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Setting;
use App\Services\AuditService;

/**
 * Configurações do sistema.
 */
final class SettingController extends Controller
{
    /** Agrupamento visual das configurações. */
    private const GROUPS = [
        'Identidade' => ['company_name', 'default_currency'],
        'Aprovação de Despesas' => ['approval_threshold_1', 'approval_threshold_2'],
        'Alertas de Orçamento' => ['budget_alert_1', 'budget_alert_2', 'budget_alert_3'],
        'Notificações' => ['notify_on_submit', 'notify_on_decision'],
        'Aparência' => ['theme_default'],
    ];

    public function index(): void
    {
        $rows = Database::select('SELECT key_name, value, type, label FROM system_settings ORDER BY id');
        $byKey = [];
        foreach ($rows as $row) {
            $byKey[$row['key_name']] = $row;
        }

        $groups = [];
        foreach (self::GROUPS as $group => $keys) {
            foreach ($keys as $key) {
                if (isset($byKey[$key])) {
                    $groups[$group][] = $byKey[$key];
                }
            }
        }

        // Configurações existentes mas não catalogadas nos grupos
        $extra = [];
        foreach ($rows as $row) {
            if (!array_key_exists($row['key_name'], $byKey) || $this->inGroups($row['key_name'])) {
                continue;
            }
            $extra[] = $row;
        }
        if ($extra !== []) {
            $groups['Outras'] = $extra;
        }

        $this->view('settings/index', [
            'title'     => 'Configurações',
            'pageTitle' => 'Configurações',
            'groups'    => $groups,
        ]);
    }

    public function update(): void
    {
        $input = $this->request->input('settings', []);
        if (!is_array($input)) {
            $input = [];
        }

        $allowed = array_keys(Setting::all());
        $changed = [];
        foreach ($input as $key => $value) {
            if (!in_array($key, $allowed, true)) {
                continue;
            }
            Setting::set((string) $key, is_scalar($value) ? (string) $value : '');
            $changed[$key] = $value;
        }

        if ($changed !== []) {
            AuditService::log('update', 'settings', null, null, $changed);
        }

        flash('success', 'Configurações actualizadas com sucesso.');
        $this->redirect('settings');
    }

    private function inGroups(string $key): bool
    {
        foreach (self::GROUPS as $keys) {
            if (in_array($key, $keys, true)) {
                return true;
            }
        }
        return false;
    }
}
