# Voz do Marrequeiro

> **Sua voz, nossa comunidade, nossas soluções.**

Plataforma comunitária para registro de reclamações, organização de demandas coletivas, encaminhamento aos órgãos responsáveis e prestação de contas pública.

**Stack:** PHP 8.3+, Laravel 12, MySQL 8 (SQLite em desenvolvimento), Blade, Tailwind CSS, Alpine.js, Vite, Laravel Breeze, filas e agendador do Laravel, DomPDF, Leaflet + OpenStreetMap, Chart.js, Trix e HTMLPurifier.

---

## Funcionalidades

**Site público**
- **Página inicial:** os indicadores vêm do banco de dados real. Quando não há dados, a página mostra estados vazios, sem números inventados.
- **Formulário de reclamação simplificado (uma tela, pensado para celular):**
  - assunto opcional (Segurança, Poluição sonora, Iluminação pública, Saúde, Água, Educação, Outros);
  - título, descrição e frequência;
  - anexos opcionais (foto, vídeo, áudio ou PDF);
  - anônima ou com nome (apenas o nome é pedido). Não há campo de localização.
- **Páginas "Como funciona" (`/como-funciona`) e "Assuntos" (`/categorias`).**
- **Protocolo fácil de lembrar:** ordem da reclamação no mês + mês e ano (`MM-AA`). Em dezembro de 2026, o 1º protocolo é `01-12-26`, o 2º é `02-12-26`; a contagem recomeça a cada mês. Na tela de sucesso, o morador pode compartilhar ou baixar uma imagem com o protocolo (gerada no próprio aparelho, sem o texto da reclamação).
- **Acompanhamento só pelo protocolo:** o morador digita apenas os números (os traços aparecem sozinhos). Como o protocolo é previsível, essa consulta mostra **só o andamento** (status, histórico público, encaminhamentos e respostas publicadas). Título, descrição e anexos aparecem apenas para quem registrou, no mesmo aparelho, ou na área "Minhas reclamações".
- **Mural da Comunidade (`/mural`):** no topo, **Demandas em destaque**, só as selecionadas pela equipe no painel (a página inicial segue a mesma regra). Abaixo, as **reclamações ainda não resolvidas aprovadas pela equipe** (botão **Aprovar para o mural** na tela da reclamação, ou a ação em lote na lista; o filtro "Aguardando aprovação para o mural" e um aviso no Dashboard mostram as pendentes), com título, descrição, categoria, data, status e a primeira foto. No celular, o filtro fica oculto e a lista mostra 5 por vez. Nunca aparecem o nome, os contatos ou o protocolo de quem registrou, nem reclamações de assunto sensível. A equipe pode **Retirar do mural** a qualquer momento. O formulário de reclamação avisa o morador disso. O morador cadastrado pode apoiar as demandas em destaque (um apoio por pessoa, removível).
- **Fotos das reclamações nos cards:** o original continua privado. O site recebe uma cópia reprocessada (sem EXIF/GPS) pela rota `/mural/fotos/{id}`, que confere a cada pedido se a reclamação ainda pode ser exibida. Os cards da página inicial usam a foto da publicação ou, sem ela, a da reclamação de origem.
- **Resultados:** separa o que foi *informado*, o que está *em execução* e o que foi *verificado*.
- **SEO:** `/sitemap.xml` (páginas públicas, notícias e demandas publicadas) e `/robots.txt` gerados pelo sistema. Fora de produção, o robots bloqueia a indexação; o caminho do painel nunca aparece neles. Todas as páginas têm descrição, link canônico, Open Graph e cartão do X (prévia no WhatsApp e redes sociais), dados estruturados (Organização, Site e Artigo de notícia) e `noindex` nas áreas pessoais.
- **Outras páginas:** notícias (5 por página), prestação de contas (relatórios enviados, para download, 5 por página), Sobre, Contato (com proteção antispam), Privacidade e Termos.

**Painel administrativo (`/admin`)**
- **Dashboard:** indicadores e gráficos, com filtro de período.
- **Gestão de reclamações:**
  - busca, filtros, ordenação e ações em lote;
  - status, prioridade, responsável, observações internas e etiquetas;
  - controle de reclamações sensíveis.
- **Demandas coletivas:** agrupam várias reclamações sobre o mesmo problema. A mudança de status pode ser aplicada a todas as reclamações vinculadas.
- **Destinatários:** cadastro simples com nome, WhatsApp e e-mail. Um encaminhamento (ou o encaminhamento de um relatório) pode ir para vários destinatários de uma vez: cada um recebe o seu próprio encaminhamento, com envio, comprovante e resposta separados.
- **Tela da reclamação (painel):** mostra a reclamação e o status (botões Encaminhada / Resolvida). Depois de resolvida, o botão **Publicar nas resoluções** publica um texto revisado pela equipe direto na página Resultados. Antes de resolvida, **Publicar na página inicial** a coloca em "Demandas em destaque". Se a reclamação tem fotos, a equipe pode marcar **Exibir as fotos da reclamação no card** (até 4, cópia reprocessada e sem metadados). Para publicações já existentes, há o botão **Exibir as fotos na publicação**. Sem essa escolha, nenhuma foto vai para o site.
- **Exclusão de reclamações:** individual ou em lote, com a permissão `complaints.delete` (o administrador já tem). Apaga as evidências e os dados pessoais; o registro fica oculto para preservar a numeração dos protocolos.
- **Relatórios em PDF:**
  - o relatório semanal é gerado automaticamente como **rascunho**;
  - também é possível gerar relatórios por órgão ou por seleção manual;
  - o PDF traz o total de reclamações, o detalhamento (título, data e descrição — sem protocolo) e a conclusão;
  - todo relatório passa por revisão antes de ser finalizado;
  - existe uma versão **restrita**, com identificação dos reclamantes, que exige permissão e justificativa.
  - reclamações sensíveis (ex.: Segurança) entram por padrão, com as evidências desmarcadas; ao gerar, é possível deixá-las de fora.
- **Resultados alcançados (painel):** a equipe escolhe quais resultados verificados e quais demandas ficam em destaque na página inicial (até 9 de cada; o site mostra 3 por vez no computador e 1 por vez no celular, com rolagem para o lado). Sem escolha, aparecem os resultados mais recentes e as demandas mais apoiadas. A página também lista reclamações e demandas resolvidas que ainda não foram publicadas como resultado.
- **Encaminhamentos:** 7 status, comprovantes anexados e prazo de resposta. **Gerar um PDF nunca marca um envio como feito.** O envio é confirmado manualmente, com meio, data e protocolo. Ao criar um encaminhamento, a equipe marca as reclamações numa lista pesquisável (protocolo, título, categoria e status).
- **Prestação de contas:** em *Admin → Prestação de contas* aparecem, em cards, os encaminhamentos já enviados que têm relatório. A equipe escolhe quais publicar na página pública `/prestacao-contas`, que mostra em cards: **Enviado para** (destinatário), **Data do envio** e o botão para baixar o PDF. Só relatórios finalizados, enviados e **não restritos** podem ser publicados; nada entra na página sem a escolha da equipe, e a publicação pode ser retirada a qualquer momento. Na tela de cada encaminhamento há também o botão **Prestar contas**, que publica com uma confirmação. Se o encaminhamento foi criado sem relatório, dá para vincular um relatório finalizado na mesma tela.
- **Central de respostas:** 5 classificações. A publicação ao morador exige um resumo revisado.
- **Conteúdo e administração:** notícias (editor rico com sanitização), categorias e subcategorias, usuários, perfis e permissões, configurações, auditoria e mensagens de contato.

**Segurança e LGPD**
- **Permissões verificadas no servidor:** gates, policies e middleware em todas as rotas. Esconder um botão no frontend nunca é a única proteção.
- **Dados pessoais protegidos:**
  - os dados de identificação ficam **criptografados** no banco;
  - o IP é armazenado apenas como hash (HMAC);
  - um prazo de retenção configurável remove automaticamente os dados de identificação.
- **Evidências em disco privado:**
  - o arquivo é servido somente a quem tem acesso;
  - o tipo é validado pelo conteúdo real do arquivo (MIME), e o nome salvo é aleatório;
  - PDFs com JavaScript são recusados;
  - imagens publicadas são recodificadas, o que remove os metadados EXIF e GPS.
- **Proteções de aplicação:** CSRF, escape de saída, HTMLPurifier no conteúdo rico, cabeçalhos de segurança e limite de requisições (rate limiting) nos formulários públicos.
- **Auditoria:** as ações administrativas ficam registradas.
- **Integrações reais apenas:**
  - o e-mail só funciona quando configurado;
  - **WhatsApp não está integrado**: o sistema apenas registra a preferência de contato do morador;
  - nada é enviado a terceiros automaticamente.

---

## Requisitos

- PHP 8.3 ou superior, com as extensões `pdo_mysql` (ou `pdo_sqlite`), `mbstring`, `gd`, `fileinfo`, `openssl`, `zip`, `bcmath`, `intl` e `dom`
- Composer 2
- Node.js 20 ou superior e npm
- MySQL 8 (produção) ou SQLite (desenvolvimento)

## Instalação (desenvolvimento)

```bash
git clone <repositorio> marrequeiro && cd marrequeiro
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edite o `.env`. Veja a seção [Configuração](#configuração-env); no mínimo, defina o banco de dados e `VOZ_ADMIN_*`. Depois rode:

```bash
php artisan migrate --seed      # perfis, permissões, 7 assuntos, configurações e o administrador inicial
php artisan storage:link        # link do disco público (capas, fotos publicadas no mural)
# As imagens públicas usam o endereço relativo /storage (PUBLIC_STORAGE_URL), então funcionam
# em qualquer endereço de acesso. Mesmo assim, ajuste APP_URL para o endereço real do site.
npm run dev                     # ou: npm run build
php artisan serve
```

### Endereço do login

Não há botão "Entrar" no site. A tela de login fica em um endereço secreto, definido por `VOZ_AUTH_PATH` no `.env`. Para ver o endereço completo:

```bash
php artisan voz:login-url
```

Quem acessa `/login`, `/admin` ou outra área restrita sem estar logado recebe "página não encontrada" (404), sem revelar o endereço real.

Em outro terminal, inicie o worker da fila:

```bash
php artisan queue:work
```

Para testar o agendador localmente:

```bash
php artisan schedule:work
```

O comando `composer run dev` sobe o servidor, a fila, os logs e o Vite de uma vez.

### Administrador inicial

Não existe senha fixa no código. Há duas formas de criar o administrador:

1. **Pelo `.env`, antes do `db:seed`:**
   ```dotenv
   VOZ_ADMIN_NAME="Seu Nome"
   VOZ_ADMIN_EMAIL=voce@exemplo.com
   VOZ_ADMIN_PASSWORD=uma-senha-forte-123
   ```
   Depois de criar o usuário, **remova `VOZ_ADMIN_PASSWORD` do `.env`**.

2. **De forma interativa** (a senha é digitada no terminal e não fica em lugar nenhum):
   ```bash
   php artisan voz:create-admin
   ```

## Configuração (.env)

| Variável | Descrição |
|---|---|
| `APP_URL` | URL pública do site (usada em links de e-mail, relatórios e notificações). |
| `APP_TIMEZONE` | Padrão: `America/Sao_Paulo`. |
| `DB_*` | Conexão com o banco de dados. |
| `SESSION_ENCRYPT` | Mantenha `true`. |
| `QUEUE_CONNECTION` | `database` (padrão) ou `redis`. |
| `VOZ_AUTH_PATH` | Caminho secreto da tela de login (ex.: `acesso-8f3k2m9q4x1z7c5b`). Gere um com `php artisan voz:login-url --generate`. |
| `VOZ_ADMIN_*` | Administrador inicial (veja acima). |
| `VOZ_UPLOAD_MAX_FILES` | Quantidade máxima de arquivos por reclamação. |
| `VOZ_UPLOAD_MAX_*_KB` | Tamanho máximo por tipo de arquivo (imagem, vídeo, áudio, documento). |
| `VOZ_MAIL_NOTIFICATIONS` | `true` para enviar notificações por e-mail. Exige `MAIL_*` configurado. |
| `VOZ_MAP_LAT`, `VOZ_MAP_LNG`, `VOZ_MAP_ZOOM` | Centro inicial dos mapas do painel (localização opcional de publicações). |
| `MAIL_*` | Servidor SMTP. |

> ⚠️ **Coordenadas do mapa:** os valores de `VOZ_MAP_LAT`/`VOZ_MAP_LNG` no `.env.example` são apenas um exemplo. **Troque pelas coordenadas reais do Marrequeiro.** Uma forma de obtê-las: abra openstreetmap.org, centralize o mapa no bairro e copie a latitude e a longitude da URL.

Outras configurações (contatos públicos, dia e horário do relatório semanal, prazo de resposta e retenção de dados) ficam em **Admin → Configurações**.

### Usando MySQL

```sql
CREATE DATABASE voz_marrequeiro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'voz'@'localhost' IDENTIFIED BY 'senha-forte';
GRANT ALL PRIVILEGES ON voz_marrequeiro.* TO 'voz'@'localhost';
```

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=voz_marrequeiro
DB_USERNAME=voz
DB_PASSWORD=senha-forte
```

Depois rode `php artisan migrate --seed`.

### E-mail e WhatsApp

- **E-mail:** configure `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` e `MAIL_FROM_ADDRESS`, e depois defina `VOZ_MAIL_NOTIFICATIONS=true`. Os e-mails passam pela fila, então o worker precisa estar rodando. As notificações internas (o sino no painel) funcionam sempre.
- **WhatsApp:** **não há integração.** O sistema guarda a preferência de contato e a equipe faz o contato manualmente. Para integrar no futuro, use um provedor oficial (WhatsApp Business Platform): crie um canal de notificação em `app/Notifications` e acrescente esse canal em `BaseNotification::via()`.

## Comandos e tarefas agendadas

| Comando | O que faz | Agendamento |
|---|---|---|
| `voz:weekly-report` | Gera o **rascunho** do relatório da semana anterior. Não envia nada. Opções: `--force`, `--from=AAAA-MM-DD`, `--to=AAAA-MM-DD`. | Dia e horário definidos em Configurações |
| `voz:check-forwardings` | Alerta a equipe sobre encaminhamentos com o prazo de resposta vencido. | Diariamente, às 08:00 |
| `voz:apply-retention` | Remove os dados de identificação de reclamações encerradas após o prazo de retenção. Opção: `--dry-run`. | Diariamente, às 03:30 |
| `voz:create-admin` | Cria ou promove um administrador. | — |

O agendador depende de uma única entrada no cron do servidor:

```cron
* * * * * cd /var/www/marrequeiro && php artisan schedule:run >> /dev/null 2>&1
```

## Testes

```bash
php artisan test
```

Os testes rodam em SQLite em memória. Estas áreas são cobertas:
- cadastro de reclamação (identificada e anônima);
- protocolo sequencial e consulta só do andamento;
- uploads válidos e maliciosos;
- acompanhamento;
- permissões por perfil;
- reclamações sensíveis;
- mudança de status e histórico;
- demandas coletivas;
- mural e apoios;
- prestação de contas (publicação, download e bloqueio de relatórios restritos);
- relatórios, PDF e finalização sem envio automático;
- ciclo de encaminhamento;
- publicação de respostas;
- sanitização contra XSS;
- CSRF, cabeçalhos de segurança, honeypot e limite de requisições;
- retenção (LGPD);
- seeder do administrador;
- alertas de prazo.

## Deploy em produção (Linux: Ubuntu, Nginx e PHP-FPM)

1. **Código e dependências**
   ```bash
   cd /var/www && git clone <repositorio> marrequeiro && cd marrequeiro
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   cp .env.example .env && php artisan key:generate
   # edite o .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://..., DB_*, MAIL_*
   php artisan migrate --seed --force
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```

2. **Permissões**
   ```bash
   sudo chown -R www-data:www-data storage bootstrap/cache
   sudo chmod -R 775 storage bootstrap/cache
   ```
   O diretório `storage/app/private` guarda as evidências e os relatórios. Ele **nunca** pode ficar acessível pela web. Apenas `public/` é a raiz do site.

3. **Nginx** (trecho)
   ```nginx
   server {
       server_name voz.exemplo.org;
       root /var/www/marrequeiro/public;
       index index.php;
       client_max_body_size 110M;   # comporta o maior upload (vídeo)

       location / { try_files $uri $uri/ /index.php?$query_string; }
       location ~ \.php$ {
           include snippets/fastcgi-php.conf;
           fastcgi_pass unix:/run/php/php8.3-fpm.sock;
       }
       location ~ /\.(?!well-known) { deny all; }
   }
   ```
   Ative HTTPS com o Certbot: `sudo certbot --nginx`.

4. **PHP (`php.ini`)**: os limites devem ser compatíveis com `VOZ_UPLOAD_MAX_*`.
   ```ini
   upload_max_filesize = 100M
   post_max_size = 110M
   max_file_uploads = 20
   memory_limit = 256M
   ```

5. **Fila com Supervisor** (`/etc/supervisor/conf.d/voz-worker.conf`)
   ```ini
   [program:voz-worker]
   command=php /var/www/marrequeiro/artisan queue:work --sleep=3 --tries=3 --max-time=3600
   user=www-data
   numprocs=1
   autostart=true
   autorestart=true
   stopwaitsecs=3600
   redirect_stderr=true
   stdout_logfile=/var/www/marrequeiro/storage/logs/worker.log
   ```
   Depois: `sudo supervisorctl reread && sudo supervisorctl update`.

6. **Cron do agendador**: veja a seção acima. Use `sudo crontab -u www-data -e`.

7. **Atualizações**
   ```bash
   php artisan down
   git pull && composer install --no-dev -o && npm ci && npm run build
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   php artisan queue:restart && php artisan up
   ```

8. **Backups:** faça backup diário do banco **e** de `storage/app` (evidências, comprovantes e PDFs). Guarde também o `APP_KEY` em local seguro: **sem ele, os dados pessoais criptografados não podem ser lidos.**

## Perfis de acesso

| Perfil | Acesso |
|---|---|
| **Morador** | Registra e acompanha reclamações, apoia publicações do mural e gerencia os próprios dados. |
| **Colaborador** | Recebe as permissões padrão de triagem, demandas, relatórios, encaminhamentos e respostas. Um administrador pode ajustar essas permissões em *Admin → Usuários → Perfis e permissões*. |
| **Administrador** | Acesso total. Somente administradores concedem o perfil de administrador ou alteram permissões. |

## Estrutura principal

```
app/Enums            Status e classificações (reclamação, encaminhamento, resposta…)
app/Services         Regras de negócio (ComplaintService, ReportService, ForwardingService…)
app/Http/Controllers Site público e painel (Admin/)
app/Policies         Autorização das reclamações
app/Console/Commands Tarefas agendadas e utilitários
resources/views      Blade (layouts, components, admin/, pdf/)
resources/js         app.js (Alpine), map.js (Leaflet), charts.js, editor.js (Trix)
routes/web.php       Rotas públicas · routes/admin.php: painel · routes/console.php: agendamentos
```
