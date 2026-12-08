<?php

declare(strict_types=1);

/** @var \App\Social\PublicProfile $other */
/** @var ?\App\Messaging\DirectMessagePage $messagesPage */
$initial = mb_strtoupper(mb_substr($other->displayName !== '' ? $other->displayName : $other->username, 0, 1));
$avatar = is_string($other->avatarUrl)
    && mb_strlen($other->avatarUrl) <= 2048
    && filter_var($other->avatarUrl, FILTER_VALIDATE_URL) !== false
    && strtolower((string) parse_url($other->avatarUrl, PHP_URL_SCHEME)) === 'https' ? $other->avatarUrl : null;
$months = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$dateInfo = static function (string $value) use ($months): array {
    try {
        $date = new DateTimeImmutable($value);
        $today = new DateTimeImmutable('today');
        $day = $date->setTime(0, 0);
        $group = $day == $today ? 'Hoje' : ($day == $today->modify('-1 day') ? 'Ontem' : $date->format('d') . ' de ' . $months[(int) $date->format('n')] . ' de ' . $date->format('Y'));
        return [$group, $date->format('Y-m-d'), $date->format('H:i'), $date->format('d/m/Y \à\s H:i'), $date->format(DATE_ATOM)];
    } catch (Throwable) {
        return [$value, $value, $value, $value, ''];
    }
};
$lastDay = null;
?>
<section class="direct-conversation" aria-labelledby="conversation-title">
    <header class="conversation-header">
        <a class="conversation-header__back" href="/mensagens" aria-label="Voltar às mensagens">←</a>
        <span class="communication-avatar communication-avatar--large"><span aria-hidden="true"><?= e($initial) ?></span><?php if ($avatar !== null): ?><img src="<?= e($avatar) ?>" alt="" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true"><?php endif; ?></span>
        <div class="conversation-header__identity"><h1 id="conversation-title"><?= e($other->displayName) ?></h1><p>@<?= e($other->username) ?></p></div>
        <?php if (!($pairBlocked ?? false)): ?><a class="conversation-header__profile" href="/u/<?= rawurlencode($other->username) ?>">Ver perfil</a><?php endif; ?>
    </header>

    <?php if (!$canSend): ?><p class="conversation-readonly" role="status"><strong>Conversa somente leitura.</strong> O histórico continua disponível, mas novas mensagens exigem follow mútuo e ausência de bloqueio.</p><?php endif; ?>
    <?php if ($unreadCount > 0): ?><form class="conversation-mark-read" method="post" action="/mensagens/com/<?= rawurlencode($other->username) ?>/ler"><?= $csrf->field() ?><button class="button button--secondary" type="submit">Marcar <?= e((string) $unreadCount) ?> como lida<?= $unreadCount === 1 ? '' : 's' ?></button></form><?php endif; ?>

    <section class="message-thread" aria-label="Histórico da conversa">
        <?php if (!$conversationExists || $messagesPage === null || $messagesPage->items === []): ?>
            <div class="message-thread__empty"><svg aria-hidden="true"><use href="#icon-mail"/></svg><p>Comece a conversa.</p></div>
        <?php else: ?>
            <?php if ($messagesPage->page < $messagesPage->totalPages()): ?><a class="message-thread__page" href="/mensagens/com/<?= rawurlencode($other->username) ?>?page=<?= $messagesPage->page + 1 ?>">← Mensagens anteriores</a><?php endif; ?>
            <ol>
                <?php foreach ($messagesPage->items as $message):
                    $mine = $message->senderUserId === $currentUserId;
                    [$groupLabel, $groupKey, $timeShort, $timeFull, $dateTime] = $dateInfo($message->createdAt);
                    if ($groupKey !== $lastDay): $lastDay = $groupKey; ?>
                        <li class="message-date-divider"><span><?= e($groupLabel) ?></span></li>
                    <?php endif; ?>
                    <li class="message-bubble<?= $mine ? ' is-mine' : ' is-received' ?>">
                        <span class="visually-hidden"><?= $mine ? 'Sua mensagem' : 'Mensagem recebida' ?></span>
                        <p><?= e($message->body) ?></p>
                        <footer><time datetime="<?= e($dateTime) ?>" title="<?= e($timeFull) ?>"><?= e($timeShort) ?></time><?php if (!$mine): ?><details class="message-actions"><summary aria-label="Ações da mensagem"><svg aria-hidden="true"><use href="#icon-more"/></svg></summary><div><a href="/mensagens/<?= e((string) $message->id) ?>/reportar">Denunciar mensagem</a></div></details><?php endif; ?></footer>
                    </li>
                <?php endforeach; ?>
            </ol>
            <?php if ($messagesPage->page > 1): ?><a class="message-thread__page" href="/mensagens/com/<?= rawurlencode($other->username) ?>?page=<?= $messagesPage->page - 1 ?>">Mensagens mais recentes →</a><?php endif; ?>
        <?php endif; ?>
    </section>

    <?php if ($canSend): ?>
        <section class="message-composer" aria-labelledby="message-composer-title">
            <h2 id="message-composer-title">Nova mensagem</h2>
            <?php if ($messageError !== null): ?><p class="form-alert form-alert--error" id="message-body-error" role="alert"><?= e($messageError) ?></p><?php endif; ?>
            <form method="post" action="/mensagens/com/<?= rawurlencode($other->username) ?>">
                <?= $csrf->field() ?>
                <label class="visually-hidden" for="message-body">Mensagem</label>
                <textarea id="message-body" name="body" rows="2" maxlength="2000" placeholder="Escreva uma mensagem…" required<?= $messageError !== null ? ' aria-invalid="true" aria-describedby="message-body-error message-body-help"' : ' aria-describedby="message-body-help"' ?>><?= e($messageBody) ?></textarea>
                <div><small id="message-body-help">Texto simples · até 2000 caracteres</small><button class="button button--primary" type="submit">Enviar</button></div>
            </form>
        </section>
    <?php endif; ?>
</section>
