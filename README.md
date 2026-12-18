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

## 9. Deploy na Vercel

A Vercel executa a aplicação como função serverless (`vercel-php@0.6.2`), pelo que
**não fornece MySQL nem filesystem persistente**. Adaptei, por isso, dois pontos
essenciais: **sessões em base de dados** e **MySQL externo**.

- O `vercel.json` encaminha todo o tráfego para `api/index.php`, que por sua vez
  delega no controlador frontal (`public/index.php`).
- Com `SESSION_DRIVER=database` as sessões são guardadas na tabela `sessions`,
  evitando o *logout* a cada pedido (o filesystem serverless não é partilhado entre
  instâncias nem persistente entre *invocations*).

### Passos

1. **MySQL externo (Aiven).** Crio um serviço **Aiven for MySQL** e, na página
   *Overview*, descarrego o **CA certificate** (`ca.pem`) — a Aiven exige TLS em
   todas as ligações. Guardo host, porta, base de dados, utilizador e password.
2. **Importar o esquema.** Executo `database/database.sql` e `database/seeds.sql`
   nessa instância — por exemplo com `bin/install.php` apontado ao host externo
   (definindo `DB_*` e `DB_SSL*` no `.env`), ou com um cliente MySQL.
3. Na Vercel: **New Project → Import Git Repository → `PipaCode/SmartExpense`**.
4. **Environment Variables** do projecto:

   | Variável                | Valor                                |
   |-------------------------|--------------------------------------|
   | `APP_ENV`               | `production`                         |
   | `APP_DEBUG`             | `false`                              |
   | `APP_URL`               | `https://<o-meu-dominio>`            |
   | `APP_KEY`               | `<chave aleatória própria>`          |
   | `DB_HOST`               | `<host do Aiven>`                    |
   | `DB_PORT`               | `<porta do Aiven>`                   |
   | `DB_DATABASE`           | `defaultdb`                          |
   | `DB_USERNAME`           | `<utilizador do Aiven>`              |
   | `DB_PASSWORD`           | `<password do Aiven>`                |
   | `DB_SSL`                | `true`                               |
   | `DB_SSL_CA_PEM`         | `<conteúdo do ca.pem>`               |
   | `SESSION_DRIVER`        | `database`                           |
   | `SESSION_SECURE`        | `true`                               |

   > Alternativamente a `DB_SSL_CA_PEM`, incluo o `ca.pem` no repositório e indico
   > o seu caminho em `DB_SSL_CA`.

5. **Deploy.** A Vercel resolve o *runtime* PHP e publica o domínio. O primeiro
   acesso usa o administrador semeado (`admin` / `Admin@1234`), com alteração
   obrigatória no primeiro *login*.

### Uploads

Os anexos são gravados no filesystem efémero da função. Em produção aponto
`UPLOAD_PATH` para `/tmp/uploads` ou, preferencialmente, para um armazenamento
externo (S3 / Cloudflare R2) numa iteração seguinte.

> Mantenho igualmente uma `Dockerfile` (PHP 8.2 + Apache) para execução em contentor
> (Railway/VPS), caso seja necessário servir PHP com filesystem persistente.

---

## 10. Resolução de problemas

- **Não liga à base de dados:** confirme as credenciais no `.env` e que o MySQL está a correr.
- **Erro 404 em rotas internas:** confirme o `.htaccess` e que o `mod_rewrite` está activo.
- **Estilos/scripts não carregam:** verifique se `APP_URL` corresponde ao caminho real.
