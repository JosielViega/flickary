<?php

declare(strict_types=1);

/** @var null|\App\Integrations\Tmdb\TmdbMediaDetails $details */
/** @var array<int,string> $seasonPosterUrls */
/** @var list<\App\Integrations\Tmdb\TmdbMedia> $companionItems */

foreach ($messages ?? [] as $type => $items):
    foreach ($items as $message): ?>
        <div class="flash flash--<?= $type === 'error' ? 'error' : 'success' ?>" role="status"><?= e($message) ?></div>
    <?php endforeach;
endforeach;

if ($details === null): ?>
    <section class="media-detail-state" aria-labelledby="media-detail-state-title">
        <p class="eyebrow">Catálogo Flickary</p>
        <div class="media-detail-state__code" aria-hidden="true"><?= $errorTitle === 'Título não encontrado' ? '404' : '—' ?></div>
        <h1 id="media-detail-state-title"><?= e($errorTitle ?? 'Detalhes indisponíveis') ?></h1>
        <p><?= e($errorMessage ?? 'Não foi possível carregar este título.') ?></p>
        <a class="media-detail__back" href="/buscar">← Voltar para buscar</a>
    </section>
<?php else:
    $authenticated = isset($auth) && $auth instanceof \App\Core\Auth && $auth->check();
    $basePath = $details->mediaType === 'movie' ? '/filmes/' : '/series/';
    $mediaPath = $basePath . $details->sourceId;
    $typeLabel = $details->mediaType === 'movie' ? 'Filme' : 'Série';
    $initial = mb_strtoupper(mb_substr($details->title, 0, 1));
    $releaseYear = $details->year ?? ($details->releaseDate === null ? null : (int) substr($details->releaseDate, 0, 4));
    $runtimeLabel = $details->runtime === null ? null : sprintf(
        '%s%s',
        $details->runtime >= 60 ? intdiv($details->runtime, 60) . 'h' : '',
        $details->runtime % 60 > 0 ? ($details->runtime % 60) . 'min' : '',
    );
    $sortedSeasons = $details->seasons;
    usort($sortedSeasons, static fn ($left, $right): int => ($left->seasonNumber === 0 ? 1 : 0) <=> ($right->seasonNumber === 0 ? 1 : 0) ?: $left->seasonNumber <=> $right->seasonNumber);
    $primarySeason = array_values(array_filter($sortedSeasons, static fn ($season): bool => $season->seasonNumber > 0))[0] ?? ($sortedSeasons[0] ?? null);
    $overview = $details->overview ?? 'Sinopse não disponível.';
    $overviewLong = mb_strlen($overview) > 360;
?>
<article class="media-detail">
    <section class="media-detail__hero" aria-labelledby="media-detail-title">
        <div class="media-detail__backdrop" aria-hidden="true">
            <?php if ($backdropUrl !== null): ?><img src="<?= e($backdropUrl) ?>" alt="" decoding="async" width="1280" height="720"><?php endif; ?>
        </div>
        <div class="media-detail__hero-content">
            <div class="media-detail__poster">
                <span aria-hidden="true"><?= e($initial) ?></span>
                <?php if ($posterUrl !== null): ?><img src="<?= e($posterUrl) ?>" alt="Pôster de <?= e($details->title) ?>" decoding="async" width="500" height="750"><?php endif; ?>
            </div>
            <div class="media-detail__identity">
                <p class="eyebrow"><?= $isAnime ? 'Anime · ' : '' ?><?= e($typeLabel) ?> · TMDB</p>
                <h1 id="media-detail-title"><?= e($details->title) ?></h1>
                <div class="media-detail__metadata" aria-label="Informações principais">
                    <?php if ($releaseYear !== null): ?><span><?= e((string) $releaseYear) ?></span><?php endif; ?>
                    <?php if ($runtimeLabel !== null): ?><span><?= e($runtimeLabel) ?></span><?php endif; ?>
                    <?php if ($details->numberOfSeasons !== null): ?><span><?= e((string) $details->numberOfSeasons) ?> temporadas</span><?php endif; ?>
                    <?php if (($details->voteAverage ?? 0) > 0 && ($details->voteCount ?? 0) > 0): ?><span>TMDB <?= e(number_format($details->voteAverage, 1, ',', '')) ?></span><?php endif; ?>
                </div>
                <?php if ($releaseState === 'upcoming'): ?><p class="media-detail__availability"><strong>Em breve</strong><?php if ($details->releaseDate !== null): ?> · Estreia prevista: <?= e((new DateTimeImmutable($details->releaseDate))->format('d/m/Y')) ?><?php endif; ?></p><?php elseif ($releaseState === 'unknown'): ?><p class="media-detail__availability">Disponibilidade ainda não confirmada</p><?php endif; ?>
                <?php if ($details->genres !== []): ?>
                    <ul class="media-detail__genres" aria-label="Gêneros"><?php foreach ($details->genres as $genre): ?><li><?= e($genre['name']) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
                <?php if ($details->tagline !== null): ?><p class="media-detail__tagline">“<?= e($details->tagline) ?>”</p><?php endif; ?>
                <?php if ($details->originalTitle !== null && $details->originalTitle !== $details->title): ?><p class="media-detail__original">Título original: <?= e($details->originalTitle) ?></p><?php endif; ?>
                <?php if (($details->voteAverage ?? 0) > 0 && ($details->voteCount ?? 0) > 0): ?><p class="media-detail__vote-note"><?= e(number_format($details->voteCount, 0, ',', '.')) ?> avaliações no TMDB</p><?php endif; ?>
            </div>
        </div>
    </section>

    <nav class="media-action-rail media-action-rail--v39" aria-label="Ações do título">
        <?php if (!$authenticated): ?>
            <a class="media-action-chip media-action-chip--primary" href="/login"><svg aria-hidden="true"><use href="<?= $details->mediaType === 'movie' && $releaseState === 'released' ? '#icon-check' : '#icon-bookmark' ?>"/></svg><strong><?= $details->mediaType === 'series' ? 'Ver episódios' : ($releaseState === 'released' ? 'Marcar como assistido' : 'Quero assistir') ?></strong><small>Entrar</small></a>
            <a class="media-action-chip" href="/login"><svg aria-hidden="true"><use href="#icon-bookmark"/></svg><strong>Minha Lista</strong><small>Entrar</small></a>
            <a class="media-action-chip" href="/login"><svg aria-hidden="true"><use href="#icon-heart"/></svg><strong>Favorito</strong><small>Entrar</small></a>
            <?php if (is_array($shareData ?? null)): ?><button class="media-action-chip" type="button" data-action-sheet-open="public-share-sheet"><svg aria-hidden="true"><use href="#icon-more"/></svg><strong>Mais</strong><small>Compartilhar</small></button><?php endif; ?>
        <?php else: ?>
            <?php if ($details->mediaType === 'series' && $primarySeason !== null): ?>
                <a class="media-action-chip media-action-chip--primary" href="<?= e($mediaPath . '/temporadas/' . $primarySeason->seasonNumber) ?>"><svg aria-hidden="true"><use href="#icon-play"/></svg><strong>Ver episódios</strong><small>Acompanhar progresso</small></a>
            <?php elseif ($details->mediaType === 'movie' && $historyRequestKey !== null): ?>
                <button class="media-action-chip media-action-chip--primary" type="button" data-action-sheet-open="watch-sheet"><svg aria-hidden="true"><use href="#icon-check"/></svg><strong><?= ($historySummary?->count ?? 0) > 0 ? 'Assistir novamente' : 'Marcar como assistido' ?></strong><small><?= ($historySummary?->count ?? 0) > 0 ? e((string) $historySummary->count) . ' visualização(ões)' : 'Registrar' ?></small></button>
            <?php else: ?>
                <button class="media-action-chip media-action-chip--primary" type="button" data-action-sheet-open="list-sheet"><svg aria-hidden="true"><use href="#icon-bookmark"/></svg><strong>Quero assistir</strong><small><?= $releaseState === 'upcoming' ? 'Em breve' : 'Planejar' ?></small></button>
            <?php endif; ?>
            <button class="media-action-chip" type="button" data-action-sheet-open="list-sheet"><svg aria-hidden="true"><use href="#icon-bookmark"/></svg><strong>Minha Lista</strong><small><?= $userMedia === null ? 'Adicionar' : e(\App\Media\UserMediaStatus::label($userMedia->status)) ?></small></button>
            <form class="media-action-chip-form" method="post" action="<?= e($mediaPath . '/preferencias') ?>"><?= $csrf->field() ?><input type="hidden" name="intent" value="favorite"><input type="hidden" name="favorite" value="<?= $userPreference?->isFavorite ? '0' : '1' ?>"><button class="media-action-chip<?= $userPreference?->isFavorite ? ' is-active' : '' ?>" type="submit"><svg aria-hidden="true"><use href="#icon-heart"/></svg><strong>Favorito</strong><small><?= $userPreference?->isFavorite ? 'Salvo' : 'Adicionar' ?></small></button></form>
            <button class="media-action-chip" type="button" data-action-sheet-open="rating-sheet"><svg aria-hidden="true"><use href="#icon-star"/></svg><strong>Avaliar</strong><small><?= $userPreference?->rating === null ? ($releaseState === 'released' ? 'Sua nota' : 'Após a estreia') : e((string) $userPreference->rating) . '/10' ?></small></button>
            <button class="media-action-chip" type="button" data-action-sheet-open="more-sheet"><svg aria-hidden="true"><use href="#icon-more"/></svg><strong>Mais</strong><small>Agenda e compartilhar</small></button>
        <?php endif; ?>
    </nav>

    <?php if (!$authenticated && is_array($shareData ?? null)): ?><dialog class="media-action-sheet" id="public-share-sheet" aria-labelledby="public-share-title"><div class="media-action-sheet__header"><h2 id="public-share-title">Compartilhar</h2><button type="button" data-action-sheet-close aria-label="Fechar"><svg aria-hidden="true"><use href="#icon-close"/></svg></button></div><div class="media-action-sheet__body"><?php require dirname(__DIR__) . '/components/share-actions.php'; ?></div></dialog><?php endif; ?>

    <?php if ($authenticated): ?>
        <dialog class="media-action-sheet" id="list-sheet" aria-labelledby="list-sheet-title"><div class="media-action-sheet__header"><h2 id="list-sheet-title">Minha Lista</h2><button type="button" data-action-sheet-close aria-label="Fechar"><svg aria-hidden="true"><use href="#icon-close"/></svg></button></div><div class="media-action-sheet__body"><form method="post" action="<?= e($mediaPath . '/lista') ?>"><?= $csrf->field() ?><fieldset class="media-status-options"><legend>Estado atual</legend><?php foreach ($statusOptions as $value => $label): $statusBlocked = $releaseState !== 'released' && $value !== 'planned'; ?><label><input type="radio" name="status" value="<?= e($value) ?>"<?= ($userMedia?->status ?? 'planned') === $value ? ' checked' : '' ?><?= $statusBlocked ? ' disabled' : '' ?>><span><?= e($label) ?></span></label><?php endforeach; ?></fieldset><button class="button button--primary" type="submit"><?= $userMedia === null ? 'Adicionar à Minha Lista' : 'Salvar status' ?></button></form><?php if ($userMedia !== null): ?><form method="post" action="<?= e($mediaPath . '/lista/remover') ?>"><?= $csrf->field() ?><button class="button button--ghost" type="submit">Remover da Minha Lista</button></form><?php endif; ?></div></dialog>
        <dialog class="media-action-sheet" id="rating-sheet" aria-labelledby="rating-sheet-title"><div class="media-action-sheet__header"><h2 id="rating-sheet-title">Sua avaliação</h2><button type="button" data-action-sheet-close aria-label="Fechar"><svg aria-hidden="true"><use href="#icon-close"/></svg></button></div><div class="media-action-sheet__body"><?php if ($releaseState === 'released'): ?><form method="post" action="<?= e($mediaPath . '/preferencias') ?>"><?= $csrf->field() ?><input type="hidden" name="intent" value="rating"><fieldset class="rating-stars"><legend>Nota de 1 a 10</legend><?php for ($rating = 1; $rating <= 10; $rating++): ?><label><input type="radio" name="rating" value="<?= $rating ?>"<?= $userPreference?->rating === $rating ? ' checked' : '' ?>><span><svg aria-hidden="true"><use href="#icon-star"/></svg><?= $rating ?></span></label><?php endfor; ?></fieldset><button class="button button--primary" type="submit">Salvar avaliação</button></form><?php else: ?><p>A avaliação fica disponível após a estreia confirmada.</p><?php endif; ?><?php if ($userPreference?->rating !== null): ?><form method="post" action="<?= e($mediaPath . '/preferencias') ?>"><?= $csrf->field() ?><input type="hidden" name="intent" value="rating"><input type="hidden" name="rating" value=""><button class="button button--ghost" type="submit">Remover avaliação</button></form><?php endif; ?></div></dialog>
        <?php if ($details->mediaType === 'movie' && $historyRequestKey !== null): ?><dialog class="media-action-sheet" id="watch-sheet" aria-labelledby="watch-sheet-title"><div class="media-action-sheet__header"><h2 id="watch-sheet-title"><?= ($historySummary?->count ?? 0) > 0 ? 'Assistir novamente' : 'Marcar como assistido' ?></h2><button type="button" data-action-sheet-close aria-label="Fechar"><svg aria-hidden="true"><use href="#icon-close"/></svg></button></div><div class="media-action-sheet__body"><?php if (($historySummary?->count ?? 0) > 0 && $historySummary->lastWatchedOn !== null): ?><p>Você registrou <?= e((string) $historySummary->count) ?> visualização(ões). Última em <?= e((new DateTimeImmutable($historySummary->lastWatchedOn))->format('d/m/Y')) ?>.</p><a class="button button--ghost" href="/historico">Ver histórico</a><?php endif; ?><form method="post" action="<?= e($mediaPath . '/historico') ?>"><?= $csrf->field() ?><input type="hidden" name="request_key" value="<?= e($historyRequestKey) ?>"><label for="movie-watched-on">Quando você assistiu?</label><input id="movie-watched-on" type="date" name="watched_on" value="<?= e($today) ?>" min="<?= e($details->releaseDate ?? '') ?>" max="<?= e($today) ?>" required><button class="button button--primary" type="submit">Registrar visualização</button></form></div></dialog><?php endif; ?>
        <dialog class="media-action-sheet" id="more-sheet" aria-labelledby="more-sheet-title"><div class="media-action-sheet__header"><h2 id="more-sheet-title">Mais ações</h2><button type="button" data-action-sheet-close aria-label="Fechar"><svg aria-hidden="true"><use href="#icon-close"/></svg></button></div><div class="media-action-sheet__body"><form method="post" action="<?= e($mediaPath . '/agenda') ?>"><?= $csrf->field() ?><label for="media-scheduled-on"><?= $scheduleItem === null ? 'Adicionar à Agenda' : 'Reagendar para' ?></label><input id="media-scheduled-on" type="date" name="scheduled_on" value="<?= e($scheduleItem?->scheduledOn ?? $today) ?>" min="<?= e($today) ?>" required><button class="button button--primary" type="submit"><?= $scheduleItem === null ? 'Agendar' : 'Reagendar' ?></button></form><?php if ($scheduleItem !== null): ?><form method="post" action="/agenda/<?= e((string) $scheduleItem->id) ?>/remover"><?= $csrf->field() ?><button class="button button--ghost" type="submit">Remover da Agenda</button></form><?php endif; ?><?php if (is_array($shareData ?? null)): ?><?php require dirname(__DIR__) . '/components/share-actions.php'; ?><?php endif; ?></div></dialog>
        <noscript><div class="media-actions-noscript"><p>JavaScript está desativado. Use as ações completas abaixo.</p><form method="post" action="<?= e($mediaPath . '/lista') ?>"><?= $csrf->field() ?><fieldset class="media-status-options"><legend>Minha Lista</legend><?php foreach ($statusOptions as $value => $label): ?><label><input type="radio" name="status" value="<?= e($value) ?>"<?= ($userMedia?->status ?? 'planned') === $value ? ' checked' : '' ?><?= $releaseState !== 'released' && $value !== 'planned' ? ' disabled' : '' ?>><span><?= e($label) ?></span></label><?php endforeach; ?></fieldset><button class="button button--primary" type="submit">Salvar na Minha Lista</button></form><?php if ($releaseState === 'released'): ?><form method="post" action="<?= e($mediaPath . '/preferencias') ?>"><?= $csrf->field() ?><input type="hidden" name="intent" value="rating"><fieldset class="rating-stars"><legend>Avaliar de 1 a 10</legend><?php for ($rating = 1; $rating <= 10; $rating++): ?><label><input type="radio" name="rating" value="<?= $rating ?>"<?= $userPreference?->rating === $rating ? ' checked' : '' ?>><span><?= $rating ?></span></label><?php endfor; ?></fieldset><button class="button button--primary" type="submit">Salvar avaliação</button></form><?php endif; ?><?php if ($details->mediaType === 'movie' && $historyRequestKey !== null): ?><form method="post" action="<?= e($mediaPath . '/historico') ?>"><?= $csrf->field() ?><input type="hidden" name="request_key" value="<?= e($historyRequestKey) ?>"><label for="movie-watched-on-nojs">Quando você assistiu?</label><input id="movie-watched-on-nojs" type="date" name="watched_on" value="<?= e($today) ?>" min="<?= e($details->releaseDate ?? '') ?>" max="<?= e($today) ?>" required><button class="button button--primary" type="submit">Registrar visualização</button></form><?php endif; ?><form method="post" action="<?= e($mediaPath . '/agenda') ?>"><?= $csrf->field() ?><label for="media-scheduled-on-nojs">Agenda</label><input id="media-scheduled-on-nojs" type="date" name="scheduled_on" value="<?= e($scheduleItem?->scheduledOn ?? $today) ?>" min="<?= e($today) ?>" required><button class="button button--ghost" type="submit">Salvar na Agenda</button></form><?php if (is_array($shareData ?? null)): ?><a class="button button--ghost" href="<?= e($shareData['url']) ?>">Abrir link público</a><?php endif; ?></div></noscript>
    <?php endif; ?>

    <section class="media-detail__overview" aria-labelledby="media-detail-overview-title">
        <p class="eyebrow">Sobre esta história</p><h2 id="media-detail-overview-title">Sinopse</h2>
        <?php if ($overviewLong): ?><details class="media-overview"><summary>Ler sinopse completa</summary><p><?= e($overview) ?></p></details><?php else: ?><p class="media-overview__text"><?= e($overview) ?></p><?php endif; ?>
    </section>

    <?php if ($details->mediaType === 'series' && $sortedSeasons !== []):
        $mainTotal = 0; $mainWatched = 0;
        foreach ($sortedSeasons as $season) if ($season->seasonNumber > 0) { $mainTotal += $season->episodeCount; $mainWatched += min($season->episodeCount, $progressCounts[$season->seasonNumber] ?? 0); }
    ?>
        <section class="season-list" aria-labelledby="season-list-title">
            <header><div><p class="eyebrow">Episódios</p><h2 id="season-list-title">Temporadas</h2></div><?php if ($authenticated): ?><p><?= e((string) $mainWatched) ?> de <?= e((string) $mainTotal) ?> episódios principais</p><?php endif; ?></header>
            <div class="season-list__grid">
                <?php foreach ($sortedSeasons as $season): $watchedCount = min($season->episodeCount, $progressCounts[$season->seasonNumber] ?? 0); $progress = $season->episodeCount > 0 ? (int) round($watchedCount / $season->episodeCount * 100) : 0; ?>
                    <a class="season-card" href="/series/<?= e((string) $details->sourceId) ?>/temporadas/<?= e((string) $season->seasonNumber) ?>">
                        <span class="season-card__poster"><span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($season->name, 0, 1))) ?></span><?php if (isset($seasonPosterUrls[$season->seasonNumber])): ?><img src="<?= e($seasonPosterUrls[$season->seasonNumber]) ?>" alt="Pôster de <?= e($season->name) ?>" loading="lazy" decoding="async" width="342" height="513"><?php endif; ?></span>
                        <span class="season-card__body"><strong><?= e($season->name) ?></strong><small><?= e((string) $season->episodeCount) ?> episódios</small><?php if ($authenticated): ?><span class="season-card__progress"><i style="--progress:<?= $progress ?>%"></i></span><small><?= e((string) $watchedCount) ?> assistidos</small><?php endif; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (($companionItems ?? []) !== []): ?>
        <section class="media-companions" aria-labelledby="media-companions-title"><header><p class="eyebrow">Continue explorando</p><h2 id="media-companions-title">Descubra também</h2></header><div class="media-companions__track"><?php foreach ($companionItems as $media): $posterUrl = $companionPosterUrls[$media->mediaType . ':' . $media->sourceId] ?? null; require dirname(__DIR__) . '/components/discovery-card.php'; endforeach; ?></div></section>
    <?php endif; ?>

    <footer class="media-detail__footer"><a class="media-detail__back" href="/buscar">← Voltar para buscar</a><p class="tmdb-compact-credit">Dados e imagens fornecidos por TMDB. <a href="/sobre#tmdb">Saiba mais sobre os créditos.</a></p></footer>
</article>
<?php endif; ?>
