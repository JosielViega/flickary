<?php

declare(strict_types=1);

/** @var \App\History\WatchHistoryPage $pageData */
/** @var bool $hasAnyItems */
/** @var null|string $typeFilter */
/** @var array<int,string> $posterUrls */
/** @var string $today */
$filterOptions = [[null,'Todos'],['filmes','Filmes'],['episodios','Episódios'],['anime','Anime']];
$filterUrl = static fn (?string $type): string => \App\Personal\PersonalFilterUrl::build('/historico', ['tipo' => $type]);
$currentDate = null;
?>
<section class="personal-page history-page" aria-labelledby="history-title">
    <?php foreach ($messages as $type => $items): foreach ($items as $message): ?><div class="flash flash--<?= $type === 'error' ? 'error' : 'success' ?>" role="status"><?= e($message) ?></div><?php endforeach; endforeach; ?>
    <?php $personalSection = 'history'; require dirname(__DIR__) . '/components/personal-subnav.php'; ?>
    <header class="personal-page-header"><p class="eyebrow">Passado</p><h1 id="history-title">Histórico</h1><p>O que ficou na sua história.</p></header>
    <nav class="personal-filter-row" aria-label="Filtrar Histórico por tipo">
        <?php foreach ($filterOptions as [$value,$label]): ?><a class="<?= $typeFilter === $value ? 'is-active' : '' ?>"<?= $typeFilter === $value ? ' aria-current="page"' : '' ?> href="<?= e($filterUrl($value)) ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>

    <?php if (!$hasAnyItems): ?>
        <div class="personal-empty"><p class="eyebrow">Primeiro play</p><h2>Sua história começa no primeiro play.</h2><a class="button button--primary" href="/buscar">Descobrir histórias</a></div>
        <?php require dirname(__DIR__) . '/components/personal-empty-discovery.php'; ?>
    <?php elseif ($pageData->items === []): ?>
        <div class="personal-empty personal-empty--compact"><h2>Nenhum registro neste filtro.</h2><a href="/historico">Ver todos</a></div>
    <?php else: ?>
        <div class="history-timeline">
            <?php foreach ($pageData->items as $item): ?>
                <?php if ($currentDate !== $item->watchedOn): $currentDate = $item->watchedOn; ?><h2 class="personal-date-heading"><?= e(\App\Personal\PersonalDateLabel::historyGroup($item->watchedOn, $today)) ?></h2><?php endif; ?>
                <?php $isMovie=$item->entryType==='movie'; $path=$isMovie?'/filmes/'.$item->sourceId:'/series/'.$item->sourceId.'/temporadas/'.$item->seasonNumber; ?>
                <article class="history-card">
                    <a class="history-card__poster" href="<?= e($path) ?>" aria-label="Ver <?= e($item->title) ?>"><span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($item->title,0,1))) ?></span><?php if(isset($posterUrls[$item->id])):?><img src="<?= e($posterUrls[$item->id]) ?>" alt="Pôster de <?= e($item->title) ?>" loading="lazy" decoding="async" width="342" height="513"><?php endif;?></a>
                    <div class="history-card__body"><p class="history-card__kind"><?= $item->isAnime === true ? 'Anime · ' : '' ?><?= $isMovie?'Filme':'Episódio' ?></p><h3><a href="<?= e($path) ?>"><?= e($item->title) ?></a></h3><?php if($isMovie): ?><?php if($item->year()!==null):?><p><?= e((string)$item->year()) ?></p><?php endif;?><?php else:?><p class="history-card__episode">T<?= e((string)$item->seasonNumber) ?>:E<?= e((string)$item->episodeNumber) ?><?= $item->episodeTitle === null ? '' : ' · ' . e($item->episodeTitle) ?></p><?php endif;?><?php if($item->durationMinutes!==null):?><small><?= e(\App\History\WatchDuration::format($item->durationMinutes)) ?></small><?php endif;?></div>
                    <details class="context-actions"><summary aria-label="Ações para <?= e($item->title) ?>"><span aria-hidden="true">⋯</span><span class="sr-only">Ações</span></summary><div class="context-actions__panel"><form method="post" action="/historico/<?= e((string)$item->id) ?>"><?= $csrf->field() ?><label for="history-date-<?= e((string)$item->id) ?>">Corrigir data</label><input id="history-date-<?= e((string)$item->id) ?>" type="date" name="watched_on" value="<?= e($item->watchedOn) ?>" max="<?= e($today) ?>" required><button class="button button--ghost" type="submit">Salvar</button></form><form method="post" action="/historico/<?= e((string)$item->id) ?>/remover"><?= $csrf->field() ?><button class="button button--danger" type="submit">Remover registro</button></form></div></details>
                </article>
            <?php endforeach; ?>
        </div>
        <?php $paginationPath='/historico'; $paginationFilters=['tipo'=>$typeFilter]; $paginationLabel='Paginação do Histórico'; require dirname(__DIR__) . '/components/personal-pagination.php'; ?>
        <p class="tmdb-compact-credit">Dados e imagens fornecidos por TMDB. <a href="/sobre#tmdb">Saiba mais sobre os créditos.</a></p>
    <?php endif; ?>
</section>
