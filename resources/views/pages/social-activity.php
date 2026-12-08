<?php

declare(strict_types=1);

/** @var \App\Social\SocialActivityDetail $detail */
/** @var \App\Social\SocialActivityCommentPage $comments */

$activity = $detail->activity;
$isOwner = $detail->access === \App\Social\SocialActivityAccess::Owner;
$viewerId = $auth->id();
$activityOwnerBadge = $isOwner;
$activityMediaDetailed = true;
$mediaUrl = $activity->entryType === 'episode'
    ? '/series/' . $activity->sourceId . '/temporadas/' . (int) $activity->seasonNumber
    : '/filmes/' . $activity->sourceId;
$commentDate = static function (string $value): string {
    try { return (new DateTimeImmutable($value))->format('d/m/Y · H:i'); } catch (Throwable) { return $value; }
};
$commentAvatar = static function (?string $value): ?string {
    if ($value === null || strlen($value) > 2048 || filter_var($value, FILTER_VALIDATE_URL) === false) { return null; }
    return strtolower((string) parse_url($value, PHP_URL_SCHEME)) === 'https' ? $value : null;
};
?>
<section class="social-activity-page" aria-labelledby="activity-title">
    <a class="social-activity-page__back" href="/social">← Social</a>

    <article class="social-activity-card social-activity-card--detail">
        <?php require dirname(__DIR__) . '/components/social-activity-actor.php'; ?>
        <?php require dirname(__DIR__) . '/components/social-activity-media.php'; ?>
        <footer class="social-activity-interactions social-activity-interactions--summary" aria-label="Interações da atividade">
            <span><svg aria-hidden="true"><use href="#icon-heart"/></svg><?= e((string) $activity->likeCount) ?> curtida<?= $activity->likeCount === 1 ? '' : 's' ?></span>
            <span><svg aria-hidden="true"><use href="#icon-comment"/></svg><?= e((string) $activity->commentCount) ?> comentário<?= $activity->commentCount === 1 ? '' : 's' ?></span>
        </footer>
    </article>

    <?php if ($isOwner && !$detail->canComment): ?>
        <p class="social-activity-page__archive" role="status">Esta atividade não está mais compartilhada. Seus comentários existentes continuam disponíveis.</p>
    <?php endif; ?>

    <section class="social-comments" aria-labelledby="comments-title">
        <header class="social-comments__header"><h2 id="comments-title">Comentários <span><?= e((string) $comments->total) ?></span></h2></header>

        <?php if ($detail->canComment): ?>
            <form class="social-comment-composer" method="post" action="/social/atividades/<?= e((string) $activity->historyId) ?>/comentarios" novalidate>
                <?= $csrf->field() ?>
                <label class="visually-hidden" for="comment-body">Escrever comentário</label>
                <textarea id="comment-body" name="body" rows="3" maxlength="500" required placeholder="Escrever comentário..." aria-describedby="comment-hint<?= $commentError !== null ? ' comment-error' : '' ?>"<?= $commentError !== null ? ' aria-invalid="true"' : '' ?>><?= e($commentBody) ?></textarea>
                <div class="social-comment-composer__footer"><p id="comment-hint">Até 500 caracteres.</p><button class="button button--primary" type="submit">Publicar</button></div>
                <?php if ($commentError !== null): ?><p id="comment-error" class="profile-field__error" role="alert"><?= e($commentError) ?></p><?php endif; ?>
            </form>
        <?php endif; ?>

        <?php if ($comments->items === []): ?>
            <p class="social-comments__empty">Ainda não há comentários.</p>
        <?php else: ?>
            <ol class="social-comments__list">
                <?php foreach ($comments->items as $comment): ?>
                    <?php
                    $authorName = $comment->authorDisplayName !== '' ? $comment->authorDisplayName : $comment->authorUsername;
                    $authorInitial = mb_strtoupper(mb_substr($authorName, 0, 1));
                    $authorAvatar = $commentAvatar($comment->authorAvatarUrl);
                    $canRemove = $viewerId === $comment->authorUserId || $isOwner;
                    $canReport = $viewerId !== $comment->authorUserId;
                    ?>
                    <li><article class="social-comment">
                        <a class="social-comment__avatar" href="/u/<?= rawurlencode($comment->authorUsername) ?>" aria-label="Perfil de <?= e($authorName) ?>"><span aria-hidden="true"><?= e($authorInitial !== '' ? $authorInitial : 'F') ?></span><?php if ($authorAvatar !== null): ?><img src="<?= e($authorAvatar) ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true"><?php endif; ?></a>
                        <div class="social-comment__content">
                            <header><p><a href="/u/<?= rawurlencode($comment->authorUsername) ?>"><strong><?= e($authorName) ?></strong></a> <span>· <?= e($commentDate($comment->createdAt)) ?></span></p>
                                <?php if ($canRemove || $canReport): ?><details class="context-menu social-comment-actions"><summary aria-label="Ações do comentário"><svg aria-hidden="true"><use href="#icon-more"/></svg></summary><div class="context-menu__panel"><?php if ($canReport): ?><a href="/social/comentarios/<?= e((string) $comment->id) ?>/reportar">Reportar comentário</a><?php endif; ?><?php if ($canRemove): ?><form method="post" action="/social/comentarios/<?= e((string) $comment->id) ?>/remover"><?= $csrf->field() ?><input type="hidden" name="context" value="activity"><button class="context-menu__danger" type="submit">Remover comentário</button></form><?php endif; ?></div></details><?php endif; ?>
                            </header>
                            <p class="social-comment__body"><?= e($comment->body) ?></p>
                        </div>
                    </article></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <?php if ($comments->totalPages() > 1): ?>
            <nav class="pagination" aria-label="Paginação dos comentários">
                <?= $comments->page > 1 ? '<a rel="prev" href="/social/atividades/' . $activity->historyId . '?page=' . ($comments->page - 1) . '">← Anterior</a>' : '<span aria-disabled="true">← Anterior</span>' ?>
                <strong>Página <?= e((string) $comments->page) ?> de <?= e((string) $comments->totalPages()) ?></strong>
                <?= $comments->page < $comments->totalPages() ? '<a rel="next" href="/social/atividades/' . $activity->historyId . '?page=' . ($comments->page + 1) . '">Próxima →</a>' : '<span aria-disabled="true">Próxima →</span>' ?>
            </nav>
        <?php endif; ?>
    </section>
</section>
