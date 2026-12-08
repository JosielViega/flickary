<?php

declare(strict_types=1);

/** @var \App\Social\SocialActivity $activity */
/** @var null|string $posterUrl */
/** @var string $mediaUrl */
/** @var bool $activityMediaDetailed */

$activityIsEpisode = $activity->entryType === 'episode';
$activityYear = is_string($activity->contentDate) && preg_match('/^\d{4}/', $activity->contentDate) === 1
    ? substr($activity->contentDate, 0, 4)
    : null;
$activityType = ($activity->isAnime === true ? 'Anime · ' : '') . ($activityIsEpisode ? 'Série' : 'Filme');
?>
<div class="social-activity-media<?= $activityMediaDetailed ? ' social-activity-media--detail' : '' ?>">
    <a class="social-activity-media__poster" href="<?= e($mediaUrl) ?>">
        <?php if (is_string($posterUrl) && $posterUrl !== ''): ?>
            <img src="<?= e($posterUrl) ?>" alt="Pôster de <?= e($activity->title) ?>" loading="lazy" decoding="async">
        <?php else: ?>
            <span aria-hidden="true">F</span><span class="visually-hidden">Pôster indisponível</span>
        <?php endif; ?>
    </a>
    <div class="social-activity-media__copy">
        <?php if ($activityMediaDetailed): ?>
            <h1 id="activity-title"><a href="<?= e($mediaUrl) ?>"><?= e($activity->title) ?></a></h1>
        <?php else: ?>
            <a class="social-activity-media__title" href="<?= e($mediaUrl) ?>"><?= e($activity->title) ?></a>
        <?php endif; ?>
        <?php if ($activityIsEpisode): ?>
            <p class="social-activity-media__episode">
                T<?= e((string) $activity->seasonNumber) ?>:E<?= e(str_pad((string) $activity->episodeNumber, 2, '0', STR_PAD_LEFT)) ?>
                <?php if (is_string($activity->episodeTitle) && $activity->episodeTitle !== ''): ?> · <?= e($activity->episodeTitle) ?><?php endif; ?>
            </p>
        <?php endif; ?>
        <p class="social-activity-media__meta"><?= $activityYear !== null ? e($activityYear) . ' · ' : '' ?><?= e($activityType) ?></p>
    </div>
</div>
