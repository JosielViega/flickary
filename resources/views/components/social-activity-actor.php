<?php

declare(strict_types=1);

/** @var \App\Social\SocialActivity $activity */
/** @var bool $activityOwnerBadge */

$actorProfileUrl = '/u/' . rawurlencode($activity->actorUsername);
$actorName = $activity->actorDisplayName !== '' ? $activity->actorDisplayName : $activity->actorUsername;
$actorLetter = mb_strtoupper(mb_substr($actorName, 0, 1));
$actorAvatarUrl = null;
if ($activity->actorAvatarUrl !== null
    && strlen($activity->actorAvatarUrl) <= 2048
    && filter_var($activity->actorAvatarUrl, FILTER_VALIDATE_URL) !== false
    && strtolower((string) parse_url($activity->actorAvatarUrl, PHP_URL_SCHEME)) === 'https') {
    $actorAvatarUrl = $activity->actorAvatarUrl;
}
$activityDateLabel = static function (string $value): string {
    try {
        $date = (new DateTimeImmutable($value))->setTime(0, 0);
        $today = (new DateTimeImmutable('today'))->setTime(0, 0);
        $days = (int) $date->diff($today)->format('%r%a');
        if ($days === 0) { return 'hoje'; }
        if ($days === 1) { return 'ontem'; }
        $months = [1 => 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $label = (int) $date->format('j') . ' ' . $months[(int) $date->format('n')];
        return $date->format('Y') === $today->format('Y') ? 'em ' . $label : 'em ' . $label . ' ' . $date->format('Y');
    } catch (Throwable) {
        return 'em ' . $value;
    }
};
?>
<header class="social-activity-actor">
    <a class="social-activity-actor__avatar" href="<?= e($actorProfileUrl) ?>" aria-label="Perfil de <?= e($actorName) ?>">
        <span aria-hidden="true"><?= e($actorLetter !== '' ? $actorLetter : 'F') ?></span>
        <?php if ($actorAvatarUrl !== null): ?>
            <img src="<?= e($actorAvatarUrl) ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true">
        <?php endif; ?>
    </a>
    <p class="social-activity-actor__identity">
        <a href="<?= e($actorProfileUrl) ?>"><strong><?= e($actorName) ?></strong></a>
        <span><a href="<?= e($actorProfileUrl) ?>">@<?= e($activity->actorUsername) ?></a> · Assistiu <?= e($activityDateLabel($activity->watchedOn)) ?></span>
    </p>
    <?php if ($activityOwnerBadge): ?><span class="social-activity-actor__badge">Sua atividade</span><?php endif; ?>
</header>
