<?php

declare(strict_types=1);

/** @var null|\App\Personal\PersonalEmptyDiscoveryPage $emptyDiscovery */
if ($emptyDiscovery === null || $emptyDiscovery->items === []) { return; }
?>
<section class="personal-empty-discovery" aria-labelledby="personal-discovery-title">
    <header><p class="eyebrow">Descobrir</p><h2 id="personal-discovery-title">Em alta agora</h2></header>
    <div class="personal-empty-discovery__track" tabindex="0" aria-label="Em alta agora">
        <?php foreach ($emptyDiscovery->items as $media): ?>
            <?php $posterUrl = $emptyDiscovery->posterUrl($media); require __DIR__ . '/discovery-card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>
