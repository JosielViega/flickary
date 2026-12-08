<?php
/** @var \App\Social\PublicProfile $user */
$cardInitial = mb_strtoupper(mb_substr($user->displayName !== '' ? $user->displayName : $user->username, 0, 1));
$cardAvatar = $user->avatarUrl;
if ($cardAvatar !== null && (strlen($cardAvatar) > 2048 || filter_var($cardAvatar, FILTER_VALIDATE_URL) === false || strtolower((string) parse_url($cardAvatar, PHP_URL_SCHEME)) !== 'https')) {
    $cardAvatar = null;
}
?>
<a class="user-card" href="/u/<?= rawurlencode($user->username) ?>">
    <span class="user-card__avatar">
        <span aria-hidden="true"><?= e($cardInitial !== '' ? $cardInitial : 'F') ?></span>
        <?php if ($cardAvatar !== null): ?>
            <img src="<?= e($cardAvatar) ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true">
        <?php endif; ?>
    </span>
    <span class="user-card__identity">
        <strong><?= e($user->displayName) ?></strong>
        <small>@<?= e($user->username) ?></small>
    </span>
    <span class="user-card__privacy"><?= $user->isPrivate ? 'Perfil privado' : 'Perfil público' ?></span>
</a>
