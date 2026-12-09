# Flickary

Na experiência de mídia, detalhes públicos usam imagens do TMDB sem persistência local, enquanto ações pessoais continuam protegidas por sessão e CSRF. Temporadas e episódios oferecem progresso visual, e falhas nas recomendações ou imagens não impedem a leitura do título principal.

Flickary é uma plataforma web pessoal e social para acompanhar filmes, séries e animes.

Seu conceito central é **Passado · Presente · Futuro**: registrar o que já fez parte da jornada do usuário, acompanhar o que está em andamento e organizar o que ainda será descoberto.

O projeto está em desenvolvimento inicial. A aplicação atual possui contas, login com Google e Facebook, perfil próprio, busca e detalhes públicos no TMDB, descoberta pública de Anime, Minha Lista privada, temporadas navegáveis, progresso de episódios, histórico real de visualização, Agenda pessoal, Favoritos, avaliações, Estatísticas pessoais, perfis públicos, seguidores privados com aprovação, Feed Social opt-in com curtidas e comentários, notificações internas, mensagens privadas 1:1, bloqueio/silenciamento, denúncias privadas com fila administrativa e compartilhamento público com prévias sociais.

## Interações e disponibilidade de mídia

Detalhes de filmes e séries usam uma barra compacta e action sheets responsivos para Minha Lista, avaliação visual de 1 a 10, histórico, Agenda e compartilhamento. Favorito e nota são preferências independentes: cada gravação altera somente seu próprio campo, inclusive sob envios repetidos. Filmes já assistidos exibem quantidade, última visualização e permitem reassistidas; episódios lançados oferecem progresso direto e a temporada em lote ignora episódios futuros ou sem data confirmada.

A política compartilhada de lançamentos considera hoje como disponível, datas futuras como `upcoming` e datas ausentes ou inválidas como `unknown`. Séries com estado confiável de estreia podem permanecer disponíveis mesmo em produção. O backend impede nota, histórico, progresso e estados que impliquem consumo antes da estreia; planejar, favoritar, agendar, compartilhar e remover dados existentes continuam permitidos. Correções e remoções de dados legados permanecem locais quando seguro.

As páginas de detalhes e temporadas variam com estado pessoal e, por isso, nunca entram no cache curto de fragments. A navegação parcial continua ativa, os action sheets usam listeners delegados sem duplicação e formulários HTML completos permanecem disponíveis sem JavaScript. A prateleira Em breve filtra filmes futuros, adultos, duplicatas, datas antigas e datas desconhecidas antes do limite, ordenando por data e ID; relançamentos antigos não são inferidos sem uma data futura confiável do provedor.

## Stack

- PHP 8.2 ou superior;
- MySQL 8+ ou MariaDB compatível;
- PDO MySQL;
- Composer 2;
- Apache com `mod_rewrite` e `.htaccess`;
- HTML5, CSS3 e JavaScript puro.

Não há framework web, ORM, frontend framework, Node.js como backend ou Docker obrigatório.

## Instalação local

```bash
git clone https://github.com/JosielViega/flickary.git
cd flickary
composer install
composer setup
```

`composer setup` cria `.env` a partir de `.env.example` somente quando necessário, escolhe uma porta local disponível e atualiza o autoload. Um `.env` existente é preservado.

Também é possível criar o arquivo manualmente:

```powershell
copy .env.example .env
```

No Linux/macOS:

```bash
cp .env.example .env
```

O `.env` contém configuração local e nunca deve ser versionado.

## Executar

```bash
composer serve
```

O servidor embutido é uma conveniência de desenvolvimento. Apache é o ambiente esperado em produção.

## Comandos úteis

```bash
composer install
composer setup
composer serve
composer test
composer lint
composer check
composer migrate
composer history:backfill-duration
composer anime:backfill-snapshots
composer deploy:hostgator
composer port:status
composer port:release
php bin/admin.php grant <username>
php bin/admin.php revoke <username>
php bin/admin.php list
```

`composer check` valida o manifesto Composer, executa o lint dos arquivos PHP do projeto e roda os testes automatizados.

`composer migrate` executa migrations SQL ainda não registradas. O schema contém a fundação de contas, a lista pessoal, o progresso de episódios e o histórico descritos abaixo.

## Navegação progressiva

Links internos elegíveis e formulários GET marcados usam JavaScript puro para solicitar `X-Flickary-Navigation: partial` e substituir somente o conteúdo principal. Sidebar, topbar e navegação inferior permanecem montadas; título, metadata, rota ativa, busca, histórico, foco e scroll são sincronizados pela History API.

Sem JavaScript, em redirects, respostas inesperadas ou falhas de rede, os mesmos links continuam servindo HTML completo. POSTs permanecem formulários tradicionais com CSRF e nunca são interceptados. Fragmentos elegíveis usam apenas um cache curto em memória (30 segundos, máximo de 20 entradas), descartado no reload e sem `localStorage`, service worker ou persistência de dados privados.

Perfis e listas de conexões variam com autenticação, follow, bloqueio e flash; por isso seus fragments são marcados como não cacheáveis. A navegação parcial continua ativa, mas revisita o servidor para revalidar autorização e relacionamento.

Toda resposta do front controller inclui `Server-Timing` para a duração da aplicação. O cache filesystem do TMDB, separado do cache de fragments, também cobre detalhes (6h fresh/48h stale) e temporadas (3h fresh/24h stale); pesquisa textual continua sem cache filesystem.

## Denúncias e moderação

Usuários autenticados podem denunciar perfis, comentários visíveis e mensagens privadas recebidas. Os registros são privados, ficam disponíveis em `/perfil/denuncias` e preservam um snapshot textual do alvo para que mudanças ou exclusões posteriores não apaguem o contexto. Uma denúncia pendente por usuário e alvo é deduplicada; após a revisão, um novo registro pode ser enviado se necessário.

Administradores acessam `/admin/denuncias`, filtram a fila e classificam cada registro como resolvido ou arquivado. “Resolvida” significa apenas que a revisão terminou: nenhuma decisão bane usuários, remove conteúdo, bloqueia pessoas ou aplica outra sanção automaticamente. A pessoa denunciada não recebe notificação e notas de moderação nunca aparecem ao reporter.

O acesso administrativo é persistido no banco e provisionado exclusivamente pelo CLI `bin/admin.php`; não existe promoção pela aplicação web. Os comandos `grant`, `revoke` e `list` trabalham apenas com username e não exibem e-mail, provider ou credenciais.

## Fundação de contas

As migrations definem a conta interna em `users`, o perfil 1:1 em `user_profiles` e as identidades de provedores em `user_external_identities`. A separação mantém a identidade Flickary independente de Google, Facebook ou qualquer outro provedor.

Google e Facebook resolvem contas exclusivamente pelo par `provider + provider_user_id` verificado e criam novos usuários somente após a escolha de username. Não existe login local por senha. Também não há usuários de demonstração ou persistência de tokens OAuth.

## Google Login

O fluxo usa Google Identity Services e valida o ID token no servidor com `google/apiclient`. Configure apenas o Client ID público do aplicativo Web:

```env
GOOGLE_CLIENT_ID=
```

Sem essa configuração, Home e `/health` continuam disponíveis e `/login` exibe um estado amigável. O e-mail não identifica a conta Google e nunca causa vinculação automática; somente o claim `sub` verificado é usado como identidade externa.

## Facebook Login

O fluxo usa Authorization Code server-side com Graph API `v26.0`, `state` aleatório de uso único por dez minutos e `appsecret_proof` nas consultas de perfil. Configure no app da Meta o URI de redirecionamento exato derivado de `APP_URL` e estas variáveis:

```env
FACEBOOK_APP_ID=
FACEBOOK_APP_SECRET=
```

Para o ambiente local padrão, o callback é `http://localhost:8010/auth/facebook/callback`. Em outro host ou porta, ele acompanha `APP_URL`. O app solicita somente o perfil básico (`id`, `name`, `picture`); e-mail do Facebook é deliberadamente ignorado e nunca é usado para encontrar ou vincular contas.

Na área **Perfil → Contas conectadas**, um usuário autenticado pode conectar Facebook à conta Flickary atual. O estado OAuth fica vinculado ao ID interno da sessão; uma identidade já pertencente a outra conta é recusada. Não há desconexão nesta etapa.

Sem as duas credenciais Facebook, o botão aparece como indisponível de forma amigável e Google, Home, perfil e `/health` continuam funcionando.

## Fundação TMDB

O catálogo externo usa a TMDB API v3 por uma integração exclusivamente server-side. Configure o API Read Access Token somente no ambiente:

```env
TMDB_READ_ACCESS_TOKEN=
```

O cliente envia o token como Bearer, usa inicialmente `pt-BR` e região `BR`, e nunca entrega a credencial ao navegador. O Flickary não mantém um espelho completo do catálogo TMDB: quando coleção, agenda e histórico forem implementados, somente um snapshot mínimo associado a `source + source_id` será persistido para integridade e exibição básica.

### Buscar + Descobrir

`GET /buscar` possui dois modos server-rendered. Com `q`, preserva a pesquisa textual paginada em Todos, Filmes ou Séries. Sem `q`, apresenta Descoberta editorial/algorítmica do TMDB, selecionável por `descobrir=todos|filmes|series|anime`, com tendências diárias, títulos em cartaz no Brasil, populares, melhores do ano, Anime e próximos lançamentos. “Melhores” usa o ano corrente e volumes mínimos de votos — 100 para filmes, 50 para séries e 25 para Anime — sem sugerir avaliação IMDb ou premiação.

A Descoberta não usa histórico, gêneros favoritos nem personalização. Os cards compactos continuam levando aos detalhes públicos reais, Anime mantém a heurística Animation + idioma original japonês e `/anime` permanece como exploração paginada específica.

As coleções públicas usadas pela Descoberta e `/configuration` utilizam cache filesystem em `storage/cache/tmdb/`, fora de `public/` e do Git. Entradas têm janela fresh e stale por perfil; falhas transitórias podem usar stale, enquanto 401/403 e configuração ausente não são mascaradas. Um circuit breaker limitado ao request evita cascatas de timeout. Busca textual e detalhes não são cacheados nesta etapa.

As rotas públicas `GET /buscar`, `GET /anime`, `GET /filmes/{id}`, `GET /series/{id}` e `GET /sobre` usam essa integração para pesquisar, descobrir e exibir detalhes básicos de filmes e séries, construir URLs de pôster e backdrop a partir da configuração real de imagens e apresentar os créditos obrigatórios.

O TMDB permanece a única fonte de catálogo também para Anime. Anime não é um provider nem um `media_type`: o Flickary classifica visualmente como Anime o Movie ou TV cujo idioma original é japonês (`ja`) e que contém o gênero Animation. A rota `/anime` usa TMDB Discover e preserva os tipos técnicos `movie` e `series`, inclusive nos links de detalhes. O TMDB não fornece uma flag oficial `is_anime`, portanto essa política é transparente e deliberadamente conservadora.

O catálogo público calcula essa classificação ao vivo a partir dos dados TMDB. Novas entradas pessoais congelam `is_anime` no snapshot local para que Minha Lista, Histórico, Agenda e Estatísticas reconheçam Anime usando somente MySQL. `NULL` significa snapshot antigo ainda não classificado; `0` significa não Anime e `1`, Anime. Os filtros Anime são transversais: Filmes e Séries continuam incluindo suas respectivas produções Anime.

`composer anime:backfill-snapshots` classifica manualmente apenas snapshots TMDB ainda `NULL`, deduplicando Movies e Series entre todas as tabelas. O comando não sincroniza registros já classificados, não usa outra API e não executa automaticamente em requests ou tarefas agendadas.

## Minha Lista

`GET /minha-lista` é uma área privada. Ela guarda um snapshot mínimo local — identidade TMDB, títulos, data e paths de imagens — e um dos estados `planned`, `watching`, `paused`, `completed` ou `dropped`. O catálogo completo continua externo e a listagem não consulta detalhes individuais no TMDB. **Concluído é somente o estado atual e ainda não representa histórico de visualização.**

Séries possuem temporadas navegáveis em `GET /series/{id}/temporadas/{season}`. Usuários com a série na Minha Lista podem marcar episódios ou uma temporada inteira. As marcações persistem mesmo se a série for removida da lista e reaparecem ao adicioná-la novamente. Esse conjunto atual de episódios assistidos também não é histórico de visualização.

## Histórico de visualização

`GET /historico` é uma subárea privada de Minha Lista. Filmes e episódios podem ser registrados com `watched_on`, uma data real igual ou anterior a hoje. Cada registro é um evento independente: reassistidas do mesmo conteúdo, inclusive no mesmo dia, permanecem visíveis separadamente. O usuário pode corrigir a data ou remover um evento; a identidade e o snapshot mínimo do conteúdo permanecem server-side.

Registrar histórico não altera automaticamente Minha Lista nem progresso de episódios. Da mesma forma, mudar status, marcar progresso, remover uma mídia da lista ou limpar uma temporada não cria nem apaga eventos históricos.

## Favoritos e avaliações pessoais

`GET /favoritos` e `GET /avaliacoes` são subáreas privadas de Minha Lista. Favorito e Sua nota inteira de 1 a 10 coexistem no snapshot mínimo local `user_media_preferences`; remover as duas preferências exclui a linha. A primeira gravação obtém identidade, título, imagem e classificação Anime no servidor, enquanto edições posteriores e as listagens funcionam somente com dados locais.

Essas preferências não exigem nem criam itens em Minha Lista, Histórico, Agenda ou progresso. Remover dados de qualquer um desses domínios também não remove favoritos ou avaliações. A nota pessoal não substitui a avaliação do catálogo TMDB.

## Agenda pessoal

`GET /agenda` organiza intenções futuras escolhidas explicitamente pelo usuário para filmes, séries e episódios, sempre com uma data diária. Itens que passam da data são preservados como atrasados até serem reagendados ou removidos. A Agenda usa snapshots mínimos locais e permanece independente de Minha Lista, progresso e Histórico: nenhuma ação em um desses domínios altera automaticamente os demais. Não há descoberta automática de lançamentos, horários ou notificações nesta etapa.

## Estatísticas pessoais

`GET /estatisticas` apresenta a jornada privada em números usando exclusivamente dados locais de Histórico, Minha Lista, progresso, Agenda e preferências. A leitura não consulta o TMDB e inclui totais de favoritos, títulos avaliados e média pessoal. Novos eventos históricos congelam a duração conhecida do filme ou episódio; quando ela for desconhecida, a interface informa explicitamente que o tempo registrado é parcial.

Eventos antigos continuam válidos com duração `NULL`. O comando manual e idempotente `composer history:backfill-duration` consulta no máximo uma vez cada filme e cada temporada TMDB necessários, preenche somente `duration_minutes` e nunca exibe o token. Ele não possui retry ou espera automática.

A área **Sobre / Créditos** usa um logo oficial aprovado, menos proeminente que a marca Flickary, e inclui o aviso exigido: “This product uses the TMDB API but is not endorsed or certified by TMDB.” Uso e eventual monetização devem continuar obedecendo aos termos e ao licenciamento vigentes do TMDB.

## Porta local

Cada projeto recebe uma reserva por caminho absoluto. O registro continua em `~/.modeloPHP/ports.json` por compatibilidade com outros projetos derivados da mesma fundação. Esse nome é deliberadamente compartilhado: alterá-lo criaria uma segunda fonte de reservas e poderia reintroduzir conflitos de porta.

O registro é local, fica fora do Git e não contém credenciais. Consulte [desenvolvimento local](docs/LOCAL_DEVELOPMENT.md).

## Perfis públicos e seguidores

`GET /perfil` e `GET /u/{username}` compartilham uma Profile Experience cinematográfica com capa personalizada ou composição de pôsteres dos favoritos já autorizados, avatar, identidade, contadores, estatísticas compactas e até seis favoritos. O editor pessoal fica recolhido até ser solicitado e abre automaticamente quando há erro de validação; controles de conta e segurança permanecem em uma área secundária.

No perfil público, favoritos só são consultados e usados na capa quando `canViewContent` autoriza o visitante. Perfis privados sem acesso não recebem títulos, paths de imagem ou metadados derivados desses itens; capa personalizada e metadata pública mantêm a política anterior. O `TmdbSnapshotImageService` resolve pôsteres com uma única configuração por request e a identidade, as ações sociais e os fallbacks continuam funcionais quando o TMDB está indisponível.

As páginas `/u/{username}/seguidores` e `/u/{username}/seguindo` usam paginação SQL. A descoberta local de pessoas fica em `/usuarios`, pesquisando username e nome de exibição sem consultar o TMDB. Perfis privados recebem solicitações que precisam ser aceitas; pending nunca equivale a follow ativo.

## Mensagens privadas

`GET /mensagens` apresenta a caixa privada de conversas 1:1. Uma nova mensagem só pode ser enviada quando os dois usuários se seguem por relações aceitas em `user_follows`; follow unilateral e solicitação pendente não habilitam a conversa. A primeira mensagem cria o único par canônico e as seguintes reutilizam essa conversa.

Se a relação mútua terminar, o histórico permanece legível para os participantes em modo somente leitura. Restabelecer os dois follows devolve a permissão de envio na mesma conversa. Mensagens são texto simples UTF-8 de até 2.000 caracteres, com não lidas próprias; abrir uma conversa por GET nunca marca leitura, que exige POST com CSRF.

Não há anexos, rich text, auto-link, edição, remoção, grupos, polling ou realtime. Mensagens também não duplicam eventos em notificações sociais.

## Feed Social de visualizações

`GET /social` é privado e apresenta, em ordem cronológica de registro, somente eventos reais de `watch_history` compartilhados pelas pessoas que o usuário segue. O feed é uma projeção local desse event log, não uma segunda fonte de eventos: corrigir `watched_on` atualiza o card, apagar o Histórico remove a atividade e reassistidas continuam separadas. Agenda, Minha Lista, progresso, favoritos e avaliações nunca entram no feed.

A Social Experience organiza cada publicação em autor, conteúdo poster-first e interações compactas. Filme, episódio e Anime preservam os snapshots locais e destinos reais; datas derivam de `watched_on`, enquanto a ordenação continua respeitando o registro do evento. O detalhe compartilha a mesma apresentação, posiciona o compositor antes da conversa e recolhe remoção e denúncia em disclosures acessíveis sem JavaScript.

O compartilhamento nasce desativado e exige opt-in em `/perfil`. A ativação grava um cutoff; nenhum Histórico anterior é publicado retroativamente. O início do follow aprovado cria um segundo cutoff, de modo que novos followers também não recebem backlog. A visibilidade é exatamente `accepted follow AND sharing enabled AND event.created_at >= sharing_since AND event.created_at >= follow.created_at`. Requests pendentes de perfis privados não autorizam nada.

Desativar a preferência oculta imediatamente todas as atividades, pois o feed não persiste cópias. Reativá-la cria um novo cutoff e não restaura eventos anteriores. A listagem usa SQL paginado e snapshots locais; pode consultar `/configuration` uma vez para pôsteres, mas permanece funcional quando o TMDB está offline.

Fragments de `/social`, `/social/atividades/{id}`, `/perfil/comentarios`, `/usuarios` e `/perfil/solicitacoes` nunca entram no cache efêmero da navegação parcial. Assim, Back/Forward e visitas repetidas sempre revalidam follows, consentimento, bloqueios, mute e acesso no servidor; nenhuma informação social é gravada em storage persistente do navegador.

Cada atividade visível pode receber uma curtida por usuário. A mesma regra do feed autoriza `POST /social/atividades/{id}/curtir`; a PK composta de `social_activity_likes` garante idempotência e o card traz contagem e estado pessoal sem N+1. A curtida não cria atividade, não altera `watch_history`, não gera notificação nem expõe lista de pessoas. Apagar o evento no Histórico remove suas curtidas por cascade.

`GET /social/atividades/{id}` abre a conversa de uma atividade visível. Comentários são texto simples de até 500 caracteres, paginados do mais recente para o mais antigo, e usam `watch_history.id` como identidade da atividade. Followers só podem ler e publicar enquanto a atividade permanece visível; o autor da atividade conserva acesso de arquivo, mas só comenta quando seu compartilhamento atual inclui o evento. O autor do comentário pode removê-lo mesmo após perder acesso, e o autor da atividade pode moderar sua própria conversa. Unfollow e desativação do compartilhamento não apagam comentários; apagar a atividade ou o autor do comentário remove as linhas relacionadas por cascade. `/perfil/comentarios` reúne o histórico privado do usuário. Comentários não viram eventos. Não há replies, rich text, notificações ou chamadas de detalhes ao TMDB.

## Compartilhamento e prévias sociais

Perfis em `/u/{username}` e detalhes em `/filmes/{id}` e `/series/{id}` publicam canonical e Open Graph no HTML server-side. A base absoluta vem exclusivamente de `APP_URL`, inclusive quando a aplicação usa um path-base; por isso essa variável deve representar o endereço público correto em produção.

As páginas oferecem Web Share nativo quando suportado, cópia via Clipboard API e um link readonly para cópia manual sem JavaScript. O comportamento é progressive enhancement: nenhuma plataforma social, SDK externo, token, contador ou parâmetro de tracking é integrado diretamente. Perfis privados recebem descrição social genérica, e metadados de mídia nunca incluem o estado pessoal do visitante.

## Arquitetura

```text
Browser
   ↓
public/index.php
   ↓
Router
   ↓
Controller
   ↓
Service (quando necessário)
   ├─→ Integration (serviço externo)
   └─→ Repository (persistência)
          ↓
       PDO / MySQL
```

Services são opcionais e devem coordenar regras ou integrações reais. Repositories concentram SQL explícito quando a persistência existir. Models só devem ser criados quando trouxerem valor concreto; não há ORM.

Estrutura principal:

```text
app/                 Núcleo, controllers e futuro código de domínio
bootstrap/app.php    Inicialização e composição da aplicação
config/              Configuração derivada do ambiente
database/            Migrations SQL e seeds opcionais
Designer/            Referência oficial de identidade visual
docs/                Arquitetura, segurança e desenvolvimento local
public/              Único Document Root público
resources/views/     Layouts e páginas PHP
routes/web.php       Rotas HTTP explícitas
storage/             Cache e logs locais
tests/               Testes automatizados
bin/                 Ferramentas de desenvolvimento e deploy
```

Leia [arquitetura](docs/ARCHITECTURE.md) e o [plano de estudo e revisão](docs/PLANO_DE_ESTUDO_E_REVISAO.md) para conhecer a fundação herdada e suas decisões.

## Rotas atuais

- `GET /` — Home visual inicial do Flickary;
- `GET /login` — entrada explícita com Google Identity Services e Facebook Login;
- `POST /auth/google` — valida a resposta server-side do Google;
- `GET /auth/facebook` — inicia o Authorization Code Flow do Facebook para visitantes;
- `GET /auth/facebook/callback` — valida `state`, troca o código no servidor e resolve a identidade Facebook;
- `GET|POST /onboarding/username` — conclui uma nova conta com username;
- `GET|POST /perfil` — exibe e atualiza display name, bio, privacidade e opt-in do Feed Social do usuário autenticado;
- `GET /u/{username}` — perfil público resolvido exclusivamente pelo username;
- `GET /u/{username}/seguidores` e `GET /u/{username}/seguindo` — conexões sociais paginadas;
- `POST /u/{username}/seguir`, `POST /u/{username}/cancelar-solicitacao` e `POST /u/{username}/deixar-de-seguir` — follow público imediato ou solicitação privada, sempre com CSRF;
- `GET /perfil/solicitacoes` — solicitações pendentes recebidas, paginadas em SQL;
- `POST /perfil/solicitacoes/{username}/aceitar|recusar` — decisão do proprietário autenticado sobre uma solicitação;
- `GET /usuarios` — busca pública local por username ou nome de exibição;
- `GET /social` — feed privado e cronológico de visualizações compartilhadas por follows aceitos;
- `POST /social/atividades/{id}/curtir|descurtir` — interação idempotente sobre atividade visível do feed;
- `GET /social/atividades/{id}` e `POST /social/atividades/{id}/comentarios` — detalhe privado e criação de comentário em atividade autorizada;
- `POST /social/comentarios/{id}/remover` — remoção pelo autor do comentário ou moderação pelo autor da atividade;
- `GET /perfil/comentarios` — histórico privado e paginado dos comentários do usuário autenticado;
- `GET /notificacoes` — caixa privada e paginada de notificações sociais;
- `POST /notificacoes/{id}/abrir` e `POST /notificacoes/ler-todas` — marca uma ou todas as notificações como lidas, com CSRF;
- `GET /mensagens` e `GET /mensagens/com/{username}` — caixa e histórico privado de mensagens 1:1;
- `POST /mensagens/com/{username}` e `POST /mensagens/com/{username}/ler|abrir` — envio e leitura com follow mútuo, ownership e CSRF;
- `POST /perfil/conexoes/facebook` — inicia a conexão segura do Facebook à conta autenticada;
- `GET /buscar` — pesquisa pública de filmes e séries no TMDB, com filtros e paginação específica;
- `GET /anime` — descoberta pública de filmes e séries classificados como Anime dentro do catálogo TMDB;
- `GET /filmes/{id}` — detalhes públicos básicos de um filme TMDB;
- `GET /series/{id}` — detalhes públicos básicos de uma série TMDB;
- `POST /filmes/{id}/preferencias` e `POST /series/{id}/preferencias` — salva Favorito e Sua nota autenticados;
- `GET /series/{id}/temporadas/{season}` — temporada pública e episódios, com progresso e registro histórico autenticados;
- `POST /filmes/{id}/historico` — registra uma visualização de filme autenticada;
- `POST /series/{id}/temporadas/{season}/episodios/{episode}/historico` — registra uma visualização de episódio autenticada;
- `GET /minha-lista` — estado atual privado de filmes e séries;
- `GET /favoritos` — favoritos privados, filtráveis e paginados;
- `GET /avaliacoes` — avaliações pessoais privadas, filtráveis e paginadas;
- `GET /historico` — linha do tempo privada, filtrável e paginada;
- `GET /agenda` — agenda pessoal privada, filtrável e paginada de filmes, séries e episódios;
- `GET /estatisticas` — estatísticas pessoais privadas calculadas somente com dados locais;
- `POST /filmes/{id}/agenda`, `POST /series/{id}/agenda` e `POST /series/{id}/temporadas/{season}/episodios/{episode}/agenda` — cria ou reagenda uma intenção futura;
- `POST /agenda/{id}` e `POST /agenda/{id}/remover` — reagenda ou remove um item próprio;
- `POST /historico/{id}` — corrige somente a data de um evento próprio;
- `POST /historico/{id}/remover` — remove um evento próprio;
- `GET /sobre` — apresentação do Flickary e créditos da integração TMDB;
- `POST /logout` — encerra a sessão com proteção CSRF;
- `GET /health` — liveness check simples com `{"status":"ok"}`;
- demais combinações de método e caminho — página 404.

O endpoint `/health` não consulta banco nem expõe ambiente, servidor, caminhos ou configurações internas.

## Seguidores e perfis privados

Perfis públicos recebem follows imediatamente. Perfis privados recebem uma solicitação pendente, que não conta como follower e não autoriza conteúdo; somente a aceitação cria `user_follows` e libera os agregados já exibidos por `/u/{username}`. A página `/perfil/solicitacoes` permite aceitar ou recusar, e o requester pode cancelar antes da decisão.

Mudar de público para privado preserva followers já aceitos. Mudar de privado para público converte, na mesma transação da atualização do perfil, todas as solicitações pendentes em follows. A migration `000010` trata o legado de forma distinta: follows antigos direcionados a perfis privados viram solicitações, evitando concessão silenciosa de acesso.

## Notificações sociais

`/notificacoes` reúne solicitações para seguir, novos seguidores públicos, solicitações aceitas, curtidas e comentários em grupos temporais compactos. O badge do layout mostra somente a contagem não lida (até `99+`) no próximo request HTML normal. Abrir ou marcar todas como lidas usa POST, CSRF e destino definido no servidor.

A migration cria notificações apenas para solicitações ainda pendentes. Follows aceitos, curtidas e comentários antigos não recebem backfill. Cancelar ou recusar uma solicitação remove sua notificação; descurtir remove a notificação da curtida; excluir comentário ou histórico limpa notificações relacionadas por cascade. A caixa não usa TMDB e não possui push, e-mail, polling, WebSocket ou SSE.

## Communication Experience

`/mensagens` usa uma inbox paginada e compacta com preview, horário, badge não lido e indicação de somente leitura. Conversas preservam o histórico em ordem cronológica dentro da página, agrupam mensagens por data e usam balões distintos para envio e recebimento. A página 1 contém as mensagens mais recentes; os links server-side levam às páginas anteriores e de volta às mais recentes.

O compositor fica no fluxo normal da página, envia texto simples por POST com CSRF e mantém o conteúdo após erro de validação. Abrir uma conversa não altera dados via GET: mensagens não lidas são abertas ou marcadas por formulários POST explícitos. Denúncias permanecem disponíveis somente nas mensagens recebidas elegíveis.

Inbox, conversa e notificações definem seus fragments como não cacheáveis. Os badges do App Shell são atualizados no próximo HTML completo, pois a navegação parcial não usa polling, WebSocket ou atualização otimista. Avatars remotos exigem HTTPS, têm tamanho de URL limitado, `no-referrer` e fallback por inicial.

## Home cinematográfica

A Home combina um destaque real e prateleiras de tendências e lançamentos do TMDB com a jornada visual Passado · Presente · Futuro. Para contas autenticadas, itens em andamento, agenda e histórico usam snapshots locais e aparecem antes das seções editoriais secundárias. Visitantes recebem conteúdo editorial sem consultas pessoais; quando o TMDB fica indisponível, a página preserva um fallback compacto e navegável.

## Jornada pessoal

Minha Lista, Agenda e Histórico representam Presente, Futuro e Passado com navegação compacta e responsiva. Filtros e paginação continuam server-side por GET; reagendamento, correção de data e remoção permanecem em POST com CSRF e redirect 303. Pôsteres usam os snapshots locais existentes e uma única configuração de imagens TMDB por request. Somente estados globais vazios consultam a prateleira de tendências, com fallback seguro quando o catálogo está indisponível.

## Coleções e estatísticas

Favoritos e Avaliações reutilizam o grid poster-first da jornada pessoal, com filtros por tipo em links GET, paginação server-side, nota de 1 a 10 e fallback local quando imagens TMDB não estão disponíveis. Estados globalmente vazios podem exibir a mesma prateleira editorial resiliente da Minha Lista; filtros vazios permanecem locais.

Estatísticas apresenta o tempo conhecido sem estimar durações ausentes, mantém progresso atual separado do Histórico e organiza atividade mensal, Minha Lista, Agenda, Anime, favoritos e avaliações usando exclusivamente o DTO local existente. Os fragments de `/favoritos`, `/avaliacoes` e `/estatisticas` nunca entram no cache de navegação em memória.

## Identidade visual

A pasta `Designer/` contém a referência oficial da identidade visual do Flickary, incluindo o conceito **Cinematic Dark — Deep Blue**.

Ela é documentação de design, não uma pasta de assets de produção. Seus arquivos não são servidos por `public/` e não fazem parte do mirror HostGator.

## Segurança

A fundação mantém:

- secrets somente em `.env`;
- prepared statements PDO e proibição de concatenar input em SQL;
- escape de saída dinâmica com `e()`;
- CSRF e validação backend disponíveis para futuras ações mutáveis;
- cookies HttpOnly, SameSite e Secure sob HTTPS;
- tratamento de erros apropriado para produção;
- logs fora do Document Root e sem secrets;
- ações mutáveis fora de GET;
- uploads fora do Git e protegidos contra execução de PHP;
- `public/` como único Document Root.

Leia a política completa em [docs/SECURITY.md](docs/SECURITY.md).

## Bloquear e silenciar

As rotas privadas `GET /perfil/bloqueados` e `GET /perfil/silenciados` gerenciam os controles sociais. As mutations usam POST, CSRF e o username da rota: `/u/{username}/bloquear`, `/u/{username}/silenciar`, `/u/{username}/dessilenciar` e `/perfil/bloqueados/{username}/desbloquear`.

Bloquear estabelece uma fronteira bilateral para usuários autenticados: remove follows e solicitações nos dois sentidos, elimina mutes e notificações do par e impede perfil, busca e novas interações. Mensagens, comentários e curtidas históricas são preservados; a conversa existente fica somente leitura. Desbloquear remove apenas a row de bloqueio e nunca restaura relações.

Como perfis públicos continuam públicos, o bloqueio autenticado não impede que uma pessoa deslogada acesse uma URL pública. Silenciar é apenas uma preferência unilateral do Feed Social: exige follow atual, não remove perfil, mensagens ou notificações e não altera a autorização de likes e comentários diretos.

## Suspensões e ações administrativas

Administradores podem aplicar suspensões temporárias de 24 horas, 7 dias ou 30 dias a partir de uma denúncia pendente. Uma suspensão existente é estendida a partir do término atual, nunca encurtada. A sessão já aberta é invalidada no request seguinte e Google/Facebook não criam nova sessão enquanto `suspended_until` estiver no futuro; a expiração é automática, sem cron. Uma reativação antecipada exige nota administrativa e gera nova entrada de auditoria.

Suspender bloqueia o uso autenticado da conta, mas não apaga perfil, histórico, lista, follows, mensagens ou conteúdo social. A pessoa ainda pode navegar como visitante. Nesta etapa, a única remoção administrativa de conteúdo é a do comentário especificamente denunciado; não existem remoção de DM/perfil, ban permanente ou exclusão de conta.

Cada suspensão, reativação e remoção de comentário é registrada em `moderation_actions`, com snapshots, administrador, denúncia e vigência quando aplicável. A trilha fica em `/admin/acoes`; o estado de uma conta fica em `/admin/usuarios/{username}`. Reporter e usuário suspenso não veem duração, nota, administrador ou motivo interno da sanção.

## Produção e HostGator

Em produção, use pelo menos:

```env
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE=true
```

O comando abaixo gera um mirror local baseado em allowlist:

```bash
composer deploy:hostgator
```

O mirror fica em `deploy/hostgator/mirror/`, fora do Git. Ele não inclui `.env`, arquivos de servidor, testes, documentação, `Designer/`, uploads, logs ou cache; também não transmite arquivos nem executa migrations.

Consulte [deploy para HostGator/cPanel](deploy/hostgator/README.md).
