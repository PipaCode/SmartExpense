-- =====================================================================
-- SmartExpense — Dados iniciais (seed)
-- Executar depois de database.sql.
-- NOTA: o utilizador administrador é criado pelo instalador (bin/install.php)
--       de forma a gerar o hash seguro da palavra-passe com password_hash().
-- =====================================================================

USE `smart_expense`;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Perfis (roles)
-- ---------------------------------------------------------------------
INSERT INTO `roles` (`name`, `slug`, `description`, `is_system`, `level`) VALUES
('Super Administrador',      'super_admin',             'Acesso total ao sistema, gestão de utilizadores, perfis e configurações.', 1, 100),
('Administrador',            'admin',                   'Administração geral, gestão de despesas, orçamentos e utilizadores.',     1, 90),
('Gestor Financeiro',        'gestor_financeiro',       'Gestão financeira, orçamentos, relatórios e aprovação de despesas.',      1, 70),
('Responsável de Departamento','responsavel_departamento','Aprova despesas e acompanha o orçamento do seu departamento.',          1, 50),
('Colaborador',              'colaborador',             'Registo e consulta das suas próprias despesas.',                          1, 20),
('Auditor',                  'auditor',                 'Acesso de leitura a todos os registos e à auditoria.',                    1, 10);

-- ---------------------------------------------------------------------
-- Permissões
-- ---------------------------------------------------------------------
INSERT INTO `permissions` (`name`, `slug`, `module`, `description`) VALUES
-- Dashboard
('Ver dashboard',            'dashboard.view',        'dashboard',    'Aceder ao painel principal e indicadores.'),
-- Utilizadores
('Ver utilizadores',         'users.view',            'users',        'Listar e consultar utilizadores.'),
('Criar utilizadores',       'users.create',          'users',        'Registar novos utilizadores.'),
('Editar utilizadores',      'users.edit',            'users',        'Editar dados de utilizadores.'),
('Eliminar utilizadores',    'users.delete',          'users',        'Remover utilizadores.'),
('Atribuir perfis',          'users.assign_roles',    'users',        'Atribuir perfis e permissões a utilizadores.'),
-- Perfis
('Ver perfis',               'roles.view',            'roles',        'Consultar perfis e permissões.'),
('Gerir perfis',             'roles.manage',          'roles',        'Criar e editar perfis e permissões.'),
-- Despesas
('Ver despesas',             'expenses.view',         'expenses',     'Consultar as despesas próprias.'),
('Ver todas as despesas',    'expenses.view_all',     'expenses',     'Consultar despesas de todos os utilizadores.'),
('Criar despesas',           'expenses.create',       'expenses',     'Registar novas despesas.'),
('Editar despesas',          'expenses.edit',         'expenses',     'Editar despesas autorizadas.'),
('Eliminar despesas',        'expenses.delete',       'expenses',     'Eliminar despesas (com registo de auditoria).'),
('Aprovar despesas',         'expenses.approve',      'expenses',     'Aprovar ou rejeitar despesas.'),
('Exportar despesas',        'expenses.export',       'expenses',     'Exportar listagens de despesas.'),
-- Categorias
('Ver categorias',           'categories.view',       'categories',   'Consultar categorias e subcategorias.'),
('Gerir categorias',         'categories.manage',     'categories',   'Criar e editar categorias e subcategorias.'),
-- Fornecedores
('Ver fornecedores',         'suppliers.view',        'suppliers',    'Consultar fornecedores.'),
('Gerir fornecedores',       'suppliers.manage',      'suppliers',    'Criar e editar fornecedores.'),
-- Receitas
('Ver receitas',             'income.view',           'income',       'Consultar receitas.'),
('Gerir receitas',           'income.manage',         'income',       'Registar e editar receitas.'),
-- Orçamentos
('Ver orçamentos',           'budgets.view',          'budgets',      'Consultar orçamentos e execução.'),
('Gerir orçamentos',         'budgets.manage',        'budgets',      'Criar e editar orçamentos.'),
-- Departamentos e centros de custo
('Ver departamentos',        'departments.view',      'departments',  'Consultar departamentos.'),
('Gerir departamentos',      'departments.manage',    'departments',  'Criar e editar departamentos.'),
('Gerir centros de custo',   'cost_centers.manage',   'departments',  'Criar e editar centros de custo.'),
-- Aprovações
('Ver aprovações',           'approvals.view',        'approvals',    'Consultar fila de aprovações.'),
('Decidir aprovações',       'approvals.decide',      'approvals',    'Aprovar ou rejeitar despesas submetidas.'),
-- Relatórios
('Ver relatórios',           'reports.view',          'reports',      'Aceder à área de relatórios e análise financeira.'),
('Exportar relatórios',      'reports.export',        'reports',      'Exportar relatórios em PDF e Excel.'),
-- Notificações
('Ver notificações',         'notifications.view',    'notifications','Aceder ao centro de notificações.'),
-- Auditoria
('Ver auditoria',            'audit.view',            'audit',        'Consultar registos de auditoria.'),
-- Configurações
('Gerir configurações',      'settings.manage',       'settings',     'Configurar parâmetros do sistema.');

-- ---------------------------------------------------------------------
-- Perfis -> Permissões
-- ---------------------------------------------------------------------
-- Super Administrador: todas as permissões
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p WHERE r.slug = 'super_admin';

-- Administrador: todas excepto gestão de perfis e configurações do sistema
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p
WHERE r.slug = 'admin' AND p.slug NOT IN ('roles.manage', 'settings.manage');

-- Gestor Financeiro
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p
WHERE r.slug = 'gestor_financeiro' AND p.slug IN (
    'dashboard.view','expenses.view','expenses.view_all','expenses.create','expenses.edit',
    'expenses.approve','expenses.export','categories.view','suppliers.view','suppliers.manage',
    'income.view','income.manage','budgets.view','budgets.manage','departments.view',
    'cost_centers.manage','approvals.view','approvals.decide','reports.view','reports.export',
    'notifications.view','audit.view'
);

-- Responsável de Departamento
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p
WHERE r.slug = 'responsavel_departamento' AND p.slug IN (
    'dashboard.view','expenses.view','expenses.view_all','expenses.create','expenses.edit',
    'expenses.approve','expenses.export','categories.view','suppliers.view','budgets.view',
    'departments.view','approvals.view','approvals.decide','reports.view','reports.export',
    'notifications.view'
);

-- Colaborador
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p
WHERE r.slug = 'colaborador' AND p.slug IN (
    'dashboard.view','expenses.view','expenses.create','expenses.edit',
    'categories.view','suppliers.view','notifications.view'
);

-- Auditor: leitura total + auditoria
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p
WHERE r.slug = 'auditor' AND p.slug IN (
    'dashboard.view','expenses.view','expenses.view_all','categories.view','suppliers.view',
    'income.view','budgets.view','departments.view','approvals.view','reports.view',
    'reports.export','notifications.view','audit.view','users.view','roles.view'
);

-- ---------------------------------------------------------------------
-- Moedas
-- ---------------------------------------------------------------------
INSERT INTO `currencies` (`code`, `name`, `symbol`, `exchange_to_aoa`, `is_default`) VALUES
('AOA', 'Kwanza Angolano', 'Kz', 1.000000, 1),
('USD', 'Dólar Americano', '$',  920.000000, 0),
('EUR', 'Euro',            '€', 1000.000000, 0);

-- ---------------------------------------------------------------------
-- Métodos de pagamento
-- ---------------------------------------------------------------------
INSERT INTO `payment_methods` (`name`) VALUES
('Dinheiro'),('Transferência Bancária'),('Multicaixa'),('Cartão de Crédito'),
('Cartão de Débito'),('Cheque'),('Depósito'),('Outro');

-- ---------------------------------------------------------------------
-- Categorias e subcategorias
-- ---------------------------------------------------------------------
INSERT INTO `categories` (`name`, `color`, `icon`, `description`, `status`) VALUES
('Alimentação',            '#F59E0B', 'utensils',        'Refeições, cafetaria e géneros alimentares.', 'active'),
('Transporte',             '#2563EB', 'car',             'Deslocações, táxis e transporte público.',    'active'),
('Combustível',            '#DC2626', 'fuel',            'Combustível e lubrificantes.',                'active'),
('Comunicação',            '#7C3AED', 'wifi',            'Telefone, internet e comunicações.',          'active'),
('Energia e Água',         '#0891B2', 'bolt',            'Electricidade, água e saneamento.',           'active'),
('Renda e Instalações',    '#0F766E', 'building',        'Arrendamentos e instalações.',                'active'),
('Material de Escritório', '#64748B', 'pen-tool',        'Consumíveis e material de escritório.',       'active'),
('Equipamentos',           '#1E293B', 'cpu',             'Equipamentos e hardware.',                    'active'),
('Manutenção',             '#B45309', 'wrench',          'Manutenção e reparações.',                    'active'),
('Viagens e Alojamento',   '#0EA5E9', 'plane',           'Viagens, hotel e ajudas de custo.',           'active'),
('Saúde',                  '#16A34A', 'heart-pulse',     'Serviços de saúde e seguros.',                'active'),
('Formação',               '#9333EA', 'graduation-cap',  'Formação e desenvolvimento.',                 'active'),
('Marketing',              '#DB2777', 'megaphone',       'Publicidade e marketing.',                    'active'),
('Serviços Externos',      '#475569', 'briefcase',       'Consultoria e serviços contratados.',         'active'),
('Outros',                 '#94A3B8', 'circle-ellipsis', 'Despesas não categorizadas.',                 'active');

-- Subcategorias
INSERT INTO `subcategories` (`category_id`, `name`) VALUES
((SELECT id FROM categories WHERE name='Alimentação' LIMIT 1), 'Refeições de trabalho'),
((SELECT id FROM categories WHERE name='Alimentação' LIMIT 1), 'Cafetaria'),
((SELECT id FROM categories WHERE name='Transporte' LIMIT 1), 'Táxi'),
((SELECT id FROM categories WHERE name='Transporte' LIMIT 1), 'Transporte público'),
((SELECT id FROM categories WHERE name='Combustível' LIMIT 1), 'Gasolina'),
((SELECT id FROM categories WHERE name='Combustível' LIMIT 1), 'Gasóleo'),
((SELECT id FROM categories WHERE name='Comunicação' LIMIT 1), 'Internet'),
((SELECT id FROM categories WHERE name='Comunicação' LIMIT 1), 'Telefone móvel'),
((SELECT id FROM categories WHERE name='Equipamentos' LIMIT 1), 'Computadores'),
((SELECT id FROM categories WHERE name='Equipamentos' LIMIT 1), 'Periféricos'),
((SELECT id FROM categories WHERE name='Viagens e Alojamento' LIMIT 1), 'Alojamento'),
((SELECT id FROM categories WHERE name='Viagens e Alojamento' LIMIT 1), 'Passagens');

-- ---------------------------------------------------------------------
-- Departamentos
-- ---------------------------------------------------------------------
INSERT INTO `departments` (`name`, `code`, `description`, `status`) VALUES
('Direcção Geral',        'DGE',  'Direcção e administração da organização.',   'active'),
('Financeiro',            'FIN',  'Contabilidade, tesouraria e controlo.',      'active'),
('Recursos Humanos',      'RH',   'Gestão de pessoas e formação.',              'active'),
('Tecnologias de Informação','TI','Sistemas, infraestrutura e suporte.',        'active'),
('Comercial',             'COM',  'Vendas e relações com clientes.',            'active'),
('Operações',             'OPS',  'Operações e logística.',                     'active');

-- ---------------------------------------------------------------------
-- Centros de custo
-- ---------------------------------------------------------------------
INSERT INTO `cost_centers` (`name`, `code`, `department_id`, `budget_limit`, `status`) VALUES
('Operações Gerais',   'CC-001', (SELECT id FROM departments WHERE code='OPS' LIMIT 1), 5000000.00, 'active'),
('Projectos TI',       'CC-002', (SELECT id FROM departments WHERE code='TI'  LIMIT 1), 3500000.00, 'active'),
('Administrativo',     'CC-003', (SELECT id FROM departments WHERE code='FIN' LIMIT 1), 2000000.00, 'active'),
('Comercial e Vendas', 'CC-004', (SELECT id FROM departments WHERE code='COM' LIMIT 1), 2500000.00, 'active');

-- ---------------------------------------------------------------------
-- Fornecedores
-- ---------------------------------------------------------------------
INSERT INTO `suppliers` (`name`, `nif`, `contact_name`, `phone`, `email`, `address`, `service_type`, `status`) VALUES
('Sonangol Comercial', '5417000000', 'Serviço ao Cliente', '+244 222 000 000', 'clientes@sonangol.co.ao', 'Luanda, Angola', 'Combustível',        'active'),
('Unitel S.A.',        '5401000000', 'Apoio Empresarial',  '+244 923 000 000', 'empresas@unitel.co.ao',   'Luanda, Angola', 'Comunicações',       'active'),
('Papelaria Central',  '5002000000', 'Comercial',          '+244 222 111 111', 'vendas@papelariacentral.ao','Luanda, Angola','Material de Escritório','active'),
('TechStore Angola',   '5103000000', 'Vendas',             '+244 923 222 222', 'vendas@techstore.ao',     'Luanda, Angola', 'Equipamentos',        'active');

-- ---------------------------------------------------------------------
-- Configurações do sistema
-- ---------------------------------------------------------------------
INSERT INTO `system_settings` (`key_name`, `value`, `type`, `label`) VALUES
('company_name',            'SmartExpense',        'string', 'Nome da empresa'),
('default_currency',        'AOA',                 'string', 'Moeda padrão'),
('approval_threshold_1',    '500000',              'number', 'Limite para 1º nível de aprovação (AOA)'),
('approval_threshold_2',    '2000000',             'number', 'Limite para 2º nível de aprovação (AOA)'),
('budget_alert_1',          '70',                  'number', 'Alerta de orçamento nível 1 (%)'),
('budget_alert_2',          '85',                  'number', 'Alerta de orçamento nível 2 (%)'),
('budget_alert_3',          '100',                 'number', 'Alerta de orçamento nível 3 (%)'),
('notify_on_submit',        '1',                   'bool',   'Notificar responsáveis em novas submissões'),
('notify_on_decision',      '1',                   'bool',   'Notificar colaboradores sobre decisões'),
('theme_default',           'light',               'string', 'Tema por defeito (light/dark)');

SET FOREIGN_KEY_CHECKS = 1;
