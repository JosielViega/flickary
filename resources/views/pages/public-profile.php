<?php

declare(strict_types=1);

/** @var \App\Social\PublicProfile $profile */
/** @var ?\App\Social\PublicProfileStatistics $statistics */
/** @var \App\Social\FollowRelationshipState $relationshipState */
$initial = mb_strtoupper(mb_substr($profile->displayName !== '' ? $profile->displayName : $profile->username, 0, 1));
$months = [1=>'janeiro',2=>'fevereiro',3=>'março',4=>'abril',5=>'maio',6=>'junho',7=>'julho',8=>'agosto',9=>'setembro',10=>'outubro',11=>'novembro',12=>'dezembro'];
$joined = null;
try { $date = new DateTimeImmutable($profile->createdAt); $joined = 'Desde ' . $months[(int) $date->format('n')] . ' de ' . $date->format('Y'); } catch (Throwable) {}
$hours = $statistics === null ? 0 : intdiv($statistics->knownMinutes, 60);
$minutes = $statistics === null ? 0 : $statistics->knownMinutes % 60;
$coverPosters = $canViewContent ? array_slice(array_values($posterUrls ?? []), 0, 4) : [];
?>
<section class="profile-experience public-profile" aria-labelledby="public-profile-title">
    <?php foreach (($messages['success'] ?? []) as $message): ?><p class="form-alert form-alert--success" role="status"><?= e((string) $message) ?></p><?php endforeach; ?>
    <?php foreach (($messages['error'] ?? []) as $message): ?><p class="form-alert form-alert--error" role="alert"><?= e((string) $message) ?></p><?php endforeach; ?>

    <article class="profile-hero">
        <div class="profile-cover<?= $coverPosters !== [] && $profile->coverUrl === null ? ' profile-cover--posters' : '' ?>" aria-label="Capa do perfil">
            <div class="profile-cover__fallback" aria-hidden="true"><span class="profile-cover__signature">Passado · Presente · Futuro</span></div>
            <?php if ($profile->coverUrl === null && $coverPosters !== []): ?>
                <div class="profile-cover__posters" aria-hidden="true"><?php foreach ($coverPosters as $posterUrl): ?><img src="<?= e($posterUrl) ?>" alt="" loading="eager" decoding="async"><?php endforeach; ?></div>
            <?php elseif ($profile->coverUrl !== null): ?>
                <img class="profile-cover__image" src="<?= e($profile->coverUrl) ?>" alt="" loading="eager" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true">
            <?php endif; ?>
        </div>
        <div class="profile-identity">
            <div class="profile-avatar" aria-label="Avatar de <?= e($profile->displayName) ?>"><span class="profile-avatar__fallback" aria-hidden="true"><?= e($initial !== '' ? $initial : 'F') ?></span><?php if ($profile->avatarUrl !== null): ?><img src="<?= e($profile->avatarUrl) ?>" alt="Avatar de <?= e($profile->displayName) ?>" loading="eager" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true"><?php endif; ?></div>
            <div class="profile-identity__copy">
                <h1 id="public-profile-title"><?= e($profile->displayName) ?></h1>
                <p class="profile-handle">@<?= e($profile->username) ?></p>
                <?php if ($profile->bio !== null && $profile->bio !== ''): ?><p class="profile-bio"><?= nl2br(e($profile->bio)) ?></p><?php endif; ?>
                <div class="profile-social-counts" aria-label="Conexões"><a href="/u/<?= rawurlencode($profile->username) ?>/seguidores"><strong><?= e((string) $followersCount) ?></strong> Seguidores</a><a href="/u/<?= rawurlencode($profile->username) ?>/seguindo"><strong><?= e((string) $followingCount) ?></strong> Seguindo</a></div>
                <div class="profile-identity__meta"><?php if ($profile->isPrivate): ?><span class="profile-visibility is-private">Perfil privado</span><?php endif; ?><?php if ($joined !== null): ?><span><?= e($joined) ?></span><?php endif; ?></div>
            </div>
            <div class="profile-action-rail">
                <div class="profile-action-rail__primary">
                    <?php if ($isOwner): ?>
                        <a class="button button--primary" href="/perfil#editar-perfil">Editar perfil</a>
                    <?php elseif (!$auth->check()): ?>
                        <a class="button button--primary" href="/login">Entre para seguir</a>
                    <?php elseif ($relationshipState === \App\Social\FollowRelationshipState::Following): ?>
                        <span class="relationship-state">✓ Seguindo</span>
                    <?php elseif ($relationshipState === \App\Social\FollowRelationshipState::Pending): ?>
                        <span class="relationship-state">Solicitação enviada</span>
                    <?php else: ?>
                        <form method="post" action="/u/<?= rawurlencode($profile->username) ?>/seguir"><?= $csrf->field() ?><button class="button button--primary" type="submit"><?= $profile->isPrivate ? 'Solicitar para seguir' : 'Seguir' ?></button></form>
                    <?php endif; ?>
                    <?php if (($canMessage ?? false) === true || ($hasConversation ?? false) === true): ?><a class="button button--secondary" href="/mensagens/com/<?= rawurlencode($profile->username) ?>"><?= ($canMessage ?? false) === true ? 'Mensagem' : 'Ver conversa' ?></a><?php endif; ?>
                </div>
                <details class="profile-action-panel">
                    <summary>Mais ações</summary>
                    <div class="profile-action-panel__body">
                        <?php if (!$isOwner && $auth->check() && $relationshipState === \App\Social\FollowRelationshipState::Following): ?>
                            <form method="post" action="/u/<?= rawurlencode($profile->username) ?>/deixar-de-seguir"><?= $csrf->field() ?><button class="profile-menu-action" type="submit">Deixar de seguir</button></form>
                            <form method="post" action="/u/<?= rawurlencode($profile->username) ?>/<?= ($isMuted ?? false) ? 'dessilenciar' : 'silenciar' ?>"><?= $csrf->field() ?><button class="profile-menu-action" type="submit"><?= ($isMuted ?? false) ? 'Deixar de silenciar' : 'Silenciar no Social' ?></button></form>
                        <?php elseif (!$isOwner && $auth->check() && $relationshipState === \App\Social\FollowRelationshipState::Pending): ?>
                            <form method="post" action="/u/<?= rawurlencode($profile->username) ?>/cancelar-solicitacao"><?= $csrf->field() ?><button class="profile-menu-action" type="submit">Cancelar solicitação</button></form>
                        <?php endif; ?>
                        <?php if (!$isOwner && $auth->check()): ?><form method="post" action="/u/<?= rawurlencode($profile->username) ?>/bloquear"><?= $csrf->field() ?><button class="profile-menu-action profile-menu-action--danger" type="submit">Bloquear</button></form><a class="profile-menu-action profile-menu-action--danger" href="/u/<?= rawurlencode($profile->username) ?>/reportar">Reportar</a><?php endif; ?>
                        <?php if (is_array($shareData ?? null)): ?><details class="profile-share-disclosure"><summary>Compartilhar</summary><?php require dirname(__DIR__) . '/components/share-actions.php'; ?></details><?php endif; ?>
                    </div>
                </details>
            </div>
        </div>
    </article>

    <?php if ($profile->isPrivate && $isOwner): ?>
        <p class="profile-private-note" role="status"><strong>Seu perfil está privado.</strong> Esta é a sua prévia; seguidores aprovados também podem acessar os conteúdos reservados.</p>
    <?php elseif ($profile->isPrivate && !$canViewContent): ?>
        <section class="profile-locked" aria-labelledby="private-profile-title"><span aria-hidden="true">●</span><div><h2 id="private-profile-title">Perfil privado</h2><p><?= $relationshipState === \App\Social\FollowRelationshipState::Pending ? 'Sua solicitação está aguardando aprovação.' : 'Siga este perfil para acompanhar sua jornada.' ?></p></div></section>
    <?php endif; ?>

    <?php if ($canViewContent && $statistics !== null): ?>
        <?php if ($favorites !== []): ?>
            <section class="profile-favorite-shelf" aria-labelledby="favorites-title"><header><h2 id="favorites-title">Favoritos</h2></header><div class="profile-favorites-track"><?php foreach ($favorites as $favorite): $posterKey=$favorite->mediaType.':'.$favorite->sourceId; ?><a class="profile-favorite" href="<?= e($favorite->url()) ?>"><span class="profile-favorite__poster"><span aria-hidden="true">F</span><?php if (is_string($posterUrls[$posterKey] ?? null)): ?><img src="<?= e($posterUrls[$posterKey]) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span><strong><?= e($favorite->title) ?></strong><small><?= $favorite->isAnime ? 'Anime' : ($favorite->mediaType === 'movie' ? 'Filme' : 'Série') ?><?= $favorite->year() ? ' · '.e((string)$favorite->year()) : '' ?></small><?php if ($favorite->rating !== null): ?><b>Nota do perfil: <?= e((string)$favorite->rating) ?>/10</b><?php endif; ?></a><?php endforeach; ?></div></section>
        <?php endif; ?>
        <section class="profile-journey" aria-labelledby="journey-title"><header><h2 id="journey-title">Jornada</h2></header><div class="profile-stats"><span><strong><?= e((string) $statistics->libraryItems) ?></strong> na coleção</span><span><strong><?= e((string) $statistics->favoriteItems) ?></strong> favoritos</span><span><strong><?= e((string) $statistics->ratedItems) ?></strong> avaliados</span><span><strong><?= $statistics->averageRating === null ? '—' : e(number_format($statistics->averageRating, 1, ',', '.')) ?></strong> nota média</span><span><strong><?= e((string) $statistics->historyViews) ?></strong> visualizações</span><span><strong><?= e($hours > 0 ? $hours . 'h ' . $minutes . 'min' : $minutes . 'min') ?><?= $statistics->unknownDurationViews > 0 ? '*' : '' ?></strong> registrados</span></div><?php if ($statistics->unknownDurationViews > 0): ?><p class="profile-stats__note">* Tempo parcial: existem registros sem duração conhecida.</p><?php endif; ?></section>
    <?php endif; ?>
</section>
