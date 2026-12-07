<?php

declare(strict_types=1);

/** @var object $pageData */
/** @var string $paginationPath */
/** @var array<string,null|string> $paginationFilters */
/** @var string $paginationLabel */
if ($pageData->lastPage() <= 1) { return; }
?>
<nav class="pagination pagination--compact" aria-label="<?= e($paginationLabel) ?>">
    <?php if ($pageData->page > 1): ?><a href="<?= e(\App\Personal\PersonalFilterUrl::build($paginationPath, [...$paginationFilters, 'page' => $pageData->page - 1])) ?>">← Anterior</a><?php else: ?><span>← Anterior</span><?php endif; ?>
    <strong>Página <?= e((string) $pageData->page) ?> de <?= e((string) $pageData->lastPage()) ?></strong>
    <?php if ($pageData->page < $pageData->lastPage()): ?><a href="<?= e(\App\Personal\PersonalFilterUrl::build($paginationPath, [...$paginationFilters, 'page' => $pageData->page + 1])) ?>">Próxima →</a><?php else: ?><span>Próxima →</span><?php endif; ?>
</nav>
