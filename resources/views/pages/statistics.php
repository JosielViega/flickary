<?php

declare(strict_types=1);

/** @var \App\Statistics\PersonalStatistics $statistics */
/** @var array<string,string> $statusOptions */
/** @var null|\App\Personal\PersonalEmptyDiscoveryPage $emptyDiscovery */
$hasHistory = $statistics->totalViews > 0;
$hasPresent = $statistics->libraryTotal > 0 || $statistics->watchedEpisodeProgress > 0;
$hasFuture = $statistics->scheduleTotal > 0;
$hasAnime = $statistics->animeLibraryItems > 0 || $statistics->animeHistoryViews > 0 || $statistics->animeScheduleItems > 0 || $statistics->unknownAnimeSnapshots > 0;
$hasPreferences = $statistics->favoriteItems > 0 || $statistics->ratedItems > 0;
$durationAvailable = $statistics->knownMinutes > 0;
$durationLabel = $durationAvailable ? \App\History\WatchDuration::format($statistics->knownMinutes) : ($hasHistory && $statistics->unknownDurationEvents > 0 ? 'Tempo ainda não disponível' : 'Nenhum tempo registrado');
$durationHeading = $statistics->unknownDurationEvents > 0 ? 'Tempo registrado' : 'Tempo assistido';
$monthCounts = array_map(static fn ($month): int => $month->count, $statistics->monthly);
$maximumMonth = max([0, ...$monthCounts]);
$peakIndex = $maximumMonth > 0 ? array_search($maximumMonth, $monthCounts, true) : false;
$unknownDurationLabel = $statistics->unknownDurationEvents === 1
    ? '1 visualização sem duração conhecida.'
    : $statistics->unknownDurationEvents . ' visualizações sem duração conhecida.';
?>
<section class="personal-page statistics-page" aria-labelledby="statistics-title">
    <?php $personalSection = 'statistics'; require dirname(__DIR__) . '/components/personal-subnav.php'; ?>

    <header class="statistics-feature">
        <p class="eyebrow">Passado · Presente · Futuro</p>
        <h1 id="statistics-title">Seu tempo com histórias</h1>
        <div class="statistics-feature__time"><span><?= e($durationHeading) ?></span><strong><?= e($durationLabel) ?><?= $durationAvailable && $statistics->unknownDurationEvents > 0 ? '*' : '' ?></strong></div>
        <?php if ($statistics->unknownDurationEvents > 0): ?><p class="statistics-feature__note" role="note">* <?= e($unknownDurationLabel) ?> Elas não entram no total de tempo.</p><?php endif; ?>
    </header>

    <?php if (!$statistics->hasAnyData()): ?>
        <div class="personal-empty statistics-empty"><p class="eyebrow">Primeiro capítulo</p><h2>Sua história começa aqui.</h2><p>Explore títulos e registre o que assistir.</p><a class="button button--primary" href="/buscar">Explorar títulos</a></div>
        <?php require dirname(__DIR__) . '/components/personal-empty-discovery.php'; ?>
    <?php else: ?>
        <section class="statistics-primary-metrics" aria-label="Métricas principais">
            <article><strong><?= e((string) $statistics->totalViews) ?></strong><span>Visualizações</span></article>
            <article><strong><?= e((string) $statistics->movieViews) ?></strong><span>Filmes assistidos</span></article>
            <article><strong><?= e((string) $statistics->episodeViews) ?></strong><span>Episódios assistidos</span></article>
        </section>

        <?php if ($hasHistory): ?>
            <section class="statistics-section" aria-labelledby="statistics-activity">
                <header><p class="eyebrow">Atividade</p><h2 id="statistics-activity">Visualizações nos últimos 12 meses</h2></header>
                <figure class="statistics-chart" aria-labelledby="statistics-activity">
                    <div class="statistics-chart__bars">
                        <?php foreach ($statistics->monthly as $index => $month): ?>
                            <?php $height = $maximumMonth === 0 ? 0 : (int) round(($month->count / $maximumMonth) * 100); $isPeak = $peakIndex === $index; ?>
                            <div class="statistics-chart__month<?= $isPeak ? ' is-peak' : '' ?>" aria-label="<?= e($month->label) ?>: <?= e((string) $month->count) ?> visualizações<?= $isPeak ? ', maior atividade do período' : '' ?>">
                                <span class="statistics-chart__value"><?= e((string) $month->count) ?></span>
                                <span class="statistics-chart__track" aria-hidden="true"><span style="--bar-height:<?= e((string) $height) ?>%"></span></span>
                                <span class="statistics-chart__label"><?= e($month->label) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="sr-only">Valores mensais: <?php foreach ($statistics->monthly as $month): ?><?= e($month->label) ?>, <?= e((string) $month->count) ?>; <?php endforeach; ?></p>
                </figure>
            </section>

            <section class="statistics-section" aria-labelledby="statistics-past">
                <header><p class="eyebrow">Passado</p><h2 id="statistics-past">Histórico e reassistidas</h2></header>
                <div class="statistics-journey">
                    <article><strong><?= e((string) $statistics->uniqueMovies) ?></strong><span>Filmes únicos</span></article>
                    <article><strong><?= e((string) $statistics->uniqueSeries) ?></strong><span>Séries únicas</span></article>
                    <article><strong><?= e((string) $statistics->activeDays) ?></strong><span>Dias ativos</span></article>
                    <article><strong><?= e((string) $statistics->rewatches) ?></strong><span>Reassistidas</span></article>
                    <article><strong><?= e((string) $statistics->currentMonthViews) ?></strong><span>Este mês</span></article>
                    <article><strong><?= e((string) $statistics->currentYearViews) ?></strong><span>Este ano</span></article>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($hasPresent): ?>
            <section class="statistics-section" aria-labelledby="statistics-present">
                <header><p class="eyebrow">Presente</p><h2 id="statistics-present">Minha Lista e progresso</h2></header>
                <div class="statistics-split">
                    <article class="statistics-panel statistics-distribution"><div class="statistics-panel__heading"><div><strong class="statistics-panel__total"><?= e((string) $statistics->libraryTotal) ?></strong><h3>títulos na Minha Lista</h3></div><a class="statistics-link" href="/minha-lista">Ver lista →</a></div>
                        <div class="statistics-distribution__bar" aria-label="Distribuição da Minha Lista">
                            <?php foreach ($statusOptions as $status => $label): $count = $statistics->libraryByStatus[$status] ?? 0; $width = $statistics->libraryTotal > 0 ? ($count / $statistics->libraryTotal) * 100 : 0; ?><span class="statistics-distribution__segment statistics-distribution__segment--<?= e($status) ?>" style="--segment-width:<?= e(number_format($width, 4, '.', '')) ?>%" title="<?= e($label) ?>: <?= e((string) $count) ?>"></span><?php endforeach; ?>
                        </div>
                        <dl class="statistics-statuses"><?php foreach ($statusOptions as $status => $label): ?><div><dt><a href="<?= e(\App\Personal\PersonalFilterUrl::build('/minha-lista', ['status' => $status])) ?>"><?= e($label) ?></a></dt><dd><?= e((string) ($statistics->libraryByStatus[$status] ?? 0)) ?></dd></div><?php endforeach; ?></dl>
                    </article>
                    <article class="statistics-panel statistics-progress"><strong class="statistics-panel__total"><?= e((string) $statistics->watchedEpisodeProgress) ?></strong><h3>Episódios marcados como assistidos</h3><p>Progresso atual da série, separado dos eventos registrados no Histórico.</p></article>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($hasFuture): ?>
            <section class="statistics-section" aria-labelledby="statistics-future">
                <header><p class="eyebrow">Futuro</p><h2 id="statistics-future">Sua Agenda</h2></header>
                <div class="statistics-agenda"><strong><?= e((string) $statistics->scheduleTotal) ?> agendados</strong><dl><div><dt>Hoje</dt><dd><?= e((string) $statistics->scheduleToday) ?></dd></div><div><dt>Próximos</dt><dd><?= e((string) $statistics->scheduleFuture) ?></dd></div><div><dt>Atrasados</dt><dd><?= e((string) $statistics->scheduleOverdue) ?></dd></div></dl><a class="statistics-link" href="/agenda">Ver agenda →</a></div>
            </section>
        <?php endif; ?>

        <?php if ($hasAnime): ?>
            <section class="statistics-section" aria-labelledby="statistics-anime">
                <header><p class="eyebrow">Classificação local</p><h2 id="statistics-anime">Anime</h2></header>
                <div class="statistics-journey statistics-journey--anime"><article><strong><?= e((string) $statistics->animeLibraryItems) ?></strong><span>Na Minha Lista</span></article><article><strong><?= e((string) $statistics->animeHistoryViews) ?></strong><span>Visualizações</span></article><article><strong><?= e((string) $statistics->animeScheduleItems) ?></strong><span>Na Agenda</span></article></div>
                <?php if ($statistics->unknownAnimeSnapshots > 0): ?><p class="statistics-coverage" role="note"><?= e((string) $statistics->unknownAnimeSnapshots) ?> <?= $statistics->unknownAnimeSnapshots === 1 ? 'snapshot antigo ainda não possui' : 'snapshots antigos ainda não possuem' ?> classificação Anime local.</p><?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($hasPreferences): ?>
            <section class="statistics-section" aria-labelledby="statistics-preferences">
                <header><p class="eyebrow">Sua opinião</p><h2 id="statistics-preferences">Favoritos e avaliações</h2></header>
                <div class="statistics-preferences"><a href="/favoritos"><span aria-hidden="true">♥</span><strong><?= e((string) $statistics->favoriteItems) ?></strong> favoritos</a><a href="/avaliacoes"><span aria-hidden="true">★</span><strong><?= e((string) $statistics->ratedItems) ?></strong> títulos avaliados</a><div><strong><?= $statistics->averagePersonalRating === null ? '—' : e(number_format($statistics->averagePersonalRating, 1, ',', '')) . '/10' ?></strong><span><?= $statistics->averagePersonalRating === null ? 'Sem avaliações' : 'Nota média' ?></span></div></div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</section>
