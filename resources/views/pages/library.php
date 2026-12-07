<?php

declare(strict_types=1);

/** @var \App\Media\UserMediaPage $pageData */
/** @var bool $hasAnyItems */
/** @var null|string $statusFilter */
/** @var null|string $typeFilter */
/** @var array<string,string> $statusOptions */
/** @var array<int,string> $posterUrls */
/** @var array<string,list<string>> $messages */
$filterUrl = static fn (?string $status, ?string $type): string => \App\Personal\PersonalFilterUrl::build('/minha-lista', ['status' => $status, 'tipo' => $type]);
$typeOptions = [[null, 'Todos'], ['filmes', 'Filmes'], ['series', 'Séries'], ['anime', 'Anime']];
?>
<section class="personal-page library-page" aria-labelledby="library-title">
    <?php foreach ($messages as $type => $items): foreach ($items as $message): ?><div class="flash flash--<?= $type === 'error' ? 'error' : 'success' ?>" role="status"><?= e($message) ?></div><?php endforeach; endforeach; ?>
    <?php $personalSection = 'library'; require dirname(__DIR__) . '/components/personal-subnav.php'; ?>

    <header class="personal-page-header"><p class="eyebrow">Presente</p><h1 id="library-title">Minha Lista</h1><p>Seu presente.</p></header>

    <div class="personal-filters" aria-label="Filtros da Minha Lista">
        <nav class="personal-filter-row" aria-label="Filtrar por status">
            <a class="<?= $statusFilter === null ? 'is-active' : '' ?>"<?= $statusFilter === null ? ' aria-current="page"' : '' ?> href="<?= e($filterUrl(null, $typeFilter)) ?>">Todos</a>
            <?php foreach ($statusOptions as $value => $label): ?><a class="<?= $statusFilter === $value ? 'is-active' : '' ?>"<?= $statusFilter === $value ? ' aria-current="page"' : '' ?> href="<?= e($filterUrl($value, $typeFilter)) ?>"><?= e($label) ?></a><?php endforeach; ?>
        </nav>
        <nav class="personal-filter-row personal-filter-row--secondary" aria-label="Filtrar por tipo">
            <?php foreach ($typeOptions as [$value, $label]): ?><a class="<?= $typeFilter === $value ? 'is-active' : '' ?>"<?= $typeFilter === $value ? ' aria-current="page"' : '' ?> href="<?= e($filterUrl($statusFilter, $value)) ?>"><?= e($label) ?></a><?php endforeach; ?>
        </nav>
    </div>

    <?php if (!$hasAnyItems): ?>
        <div class="personal-empty"><p class="eyebrow">Primeiro capítulo</p><h2>Sua lista começa na próxima descoberta.</h2><a class="button button--primary" href="/buscar">Descobrir histórias</a></div>
        <?php require dirname(__DIR__) . '/components/personal-empty-discovery.php'; ?>
    <?php elseif ($pageData->items === []): ?>
        <div class="personal-empty personal-empty--compact"><h2>Nenhum título neste filtro.</h2><a href="/minha-lista">Ver todos</a></div>
    <?php else: ?>
        <div class="personal-poster-grid">
            <?php foreach ($pageData->items as $item): $path = ($item->mediaType === 'movie' ? '/filmes/' : '/series/') . $item->sourceId; ?>
                <article class="library-card"><a href="<?= e($path) ?>" aria-label="Ver detalhes de <?= e($item->title) ?>">
                    <div class="library-card__poster"><span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($item->title, 0, 1))) ?></span><?php if (isset($posterUrls[$item->id])): ?><img src="<?= e($posterUrls[$item->id]) ?>" alt="Pôster de <?= e($item->title) ?>" loading="lazy" decoding="async" width="342" height="513"><?php endif; ?><strong><?= e(\App\Media\UserMediaStatus::label($item->status)) ?></strong></div>
                    <div class="library-card__body"><h2><?= e($item->title) ?></h2><p><?= $item->year() !== null ? e((string) $item->year()) . ' · ' : '' ?><?= $item->isAnime === true ? 'Anime · ' : '' ?><?= $item->mediaType === 'movie' ? 'Filme' : 'Série' ?></p></div>
                </a></article>
            <?php endforeach; ?>
        </div>
        <?php $paginationPath='/minha-lista'; $paginationFilters=['status'=>$statusFilter,'tipo'=>$typeFilter]; $paginationLabel='Paginação da Minha Lista'; require dirname(__DIR__) . '/components/personal-pagination.php'; ?>
        <p class="tmdb-compact-credit">Dados e imagens fornecidos por TMDB. <a href="/sobre#tmdb">Saiba mais sobre os créditos.</a></p>
    <?php endif; ?>
</section>
