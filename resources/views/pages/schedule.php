<?php

declare(strict_types=1);

/** @var \App\Schedule\SchedulePage $pageData */
/** @var bool $hasAnyItems */
/** @var string $typeFilter */
/** @var string $today */
/** @var array<int,string> $posterUrls */
$filterOptions = [['todos','Todos'],['filmes','Filmes'],['series','Séries'],['episodios','Episódios'],['anime','Anime']];
$filterUrl = static fn (string $type): string => \App\Personal\PersonalFilterUrl::build('/agenda', ['tipo' => $type]);
foreach ($messages as $type => $items): foreach ($items as $message): ?><div class="flash flash--<?= $type === 'error' ? 'error' : 'success' ?>" role="status"><?= e($message) ?></div><?php endforeach; endforeach;
?>
<section class="personal-page schedule-page" aria-labelledby="schedule-title">
    <header class="personal-page-header"><p class="eyebrow">Futuro</p><h1 id="schedule-title">Agenda</h1><p>O que vem depois.</p></header>
    <nav class="personal-filter-row" aria-label="Filtrar Agenda por tipo">
        <?php foreach ($filterOptions as [$value,$label]): ?><a class="<?= $typeFilter === $value ? 'is-active' : '' ?>"<?= $typeFilter === $value ? ' aria-current="page"' : '' ?> href="<?= e($filterUrl($value)) ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>

    <?php if (!$hasAnyItems): ?>
        <div class="personal-empty"><p class="eyebrow">Próximas histórias</p><h2>Seu futuro ainda está aberto.</h2><a class="button button--primary" href="/buscar">Descobrir histórias</a></div>
        <?php require dirname(__DIR__) . '/components/personal-empty-discovery.php'; ?>
    <?php elseif ($pageData->items === []): ?>
        <div class="personal-empty personal-empty--compact"><h2>Nenhum agendamento neste filtro.</h2><a href="/agenda">Ver todos</a></div>
    <?php else: ?>
        <?php $lastGroup = null; ?>
        <div class="schedule-timeline">
            <?php foreach ($pageData->items as $item): ?>
                <?php
                $state = $item->state($today);
                $group = \App\Personal\PersonalDateLabel::scheduleGroup($item->scheduledOn, $today);
                $badge = \App\Personal\PersonalDateLabel::scheduleBadge($item->scheduledOn, $today);
                $path = $item->entryType === 'movie' ? '/filmes/' . $item->sourceId : ($item->entryType === 'series' ? '/series/' . $item->sourceId : '/series/' . $item->sourceId . '/temporadas/' . $item->seasonNumber);
                ?>
                <?php if ($group !== $lastGroup): $lastGroup = $group; ?><h2 class="personal-date-heading"><?= e($group) ?></h2><?php endif; ?>
                <article class="schedule-card schedule-card--<?= e($state) ?>">
                    <a class="schedule-card__poster" href="<?= e($path) ?>" aria-label="Ver <?= e($item->title) ?>"><span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($item->title,0,1))) ?></span><?php if(isset($posterUrls[$item->id])):?><img src="<?= e($posterUrls[$item->id]) ?>" alt="Pôster de <?= e($item->title) ?>" loading="lazy" decoding="async" width="342" height="513"><?php endif;?><strong class="schedule-card__date schedule-card__date--<?= e($state) ?>"><?= e($badge) ?></strong></a>
                    <div class="schedule-card__body"><p class="schedule-card__kind"><?= $item->isAnime === true ? 'Anime · ' : '' ?><?= e($item->entryType === 'movie' ? 'Filme' : ($item->entryType === 'episode' ? 'Episódio' : 'Série')) ?></p><h3><a href="<?= e($path) ?>"><?= e($item->title) ?></a></h3><?php if($item->entryType==='episode'):?><p>T<?= e((string)$item->seasonNumber) ?>:E<?= e((string)$item->episodeNumber) ?><?= $item->episodeTitle === null ? '' : ' · ' . e($item->episodeTitle) ?></p><?php elseif($item->year()!==null):?><p><?= e((string)$item->year()) ?></p><?php endif;?></div>
                    <details class="context-actions"><summary aria-label="Ações para <?= e($item->title) ?>"><span aria-hidden="true">⋯</span><span class="sr-only">Ações</span></summary><div class="context-actions__panel"><form method="post" action="/agenda/<?= e((string)$item->id) ?>"><?= $csrf->field() ?><label for="scheduled-<?= e((string)$item->id) ?>">Reagendar</label><input id="scheduled-<?= e((string)$item->id) ?>" type="date" name="scheduled_on" value="<?= e(max($today,$item->scheduledOn)) ?>" min="<?= e($today) ?>" required><button class="button button--ghost" type="submit">Salvar</button></form><form method="post" action="/agenda/<?= e((string)$item->id) ?>/remover"><?= $csrf->field() ?><button class="button button--danger" type="submit">Remover da Agenda</button></form></div></details>
                </article>
            <?php endforeach; ?>
        </div>
        <?php $paginationPath='/agenda'; $paginationFilters=['tipo'=>$typeFilter]; $paginationLabel='Paginação da Agenda'; require dirname(__DIR__) . '/components/personal-pagination.php'; ?>
        <p class="tmdb-compact-credit">Dados e imagens fornecidos por TMDB. <a href="/sobre#tmdb">Saiba mais sobre os créditos.</a></p>
    <?php endif; ?>
</section>
