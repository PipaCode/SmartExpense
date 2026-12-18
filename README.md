# SmartExpense

**Gestão inteligente, controlo financeiro e decisões melhores.**

Sistema completo de **Gestão Inteligente de Despesas** para uso empresarial, com
arquitectura MVC, autenticação segura, controlo de despesas e receitas,
orçamentos, centros de custo, fluxo de aprovação, anexos de comprovativos,
relatórios (PDF/Excel), dashboards interactivos, notificações, auditoria e
controlo de acesso baseado em funções (RBAC).

---

## 1. Tecnologias

- **PHP 8.1+** (testado em PHP 8.2)
- **MySQL 8+** (ou MariaDB 10.4+)
- **HTML5, CSS3 e JavaScript** (vanilla)
- **Chart.js**, **Font Awesome**, **SweetAlert2**
- **PDO** com *prepared statements* (sem ORM/Node/React — conforme requisitos)

---

## 2. Requisitos

- Apache + PHP 8.1+ com extensões `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`
- MySQL 8+ / MariaDB
- (XAMPP é suficiente)

---

## 3. Estrutura do projecto

```
smart-expense/
├── app/
│   ├── Controllers/     # Controladores (web) + Api/
│   ├── Core/            # Router, Database, Model, View, Auth, Csrf, Validator...
│   ├── Helpers/         # Env, StatusBadge, funções globais
│   ├── Middleware/      # Auth, Guest, Csrf, Permission
│   ├── Models/          # Modelos de dados
│   └── Services/        # Regras de negócio (Expense, Budget, Dashboard, ...)
├── bin/install.php      # Instalador (base de dados + administrador)
├── config/              # app.php, database.php
├── database/            # database.sql, seeds.sql
├── public/              # Front controller + assets (CSS/JS)
├── resources/views/     # Templates (layouts, partials, módulos)
├── routes/              # web.php, api.php
├── storage/             # uploads/, logs/ e sessions/
├── router.php           # Router para o servidor embutido do PHP (dev)
├── .env.example
└── README.md
```

---

## 4. Instalação (XAMPP / ambiente PHP equivalente)

### 4.1. Colocar o projecto no servidor

Coloque a pasta do projecto em `C:\xampp\htdocs\` (ex.: `C:\xampp\htdocs\smart-expense`).
O **document root** da aplicação é a pasta `public/`.

### 4.2. Configurar o ambiente

1. Copie `.env.example` para `.env`:

   ```powershell
   Copy-Item .env.example .env
   ```

2. Edite o `.env` e ajuste, no mínimo:
   - `APP_URL` — URL base (ex.: `http://localhost/smart-expense/public`)
   - `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `APP_KEY` — uma chave aleatória e secreta
   - `ADMIN_*` — credenciais do administrador inicial (opcional)

### 4.3. Criar a base de dados e o administrador

Com o MySQL do XAMPP ligado, execute:

```powershell
C:\xampp\php\php.exe bin\install.php
```

O instalador:
1. Cria a base de dados (por defeito `smart_expense`);
2. Aplica `database/database.sql` (esquema) e `database/seeds.sql` (dados iniciais);
3. Cria o utilizador administrador com `password_hash()` e **alteração obrigatória da palavra-passe**.

> Alternativa manual: importar `database/database.sql` e `database/seeds.sql` via
> phpMyAdmin e criar o administrador manualmente.

### 4.4. (Opcional) Virar o `public/` em document root

Recomenda-se expor apenas a pasta `public/`. Em XAMPP, crie
`httpd-vhosts.conf` ou aceda directamente via `.../public`.

### 4.5. Alternativa: servidor de desenvolvimento (sem configurar Apache)

Para correr localmente sem tocar no Apache, use o servidor embutido do PHP
(o `router.php` da raiz encaminha os pedidos para `public/index.php`):

```powershell
C:\xampp\php\php.exe -S localhost:8000 -t public router.php
```

Depois abra `http://localhost:8000` e defina `APP_URL=http://localhost:8000` no `.env`.

> As sessões são guardadas em `storage/sessions/` (configurável via `SESSION_SAVE_PATH`),
> garantindo o funcionamento mesmo quando o directório temporário do PHP não é gravável.

---

## 5. Primeiro acesso

Abra no navegador a `APP_URL` (ex.: `http://localhost/smart-expense/public`).

Credenciais por defeito (altere em `config` no comando o `.env`):

| Campo        | Valor                     |
|--------------|---------------------------|
| Utilizador   | `admin`                   |
| Email        | `admin@smartexpense.local`|
| Palavra-passe| `Admin@1234`              |

A palavra-passe deve ser alterada no primeiro acesso.

---

## 6. Perfis e permissões (RBAC)

| Perfil                        | Descrição                                                        |
|-------------------------------|------------------------------------------------------------------|
| Super Administrador           | Acesso total, utilizadores, perfis, configurações.               |
| Administrador                 | Gestão geral, despesas, orçamentos, utilizadores.                |
| Gestor Financeiro             | Orçamentos, relatórios, aprovação de despesas.                   |
| Responsável de Departamento   | Aprova despesas e acompanha o orçamento do departamento.         |
| Colaborador                   | Registo e consulta das suas próprias despesas.                   |
| Auditor                       | Leitura de todos os registos e da auditoria.                     |

As permissões são verificadas **na interface e no servidor** (middleware).

---

## 7. Módulos disponíveis

- **Dashboard** com indicadores, gráficos e filtros dinâmicos de período.
- **Despesas** (7 estados: rascunho, submetida, pendente, aprovada, rejeitada, paga, cancelada) com anexos.
- **Aprovações** multinível (limiares configuráveis).
- **Receitas**, **Categorias** e subcategorias, **Fornecedores**.
- **Orçamentos** com limites por categoria e alertas (70%, 85%, 100%).
- **Departamentos** e **Centros de Custo**.
- **Relatórios** com exportação **CSV**, **Excel** e **PDF** (via impressão) — e análise de top entidades.
- **Notificações**, **Auditoria** e **Configurações do sistema**.

---

## 8. Segurança

- `password_hash()` / `password_verify()` — nunca guarda palavras-passe em texto simples.
- PDO com *prepared statements* (sem SQL Injection), valores monetários em `DECIMAL`.
- Protecção **CSRF** em todos os formulários (`csrf_field()`).
- Escapamento de saída `e()` (protecção **XSS**).
- Validação e sanitização **no servidor**.
- Gestão segura de sessões, bloqueio temporário após tentativas falhadas.
- Uploads validados (tipo/tamanho) guardados fora da *web root* (`storage/uploads`).
- Registo de auditoria de operações relevantes.

---

## 9. Resolução de problemas

- **Não liga à base de dados:** confirme as credenciais no `.env` e que o MySQL está a correr.
- **Erro 404 em rotas internas:** confirme o `.htaccess` e que `mod_rewrite` está activo.
- **Estilos/scripts não carregam:** verifique se `APP_URL` corresponde ao caminho real.
