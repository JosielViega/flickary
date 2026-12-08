<?php

declare(strict_types=1);

/** @var \App\Social\SocialFeedPage $activities */
/** @var bool $followsAnyone */
/** @var array<int, string> $posterUrls */
?>
<section class="social-feed" aria-labelledby="social-title">
    <header class="social-feed-header">
        <h1 id="social-title">Social</h1>
        <nav class="social-feed-header__actions" aria-label="Ações do Social">
            <a class="button button--primary" href="/usuarios">Encontrar pessoas</a>
            <details class="context-menu">
                <summary aria-label="Mais opções do Social"><svg aria-hidden="true"><use href="#icon-more"/></svg></summary>
                <div class="context-menu__panel">
                    <a href="/mensagens">Mensagens</a>
                    <a href="/perfil/solicitacoes">Solicitações</a>
                    <a href="/notificacoes">Notificações</a>
                </div>
            </details>
        </nav>
    </header>

    <?php if ($activities->items === []): ?>
        <section class="social-feed__empty" aria-labelledby="social-empty-title">
            <?php if (!$followsAnyone): ?>
                <h2 id="social-empty-title">Seu Social começa aqui.</h2>
                <p>Encontre pessoas para acompanhar.</p>
                <a class="button button--primary" href="/usuarios">Encontrar pessoas</a>
            <?php else: ?>
                <h2 id="social-empty-title">Nenhuma atividade nova.</h2>
                <p>As visualizações aparecem quando as pessoas escolhem compartilhá-las.</p>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <ol class="social-feed__list" aria-label="Atividades compartilhadas">
            <?php foreach ($activities->items as $activity): ?>
                <?php
                $activityOwnerBadge = false;
                $activityMediaDetailed = false;
                $posterUrl = $posterUrls[$activity->historyId] ?? null;
                $mediaUrl = $activity->entryType === 'episode'
                    ? '/series/' . $activity->sourceId . '/temporadas/' . (int) $activity->seasonNumber
                    : '/filmes/' . $activity->sourceId;
                ?>
                <li><article class="social-activity-card">
                    <?php require dirname(__DIR__) . '/components/social-activity-actor.php'; ?>
                    <?php require dirname(__DIR__) . '/components/social-activity-media.php'; ?>
                    <footer class="social-activity-interactions">
                        <form method="post" action="/social/atividades/<?= e((string) $activity->historyId) ?>/<?= $activity->viewerLiked ? 'descurtir' : 'curtir' ?>">
                            <?= $csrf->field() ?>
                            <input type="hidden" name="page" value="<?= e((string) $activities->page) ?>">
                            <button class="social-activity-interactions__action<?= $activity->viewerLiked ? ' is-liked' : '' ?>" type="submit" aria-pressed="<?= $activity->viewerLiked ? 'true' : 'false' ?>" aria-label="<?= $activity->viewerLiked ? 'Descurtir' : 'Curtir' ?> <?= e($activity->title) ?>, <?= e((string) $activity->likeCount) ?> curtidas">
                                <svg aria-hidden="true"><use href="#icon-heart"/></svg><span><?= e((string) $activity->likeCount) ?></span>
                            </button>
                        </form>
                        <a class="social-activity-interactions__action" href="/social/atividades/<?= e((string) $activity->historyId) ?>" aria-label="<?= $activity->commentCount === 0 ? 'Comentar em' : e((string) $activity->commentCount) . ' comentários em' ?> <?= e($activity->title) ?>">
                            <svg aria-hidden="true"><use href="#icon-comment"/></svg><span><?= $activity->commentCount === 0 ? 'Comentar' : e((string) $activity->commentCount) ?></span>
                        </a>
                    </footer>
                </article></li>
            <?php endforeach; ?>
        </ol>

        <?php if ($activities->totalPages() > 1): ?>
            <nav class="pagination" aria-label="Paginação do Social">
                <?= $activities->page > 1 ? '<a rel="prev" href="/social?page=' . ($activities->page - 1) . '">← Anterior</a>' : '<span aria-disabled="true">← Anterior</span>' ?>
                <strong>Página <?= e((string) $activities->page) ?> de <?= e((string) $activities->totalPages()) ?></strong>
                <?= $activities->page < $activities->totalPages() ? '<a rel="next" href="/social?page=' . ($activities->page + 1) . '">Próxima →</a>' : '<span aria-disabled="true">Próxima →</span>' ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
