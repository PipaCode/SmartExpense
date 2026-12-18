# SmartExpense

**Gestão inteligente, controlo financeiro e decisões melhores.**

Desenvolvi o **SmartExpense** como um sistema completo de **Gestão Inteligente de
Despesas** para uso empresarial. Construí-o sobre uma arquitectura **MVC modular**,
com autenticação segura, controlo de despesas e receitas, orçamentos, centros de
custo, fluxo de aprovação, anexos de comprovativos, relatórios (PDF/Excel),
dashboards interactivos, notificações, auditoria e controlo de acesso baseado em
funções (**RBAC**).

O princípio que orientou cada decisão técnica foi simples e exigente: **precisão
financeira, segurança por omissão e clareza na tomada de decisão**. Por isso, trato
todos os valores monetários como `DECIMAL`, valido cada acesso tanto na interface
como no servidor e mantenho um rasto de auditoria para todas as operações relevantes.

---

## 1. Tecnologias

Escolhi deliberadamente uma stack enxuta e de baixo acoplamento — sem ORM, Node ou
React — por acreditar que um sistema financeiro ganha em ser transparente, auditável
e fácil de manter:

- **PHP 8.1+** (testado em PHP 8.2)
- **MySQL 8+** (ou MariaDB 10.4+)
- **HTML5, CSS3 e JavaScript** (vanilla)
- **Chart.js**, **Font Awesome** e **SweetAlert2**
- **PDO** com *prepared statements* (sem ORM/Node/React — conforme requisitos)

---

## 2. Requisitos

Para correr o sistema preciso apenas de:

- **Apache** + **PHP 8.1+** com as extensões `pdo_mysql`, `mbstring`, `fileinfo` e `openssl`
- **MySQL 8+** ou **MariaDB 10.4+**
- (**XAMPP** é suficiente)

---

## 3. Estrutura do projecto

Organizei o código em camadas explícitas, para que cada responsabilidade tenha um
lugar claro e previsível:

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

Copie `.env.example` para `.env` e ajuste, no mínimo:

```powershell
Copy-Item .env.example .env
```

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

Recomendo expor apenas a pasta `public/`. Em XAMPP, configure um VirtualHost em
`httpd-vhosts.conf` ou aceda directamente via `.../public`.

### 4.5. Alternativa: servidor de desenvolvimento (sem configurar Apache)

Para correr localmente sem tocar no Apache, uso o servidor embutido do PHP (o
`router.php` da raiz encaminha os pedidos para `public/index.php`):

```powershell
C:\xampp\php\php.exe -S localhost:8000 -t public router.php
```

Depois abra `http://localhost:8000` e defina `APP_URL=http://localhost:8000` no `.env`.

> Guardo as sessões em `storage/sessions/` (configurável via `SESSION_SAVE_PATH`),
> o que garante o funcionamento mesmo quando o directório temporário do PHP não é gravável.

---

## 5. Primeiro acesso

Abra no navegador a `APP_URL` (ex.: `http://localhost/smart-expense/public`).

Credenciais por defeito (ajustáveis no `.env`):

| Campo         | Valor                      |
|---------------|----------------------------|
| Utilizador    | `admin`                    |
| Email         | `admin@smartexpense.local` |
| Palavra-passe | `Admin@1234`               |

A palavra-passe deve ser alterada no primeiro acesso.

---

## 6. Perfis e permissões (RBAC)

Modelei seis perfis com responsabilidades bem delimitadas:

| Perfil                        | Descrição                                                        |
|-------------------------------|------------------------------------------------------------------|
| Super Administrador           | Acesso total, utilizadores, perfis, configurações.               |
| Administrador                 | Gestão geral, despesas, orçamentos, utilizadores.                |
| Gestor Financeiro             | Orçamentos, relatórios, estimativas de despesas.                 |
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
- **Relatórios** com exportação **CSV**, **Excel** e **PDF** (via impressão) — e análise das principais entidades.
- **Notificações**, **Auditoria** e **Configurações do sistema**.

---

## 8. Segurança

Tratei a segurança como um requisito de base, não como um extra:

- `password_hash()` / `password_verify()` — nunca guardo palavras-passe em texto simples.
- PDO com *prepared statements* (sem SQL Injection); valores monetários em `DECIMAL`.
- Protecção **CSRF** em todos os formulários (`csrf_field()`).
- Escapamento de saída com `e()` (protecção **XSS**).
- Validação e sanitização **no servidor**.
- Gestão segura de sessões, com bloqueio temporário após tentativas falhadas.
- Uploads validados (tipo/tamanho) guardados fora da *web root* (`storage/uploads`).
- Registo de auditoria das operações relevantes.

---

## 9. Deploy na Railway

Preparei o projecto para correr num contentor Docker com **MySQL gerido na Railway**:
o `Dockerfile` empacota **PHP 8.2 + Apache** com o DocumentRoot em `public/`, e o
`docker/entrypoint.sh` gera o `.env`, aguarda o MySQL e instala o esquema na
primeira execução.

### Passos

1. Na Railway: **New Project → Deploy from GitHub repo → `PipaCode/SmartExpense`**.
   A `Dockerfile` é detectada automaticamente.
2. **New → Database → Add MySQL** (cria o serviço de base de dados do projecto).
3. No serviço da *app*, em **Variables**, ligo as credenciais do MySQL recorrendo às
   variáveis de referência do Railway:

   | Variável        | Valor                          |
   |-----------------|--------------------------------|
   | `MYSQLHOST`     | `${{MySQL.MYSQLHOST}}`         |
   | `MYSQLPORT`     | `${{MySQL.MYSQLPORT}}`         |
   | `MYSQLDATABASE` | `${{MySQL.MYSQLDATABASE}}`     |
   | `MYSQLUSER`     | `${{MySQL.MYSQLUSER}}`         |
   | `MYSQLPASSWORD` | `${{MySQL.MYSQLPASSWORD}}`     |

4. **(Recomendado) Volume persistente:** em **Settings → Volumes**, monto um volume
   em `/var/www/html/storage`, para preservar sessões, logs e anexos entre *deploys*.
5. Em **Settings → Networking**, gero um **domínio público** — a aplicação passa a
   usar esse domínio automaticamente como `APP_URL`.
6. **Deploy.** No arranque, o entrypoint instala o esquema e cria o administrador
   (`admin` / `Admin@1234`), com alteração obrigatória no primeiro acesso.

### Variáveis opcionais

`APP_KEY` (recomendo definir uma chave própria), `ADMIN_USERNAME`, `ADMIN_EMAIL`,
`ADMIN_PASSWORD` e `DEFAULT_CURRENCY` (por defeito `AOA`).

> Sem Docker, localmente continuo a usar o servidor embutido do PHP (secção 4.5).

---

## 10. Resolução de problemas

- **Não liga à base de dados:** confirme as credenciais no `.env` e que o MySQL está a correr.
- **Erro 404 em rotas internas:** confirme o `.htaccess` e que o `mod_rewrite` está activo.
- **Estilos/scripts não carregam:** verifique se `APP_URL` corresponde ao caminho real.
