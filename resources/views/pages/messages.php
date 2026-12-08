<?php

declare(strict_types=1);

/** @var \App\Messaging\DirectConversationPage $conversations */
$initial = static fn (string $value): string => mb_strtoupper(mb_substr($value, 0, 1));
$safeAvatar = static fn (?string $value): ?string => is_string($value)
    && mb_strlen($value) <= 2048
    && filter_var($value, FILTER_VALIDATE_URL) !== false
    && strtolower((string) parse_url($value, PHP_URL_SCHEME)) === 'https' ? $value : null;
$preview = static function (string $value): string {
    $plain = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
    return mb_strlen($plain) > 96 ? mb_substr($plain, 0, 93) . '…' : $plain;
};
$date = static function (string $value): array {
    try {
        $date = new DateTimeImmutable($value);
        $today = new DateTimeImmutable('today');
        $day = $date->setTime(0, 0);
        $short = $day == $today ? $date->format('H:i')
            : ($day == $today->modify('-1 day') ? 'Ontem · ' . $date->format('H:i') : $date->format('d/m · H:i'));
        return [$short, $date->format('d/m/Y \à\s H:i'), $date->format(DATE_ATOM)];
    } catch (Throwable) {
        return [$value, $value, ''];
    }
};
?>
<section class="messages-page" aria-labelledby="messages-title">
    <header class="communication-header">
        <div><p class="eyebrow">Conversas privadas</p><h1 id="messages-title">Mensagens</h1></div>
        <a class="button button--secondary" href="/usuarios"><svg aria-hidden="true"><use href="#icon-users"/></svg>Encontrar pessoas</a>
    </header>

    <?php if ($conversations->items === []): ?>
        <section class="communication-empty"><svg aria-hidden="true"><use href="#icon-mail"/></svg><h2>Sua caixa está pronta.</h2><p>Quando o follow for mútuo, você poderá iniciar uma conversa pelo perfil da pessoa.</p><a class="button button--primary" href="/usuarios">Encontrar pessoas</a></section>
    <?php else: ?>
        <ol class="conversation-list">
            <?php foreach ($conversations->items as $item):
                $unread = $item->unreadCount > 0;
                $avatar = $safeAvatar($item->otherAvatarUrl);
                [$dateShort, $dateFull, $dateTime] = $date($item->latestMessageAt);
                $conversationUrl = '/mensagens/com/' . rawurlencode($item->otherUsername);
            ?>
                <li class="conversation-row<?= $unread ? ' is-unread' : '' ?>">
                    <?php if (!$item->pairBlocked): ?><a class="communication-avatar" href="/u/<?= rawurlencode($item->otherUsername) ?>" aria-label="Perfil de <?= e($item->otherDisplayName) ?>"><?php else: ?><span class="communication-avatar"><?php endif; ?>
                        <span aria-hidden="true"><?= e($initial($item->otherDisplayName !== '' ? $item->otherDisplayName : $item->otherUsername)) ?></span>
                        <?php if ($avatar !== null): ?><img src="<?= e($avatar) ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true"><?php endif; ?>
                    <?php if (!$item->pairBlocked): ?></a><?php else: ?></span><?php endif; ?>

                    <div class="conversation-row__content">
                        <div class="conversation-row__heading"><strong><?= e($item->otherDisplayName) ?></strong><time datetime="<?= e($dateTime) ?>" title="<?= e($dateFull) ?>"><?= e($dateShort) ?></time></div>
                        <span class="conversation-row__username">@<?= e($item->otherUsername) ?></span>
                        <p class="conversation-row__preview"><?= $item->latestSenderUserId === $currentUserId ? '<strong>Você:</strong> ' : '' ?><?= e($preview($item->latestMessage)) ?></p>
                        <div class="conversation-row__status"><?php if (!$item->canSendNow): ?><span class="communication-pill">Somente leitura</span><?php endif; ?><?php if ($unread): ?><span class="communication-pill communication-pill--unread"><span class="visually-hidden">Conversa com </span><?= e((string) $item->unreadCount) ?> não lida<?= $item->unreadCount === 1 ? '' : 's' ?></span><?php endif; ?></div>
                    </div>

                    <?php if ($unread): ?>
                        <form class="conversation-row__open" method="post" action="<?= e($conversationUrl) ?>/abrir"><?= $csrf->field() ?><button type="submit" aria-label="Abrir conversa com <?= e($item->otherDisplayName) ?> e marcar como lida">Abrir<span aria-hidden="true"> →</span></button></form>
                    <?php else: ?>
                        <a class="conversation-row__open" href="<?= e($conversationUrl) ?>" aria-label="Abrir conversa com <?= e($item->otherDisplayName) ?>">Abrir<span aria-hidden="true"> →</span></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <?php if ($conversations->totalPages() > 1): ?><nav class="pagination" aria-label="Paginação das conversas"><?php if ($conversations->page > 1): ?><a href="/mensagens?page=<?= $conversations->page - 1 ?>">← Anterior</a><?php else: ?><span aria-disabled="true">← Anterior</span><?php endif; ?><strong>Página <?= $conversations->page ?> de <?= $conversations->totalPages() ?></strong><?php if ($conversations->page < $conversations->totalPages()): ?><a href="/mensagens?page=<?= $conversations->page + 1 ?>">Próxima →</a><?php else: ?><span aria-disabled="true">Próxima →</span><?php endif; ?></nav><?php endif; ?>
</section>
