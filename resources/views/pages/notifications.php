<?php

declare(strict_types=1);

/** @var \App\Notifications\SocialNotificationPage $notifications */
/** @var int $unreadCount */
$safeAvatar = static fn (?string $value): ?string => is_string($value)
    && mb_strlen($value) <= 2048
    && filter_var($value, FILTER_VALIDATE_URL) !== false
    && strtolower((string) parse_url($value, PHP_URL_SCHEME)) === 'https' ? $value : null;
$initial = static fn (string $value): string => mb_strtoupper(mb_substr($value, 0, 1));
$copy = static fn (\App\Notifications\SocialNotification $item): string => match ($item->type) {
    \App\Notifications\SocialNotificationType::FollowRequest => 'solicitou seguir você.',
    \App\Notifications\SocialNotificationType::NewFollower => 'começou a seguir você.',
    \App\Notifications\SocialNotificationType::FollowAccepted => 'aceitou sua solicitação para seguir.',
    \App\Notifications\SocialNotificationType::ActivityLike => 'curtiu sua atividade.',
    \App\Notifications\SocialNotificationType::ActivityComment => 'comentou na sua atividade.',
};
$icon = static fn (\App\Notifications\SocialNotification $item): string => match ($item->type) {
    \App\Notifications\SocialNotificationType::FollowRequest,
    \App\Notifications\SocialNotificationType::NewFollower,
    \App\Notifications\SocialNotificationType::FollowAccepted => 'icon-users',
    \App\Notifications\SocialNotificationType::ActivityLike => 'icon-heart',
    \App\Notifications\SocialNotificationType::ActivityComment => 'icon-comment',
};
$dateInfo = static function (string $value): array {
    try {
        $date = new DateTimeImmutable($value);
        $today = new DateTimeImmutable('today');
        $day = $date->setTime(0, 0);
        $group = $day == $today ? 'Hoje' : ($day == $today->modify('-1 day') ? 'Ontem' : 'Anteriores');
        $short = $day == $today ? $date->format('H:i') : ($day == $today->modify('-1 day') ? 'Ontem · ' . $date->format('H:i') : $date->format('d/m · H:i'));
        return [$group, $short, $date->format('d/m/Y \à\s H:i'), $date->format(DATE_ATOM)];
    } catch (Throwable) {
        return ['Anteriores', $value, $value, ''];
    }
};
$lastGroup = null;
?>
<section class="notifications-page" aria-labelledby="notifications-title">
    <header class="communication-header">
        <div><p class="eyebrow">Sua comunidade</p><h1 id="notifications-title">Notificações</h1><p class="communication-header__count" aria-live="polite"><?= e((string) $unreadCount) ?> não lida<?= $unreadCount === 1 ? '' : 's' ?></p></div>
        <?php if ($unreadCount > 0): ?><form method="post" action="/notificacoes/ler-todas"><?= $csrf->field() ?><button class="button button--secondary" type="submit">Marcar todas como lidas</button></form><?php endif; ?>
    </header>

    <?php if ($notifications->items === []): ?>
        <section class="communication-empty"><svg aria-hidden="true"><use href="#icon-bell"/></svg><h2>Tudo em dia.</h2><p>Novas interações sociais aparecerão aqui.</p></section>
    <?php else: ?>
        <ol class="notification-list">
            <?php foreach ($notifications->items as $item):
                $actorAvatar = $safeAvatar($item->actorAvatarUrl);
                $unread = $item->readAt === null;
                [$group, $dateShort, $dateFull, $dateTime] = $dateInfo($item->createdAt);
                if ($group !== $lastGroup): $lastGroup = $group; ?>
                    <li class="notification-group"><h2><?= e($group) ?></h2></li>
                <?php endif; ?>
                <li class="notification-row<?= $unread ? ' is-unread' : '' ?>">
                    <a class="communication-avatar" href="/u/<?= rawurlencode($item->actorUsername) ?>" aria-label="Perfil de <?= e($item->actorDisplayName) ?>"><span aria-hidden="true"><?= e($initial($item->actorDisplayName !== '' ? $item->actorDisplayName : $item->actorUsername)) ?></span><?php if ($actorAvatar !== null): ?><img src="<?= e($actorAvatar) ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true"><?php endif; ?></a>
                    <span class="notification-row__icon"><svg aria-hidden="true"><use href="#<?= e($icon($item)) ?>"/></svg></span>
                    <div class="notification-row__copy"><p><strong><?= e($item->actorDisplayName) ?></strong> <?= e($copy($item)) ?></p><span><time datetime="<?= e($dateTime) ?>" title="<?= e($dateFull) ?>"><?= e($dateShort) ?></time><?php if ($unread): ?><strong class="communication-pill communication-pill--unread">Não lida</strong><?php endif; ?></span></div>
                    <form class="notification-row__open" method="post" action="/notificacoes/<?= e((string) $item->id) ?>/abrir"><?= $csrf->field() ?><button type="submit" aria-label="Abrir notificação de <?= e($item->actorDisplayName) ?>">Abrir<span aria-hidden="true"> →</span></button></form>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <?php if ($notifications->totalPages() > 1): ?><nav class="pagination" aria-label="Paginação das notificações"><?= $notifications->page > 1 ? '<a href="/notificacoes?page=' . ($notifications->page - 1) . '">← Anterior</a>' : '<span aria-disabled="true">← Anterior</span>' ?><strong>Página <?= $notifications->page ?> de <?= $notifications->totalPages() ?></strong><?= $notifications->page < $notifications->totalPages() ? '<a href="/notificacoes?page=' . ($notifications->page + 1) . '">Próxima →</a>' : '<span aria-disabled="true">Próxima →</span>' ?></nav><?php endif; ?>
</section>
