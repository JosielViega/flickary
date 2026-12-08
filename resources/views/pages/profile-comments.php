<?php

declare(strict_types=1);

/** @var \App\Social\SocialOwnCommentPage $comments */
$date = static function (string $value): string {
    try { return (new DateTimeImmutable($value))->format('d/m/Y'); } catch (Throwable) { return $value; }
};
?>
<section class="profile-comments-page" aria-labelledby="profile-comments-title">
    <header class="profile-comments-header"><div><a href="/perfil">← Perfil</a><h1 id="profile-comments-title">Meus comentários</h1></div><a class="button button--secondary" href="/social">Ver Social</a></header>

    <?php if ($comments->items === []): ?>
        <section class="profile-comments-page__empty"><h2>Nenhum comentário por aqui.</h2><p>Suas conversas no Social aparecerão aqui.</p></section>
    <?php else: ?>
        <ol class="profile-comments-list">
            <?php foreach ($comments->items as $comment): ?>
                <li><article class="profile-comment-card">
                    <header><div><strong><?= e($comment->activityTitle) ?></strong><span>@<?= e($comment->actorUsername) ?> · <?= e($date($comment->createdAt)) ?></span></div><details class="context-menu social-comment-actions"><summary aria-label="Ações do comentário"><svg aria-hidden="true"><use href="#icon-more"/></svg></summary><div class="context-menu__panel"><form method="post" action="/social/comentarios/<?= e((string) $comment->id) ?>/remover"><?= $csrf->field() ?><input type="hidden" name="context" value="profile"><button class="context-menu__danger" type="submit">Remover comentário</button></form></div></details></header>
                    <?php if ($comment->entryType === 'episode'): ?><p class="profile-comment-card__episode">T<?= e((string) $comment->seasonNumber) ?>:E<?= e(str_pad((string) $comment->episodeNumber, 2, '0', STR_PAD_LEFT)) ?><?= is_string($comment->episodeTitle) && $comment->episodeTitle !== '' ? ' · ' . e($comment->episodeTitle) : '' ?></p><?php endif; ?>
                    <p class="profile-comment-card__body"><?= e($comment->body) ?></p>
                </article></li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <?php if ($comments->totalPages() > 1): ?>
        <nav class="pagination" aria-label="Paginação dos meus comentários"><?= $comments->page > 1 ? '<a rel="prev" href="/perfil/comentarios?page=' . ($comments->page - 1) . '">← Anterior</a>' : '<span aria-disabled="true">← Anterior</span>' ?><strong>Página <?= e((string) $comments->page) ?> de <?= e((string) $comments->totalPages()) ?></strong><?= $comments->page < $comments->totalPages() ? '<a rel="next" href="/perfil/comentarios?page=' . ($comments->page + 1) . '">Próxima →</a>' : '<span aria-disabled="true">Próxima →</span>' ?></nav>
    <?php endif; ?>
</section>
