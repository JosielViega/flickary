<?php

declare(strict_types=1);

/** @var string $mode */
/** @var \App\Preferences\UserMediaPreferencePage $pageData */
/** @var bool $hasAnyItems */
/** @var string $typeFilter */
/** @var array<int,string> $posterUrls */
/** @var array<string,list<string>> $messages */
/** @var null|\App\Personal\PersonalEmptyDiscoveryPage $emptyDiscovery */
$favorites = $mode === 'favorites';
$basePath = $favorites ? '/favoritos' : '/avaliacoes';
$personalSection = $favorites ? 'favorites' : 'ratings';
$filterUrl = static fn (string $type): string => \App\Personal\PersonalFilterUrl::build($basePath, ['tipo' => $type]);
$typeOptions = [['todos', 'Todos'], ['filmes', 'Filmes'], ['series', 'Séries'], ['anime', 'Anime']];
?>
<section class="personal-page preference-page" aria-labelledby="preference-title">
    <?php foreach ($messages as $type => $items): foreach ($items as $message): ?>
        <div class="flash flash--<?= $type === 'error' ? 'error' : 'success' ?>" role="status"><?= e($message) ?></div>
    <?php endforeach; endforeach; ?>

    <?php require dirname(__DIR__) . '/components/personal-subnav.php'; ?>

    <header class="personal-page-header preference-header">
        <p class="eyebrow"><?= $favorites ? 'Sua coleção' : 'Sua opinião' ?></p>
        <div><h1 id="preference-title"><?= $favorites ? 'Favoritos' : 'Avaliações' ?></h1><?php if ($pageData->total > 0): ?><span><?= e((string) $pageData->total) ?> <?= $pageData->total === 1 ? 'título' : 'títulos' ?></span><?php endif; ?></div>
        <p><?= $favorites ? 'As histórias que ganharam um lugar especial.' : 'Suas notas pessoais, sempre na escala de 1 a 10.' ?></p>
    </header>

    <nav class="personal-filter-row preference-filters" aria-label="Filtrar <?= $favorites ? 'favoritos' : 'avaliações' ?> por tipo">
        <?php foreach ($typeOptions as [$value, $label]): ?><a class="<?= $typeFilter === $value ? 'is-active' : '' ?>"<?= $typeFilter === $value ? ' aria-current="page"' : '' ?> href="<?= e($filterUrl($value)) ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>

    <?php if (!$hasAnyItems): ?>
        <div class="personal-empty"><p class="eyebrow">Primeiro capítulo</p><h2><?= $favorites ? 'Sua coleção começa aqui.' : 'Qual história merece sua primeira nota?' ?></h2><a class="button button--primary" href="/buscar">Explorar títulos</a></div>
        <?php require dirname(__DIR__) . '/components/personal-empty-discovery.php'; ?>
    <?php elseif ($pageData->items === []): ?>
        <div class="personal-empty personal-empty--compact"><h2><?= $favorites ? 'Nenhum favorito neste filtro.' : 'Nenhuma avaliação neste filtro.' ?></h2><a href="<?= e($basePath) ?>">Ver todos</a></div>
    <?php else: ?>
        <div class="personal-poster-grid preference-grid">
            <?php foreach ($pageData->items as $item): ?>
                <?php $path = ($item->mediaType === 'movie' ? '/filmes/' : '/series/') . $item->sourceId; ?>
                <article class="library-card preference-card"><a href="<?= e($path) ?>" aria-label="Ver detalhes de <?= e($item->title) ?>">
                    <div class="library-card__poster"><span class="preference-card__fallback" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($item->title, 0, 1))) ?></span><?php if (isset($posterUrls[$item->id])): ?><img src="<?= e($posterUrls[$item->id]) ?>" alt="Pôster de <?= e($item->title) ?>" loading="lazy" decoding="async" width="342" height="513"><?php endif; ?>
                        <?php if ($item->isFavorite): ?><span class="preference-favorite" aria-label="Favorito" title="Favorito">♥</span><?php endif; ?>
                        <?php if ($item->rating !== null): ?><strong class="preference-rating-badge" aria-label="Avaliação pessoal: <?= e((string) $item->rating) ?> de 10">★ <?= e((string) $item->rating) ?>/10</strong><?php endif; ?>
                    </div>
                    <div class="library-card__body"><h2 title="<?= e($item->title) ?>"><?= e($item->title) ?></h2><p><?= $item->year() !== null ? e((string) $item->year()) . ' · ' : '' ?><?= $item->isAnime === true ? 'Anime' : ($item->mediaType === 'movie' ? 'Filme' : 'Série') ?></p></div>
                </a></article>
            <?php endforeach; ?>
        </div>
        <?php $paginationPath=$basePath; $paginationFilters=['tipo'=>$typeFilter]; $paginationLabel='Paginação de ' . ($favorites ? 'Favoritos' : 'Avaliações'); require dirname(__DIR__) . '/components/personal-pagination.php'; ?>
        <p class="tmdb-compact-credit">Dados e imagens fornecidos por TMDB. <a href="/sobre#tmdb">Saiba mais sobre os créditos.</a></p>
    <?php endif; ?>
</section>
