<?php

declare(strict_types=1);

/** @var array $profile */
/** @var array $form */
/** @var array $errors */
/** @var ?\App\Social\PublicProfileStatistics $statistics */

$displayName = (string) $profile['display_name'];
$username = (string) $profile['username'];
$initialSource = $displayName !== '' ? $displayName : $username;
$initial = mb_strtoupper(mb_substr($initialSource, 0, 1));
$avatarUrl = $profile['avatar_url'] ?? null;
$coverUrl = $profile['cover_url'] ?? null;
$bio = $profile['bio'] ?? null;
$isPrivate = (bool) ($profile['is_private'] ?? false);
$editorOpen = $errors !== [];
$months = [1=>'janeiro',2=>'fevereiro',3=>'março',4=>'abril',5=>'maio',6=>'junho',7=>'julho',8=>'agosto',9=>'setembro',10=>'outubro',11=>'novembro',12=>'dezembro'];
$joined = null;
try {
    $date = new DateTimeImmutable((string) ($profile['created_at'] ?? ''));
    $joined = 'Desde ' . $months[(int) $date->format('n')] . ' de ' . $date->format('Y');
} catch (Throwable) {}
$coverPosters = array_slice(array_values($posterUrls ?? []), 0, 4);
$hours = $statistics === null ? 0 : intdiv($statistics->knownMinutes, 60);
$minutes = $statistics === null ? 0 : $statistics->knownMinutes % 60;
?>
<section class="profile-experience" aria-labelledby="profile-title">
    <?php foreach (($messages['success'] ?? []) as $message): ?>
        <p class="form-alert form-alert--success profile-feedback" role="status"><?= e((string) $message) ?></p>
    <?php endforeach; ?>
    <?php foreach (($messages['error'] ?? []) as $message): ?>
        <p class="form-alert form-alert--error profile-feedback" role="alert"><?= e((string) $message) ?></p>
    <?php endforeach; ?>

    <article class="profile-hero">
        <div class="profile-cover<?= $coverPosters !== [] && !is_string($coverUrl) ? ' profile-cover--posters' : '' ?>" aria-label="Capa do perfil">
            <div class="profile-cover__fallback" aria-hidden="true"><span class="profile-cover__signature">Passado · Presente · Futuro</span></div>
            <?php if (!is_string($coverUrl) && $coverPosters !== []): ?>
                <div class="profile-cover__posters" aria-hidden="true">
                    <?php foreach ($coverPosters as $posterUrl): ?><img src="<?= e($posterUrl) ?>" alt="" loading="eager" decoding="async"><?php endforeach; ?>
                </div>
            <?php elseif (is_string($coverUrl)): ?>
                <img class="profile-cover__image" src="<?= e($coverUrl) ?>" alt="" loading="eager" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true">
            <?php endif; ?>
        </div>
        <div class="profile-identity">
            <div class="profile-avatar" aria-label="Avatar de <?= e($displayName) ?>">
                <span class="profile-avatar__fallback" aria-hidden="true"><?= e($initial !== '' ? $initial : 'F') ?></span>
                <?php if (is_string($avatarUrl)): ?><img src="<?= e($avatarUrl) ?>" alt="Avatar de <?= e($displayName) ?>" loading="eager" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true"><?php endif; ?>
            </div>
            <div class="profile-identity__copy">
                <h1 id="profile-title"><?= e($displayName) ?></h1>
                <p class="profile-handle">@<?= e($username) ?></p>
                <?php if (is_string($bio) && $bio !== ''): ?><p class="profile-bio"><?= nl2br(e($bio)) ?></p><?php else: ?><a class="profile-bio-link" href="#editar-perfil">Adicionar bio</a><?php endif; ?>
                <div class="profile-social-counts" aria-label="Conexões">
                    <a href="/u/<?= rawurlencode($username) ?>/seguidores"><strong><?= e((string) $followersCount) ?></strong> Seguidores</a>
                    <a href="/u/<?= rawurlencode($username) ?>/seguindo"><strong><?= e((string) $followingCount) ?></strong> Seguindo</a>
                </div>
                <div class="profile-identity__meta"><span class="profile-visibility<?= $isPrivate ? ' is-private' : '' ?>"><?= $isPrivate ? 'Perfil privado' : 'Perfil público' ?></span><?php if ($joined !== null): ?><span><?= e($joined) ?></span><?php endif; ?></div>
            </div>
            <div class="profile-action-rail">
                <a class="button button--secondary" href="#editar-perfil">Editar perfil</a>
                <a class="profile-inline-link" href="/u/<?= rawurlencode($username) ?>">Ver perfil público →</a>
                <details class="profile-action-panel"><summary>Compartilhar</summary><div class="profile-action-panel__body"><?php require dirname(__DIR__) . '/components/share-actions.php'; ?></div></details>
            </div>
        </div>
    </article>

    <?php if ($statistics !== null): ?>
        <section class="profile-journey" aria-labelledby="profile-journey-title">
            <header><h2 id="profile-journey-title">Minha jornada</h2><a href="/estatisticas">Ver estatísticas →</a></header>
            <div class="profile-stats">
                <span><strong><?= e((string) $statistics->libraryItems) ?></strong> na coleção</span>
                <span><strong><?= e((string) $statistics->favoriteItems) ?></strong> favoritos</span>
                <span><strong><?= e((string) $statistics->ratedItems) ?></strong> avaliados</span>
                <span><strong><?= e((string) $statistics->historyViews) ?></strong> visualizações</span>
                <span><strong><?= e($hours > 0 ? $hours . 'h ' . $minutes . 'min' : $minutes . 'min') ?><?= $statistics->unknownDurationViews > 0 ? '*' : '' ?></strong> registrados</span>
            </div>
            <?php if ($statistics->unknownDurationViews > 0): ?><p class="profile-stats__note">* Tempo parcial: <?= e((string) $statistics->unknownDurationViews) ?> registro(s) não possui(em) duração conhecida.</p><?php endif; ?>
            <nav class="profile-shortcuts" aria-label="Atalhos da sua jornada">
                <a href="/minha-lista">Minha Lista</a><a href="/favoritos">Favoritos</a><a href="/avaliacoes">Avaliações</a><a href="/historico">Histórico</a><a href="/estatisticas">Estatísticas</a><a href="/agenda">Agenda</a>
            </nav>
        </section>
    <?php endif; ?>

    <section class="profile-favorite-shelf" aria-labelledby="profile-favorites-title">
        <header><h2 id="profile-favorites-title">Seus favoritos</h2><a href="/favoritos">Ver todos →</a></header>
        <?php if (($favorites ?? []) === []): ?>
            <div class="profile-empty-inline"><span>Adicione seus títulos preferidos.</span><a href="/buscar">Explorar</a></div>
        <?php else: ?>
            <div class="profile-favorites-track">
                <?php foreach ($favorites as $favorite): $posterKey = $favorite->mediaType . ':' . $favorite->sourceId; ?>
                    <a class="profile-favorite" href="<?= e($favorite->url()) ?>">
                        <span class="profile-favorite__poster"><span aria-hidden="true">F</span><?php if (is_string($posterUrls[$posterKey] ?? null)): ?><img src="<?= e($posterUrls[$posterKey]) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
                        <strong><?= e($favorite->title) ?></strong><small><?= $favorite->isAnime ? 'Anime' : ($favorite->mediaType === 'movie' ? 'Filme' : 'Série') ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="profile-community" aria-labelledby="profile-community-title">
        <h2 id="profile-community-title">Comunidade</h2>
        <nav><a href="/social">Social</a><a href="/perfil/solicitacoes">Solicitações<?php if ($pendingRequestCount > 0): ?> <span class="profile-count-badge"><?= e((string) $pendingRequestCount) ?></span><?php endif; ?></a><a href="/perfil/comentarios">Meus comentários</a></nav>
    </section>

    <details class="profile-editor" id="editar-perfil"<?= $editorOpen ? ' open' : '' ?>>
        <summary><span><strong>Editar perfil</strong><small>Identidade, privacidade e compartilhamento</small></span></summary>
        <div class="profile-editor__body">
            <?php if (isset($errors['form'])): ?><p class="form-alert form-alert--error" role="alert"><?= e((string) $errors['form']) ?></p><?php endif; ?>
            <form class="profile-form" method="post" action="/perfil" novalidate>
                <?= $csrf->field() ?>
                <div class="profile-field"><label for="display_name">Nome de exibição</label><input id="display_name" name="display_name" type="text" value="<?= e((string) ($form['display_name'] ?? '')) ?>" maxlength="100" required autocomplete="name" aria-describedby="display-name-hint<?= isset($errors['display_name']) ? ' display-name-error' : '' ?>" <?= isset($errors['display_name']) ? 'aria-invalid="true"' : '' ?>><p id="display-name-hint">De 1 a 100 caracteres.</p><?php if (isset($errors['display_name'])): ?><p class="profile-field__error" id="display-name-error" role="alert"><?= e((string) $errors['display_name']) ?></p><?php endif; ?></div>
                <div class="profile-field"><div class="profile-field__label-row"><label for="bio">Bio</label><span>Até 500 caracteres</span></div><textarea id="bio" name="bio" rows="5" maxlength="500" aria-describedby="bio-hint<?= isset($errors['bio']) ? ' bio-error' : '' ?>" <?= isset($errors['bio']) ? 'aria-invalid="true"' : '' ?>><?= e((string) ($form['bio'] ?? '')) ?></textarea><p id="bio-hint">Texto simples; HTML não será interpretado.</p><?php if (isset($errors['bio'])): ?><p class="profile-field__error" id="bio-error" role="alert"><?= e((string) $errors['bio']) ?></p><?php endif; ?></div>
                <label class="privacy-toggle" for="is_private"><input id="is_private" name="is_private" type="checkbox" value="1" <?= (bool) ($form['is_private'] ?? false) ? 'checked' : '' ?>><span class="privacy-toggle__control" aria-hidden="true"><span></span></span><span><strong>Perfil privado</strong><small>Somente seguidores aprovados podem acessar os conteúdos reservados do seu perfil.</small></span></label>
                <label class="privacy-toggle" for="share_watch_activity"><input id="share_watch_activity" name="share_watch_activity" type="checkbox" value="1" <?= (bool) ($form['share_watch_activity'] ?? false) ? 'checked' : '' ?>><span class="privacy-toggle__control" aria-hidden="true"><span></span></span><span><strong>Compartilhar visualizações no Social</strong><small>Novas visualizações poderão aparecer no feed dos seus seguidores. Seu Histórico anterior não será publicado. Agenda, Minha Lista, notas, favoritos e progresso continuam fora do feed.</small></span></label>
                <button class="button button--primary button--wide" type="submit">Salvar alterações</button>
                <p class="profile-form__scope">Username, e-mail, avatar e capa não são alterados aqui.</p>
            </form>
        </div>
    </details>

    <details class="profile-settings">
        <summary><span><strong>Configurações e segurança</strong><small>Controles sociais e caminhos de acesso</small></span></summary>
        <div class="profile-settings__body">
            <nav class="profile-settings__links"><a href="/perfil/bloqueados">Usuários bloqueados</a><a href="/perfil/silenciados">Usuários silenciados</a><a href="/perfil/denuncias">Minhas denúncias</a><?php if (($isAdmin ?? false) === true): ?><a href="/admin/denuncias">Moderação</a><a href="/admin/acoes">Auditoria</a><?php endif; ?></nav>
            <section class="profile-connections" aria-labelledby="profile-connections-title"><h2 id="profile-connections-title">Contas conectadas</h2><ul class="connection-list"><li><span class="connection-provider"><b aria-hidden="true">G</b> Google</span><strong class="connection-state<?= in_array('google', $connectedProviders, true) ? ' is-connected' : '' ?>"><?= in_array('google', $connectedProviders, true) ? 'Conectada' : 'Não conectada' ?></strong></li><li><span class="connection-provider"><b aria-hidden="true">f</b> Facebook</span><?php if (in_array('facebook', $connectedProviders, true)): ?><strong class="connection-state is-connected">Conectada</strong><?php elseif ($facebookEnabled): ?><form method="post" action="/perfil/conexoes/facebook"><?= $csrf->field() ?><button class="connection-action" type="submit">Conectar</button></form><?php else: ?><strong class="connection-state">Indisponível</strong><?php endif; ?></li></ul><p class="profile-connections__privacy">Identificadores externos e tokens nunca são exibidos.</p></section>
        </div>
    </details>
</section>
