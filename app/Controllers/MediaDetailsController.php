<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\PageMeta;
use App\Core\PublicUrl;
use App\Core\Session;
use App\Core\View;
use App\Integrations\Tmdb\TmdbCatalog;
use App\Integrations\Tmdb\TmdbException;
use App\Integrations\Tmdb\TmdbImageSizeSelector;
use App\Integrations\Tmdb\TmdbImageUrlBuilder;
use App\Integrations\Tmdb\TmdbMediaDetails;
use App\Integrations\Tmdb\TmdbMediaId;
use App\Integrations\Tmdb\TmdbAnimeClassifier;
use App\Media\UserMediaStatus;
use App\Media\UserMediaStore;
use App\Media\UserSeriesProgressStore;
use App\History\WatchHistoryRequestKey;
use App\History\WatchHistoryStore;
use App\Media\MediaReleasePolicy;
use App\Media\MediaReleaseState;
use App\Schedule\ScheduleStore;
use App\Preferences\UserMediaPreferenceStore;
use App\Discovery\MediaCompanionShelfService;

final class MediaDetailsController
{
    private readonly TmdbAnimeClassifier $animeClassifier;

    public function __construct(
        private readonly View $view,
        private readonly TmdbCatalog $tmdb,
        private readonly ?Auth $auth = null,
        private readonly ?Csrf $csrf = null,
        private readonly ?UserMediaStore $userMedia = null,
        private readonly ?Session $session = null,
        private readonly ?UserSeriesProgressStore $seriesProgress = null,
        private readonly ?ScheduleStore $schedule = null,
        private readonly ?UserMediaPreferenceStore $preferences = null,
        ?TmdbAnimeClassifier $animeClassifier = null,
        private readonly ?PublicUrl $publicUrl = null,
        private readonly ?MediaCompanionShelfService $companions = null,
        private readonly ?WatchHistoryStore $history = null,
        private readonly ?MediaReleasePolicy $releasePolicy = null,
    ) {
        $this->animeClassifier = $animeClassifier ?? new TmdbAnimeClassifier();
    }

    public function movie(string $id): Response
    {
        return $this->show($id, 'movie');
    }

    public function series(string $id): Response
    {
        return $this->show($id, 'series');
    }

    private function show(string $rawId, string $type): Response
    {
        $id = TmdbMediaId::parse($rawId);
        if ($id === null) {
            return $this->error(404, 'Título não encontrado', 'Essa história ainda não está aqui.');
        }

        try {
            $details = $type === 'movie'
                ? $this->tmdb->movieDetails($id)
                : $this->tmdb->seriesDetails($id);
        } catch (TmdbException $exception) {
            return $this->tmdbError($exception);
        }

        if ($details->adult === true) {
            return $this->error(404, 'Título não encontrado', 'Essa história ainda não está aqui.');
        }

        $releaseState = ($this->releasePolicy ?? new MediaReleasePolicy())->details($details);

        $isAnime = $this->animeClassifier->details($details);
        $companionItems = $this->companions?->forDetails($details, $isAnime) ?? [];
        [$posterUrl, $backdropUrl, $seasonPosterUrls, $companionPosterUrls] = $this->imageData($details, $companionItems);
        $canonicalUrl = $this->publicUrl?->forPath(
            ($type === 'movie' ? '/filmes/' : '/series/') . $details->sourceId,
        );
        $pageMeta = $canonicalUrl === null ? null : new PageMeta(
            $details->title . ' · Flickary',
            $details->overview ?? 'Veja ' . $details->title . ' no Flickary.',
            $canonicalUrl,
            $backdropUrl ?? $posterUrl ?? $this->publicUrl->forPath('/assets/images/flickary-share.png'),
            ($backdropUrl ?? $posterUrl) === null
                ? 'Flickary — Mais que assistir. Viver histórias.'
                : 'Imagem de ' . $details->title,
        );
        $userId = $this->auth?->id();
        $savedMedia = $userId === null || $this->userMedia === null
            ? null
            : $this->userMedia->findForUser($userId, 'tmdb', $type, $id);
        $progressCounts = $userId !== null && $type === 'series' && $this->seriesProgress !== null
            ? $this->seriesProgress->countsBySeason($userId, 'tmdb', $id)
            : [];
        $scheduleItem = $userId === null || $this->schedule === null
            ? null
            : $this->schedule->findForUserIdentity($userId, 'tmdb', $type, $id);
        $userPreference = $userId === null || $this->preferences === null
            ? null
            : $this->preferences->findForUser($userId, 'tmdb', $type, $id);
        $historySummary = $userId !== null && $type === 'movie' && $this->history !== null
            ? $this->history->movieSummaryForUser($userId, 'tmdb', $id)
            : null;

        return $this->render([
            'title' => $details->title . ' — Flickary',
            'details' => $details,
            'posterUrl' => $posterUrl,
            'backdropUrl' => $backdropUrl,
            'errorTitle' => null,
            'errorMessage' => null,
            'userMedia' => $savedMedia,
            'statusOptions' => UserMediaStatus::options(),
            'messages' => $this->session?->consumeFlash() ?? [],
            'progressCounts' => $progressCounts,
            'historyRequestKey' => $userId !== null && $type === 'movie' && $releaseState === MediaReleaseState::Released
                ? WatchHistoryRequestKey::generate()
                : null,
            'historySummary' => $historySummary,
            'releaseState' => $releaseState->value,
            'today' => date('Y-m-d'),
            'scheduleItem' => $scheduleItem,
            'userPreference' => $userPreference,
            'isAnime' => $isAnime,
            'seasonPosterUrls' => $seasonPosterUrls,
            'companionItems' => $companionItems,
            'companionPosterUrls' => $companionPosterUrls,
            'pageMeta' => $pageMeta,
            'shareData' => $pageMeta === null ? null : [
                'title' => $pageMeta->title,
                'text' => $pageMeta->description,
                'url' => $pageMeta->canonicalUrl,
            ],
            'hasShareActions' => $pageMeta !== null,
            'partialCacheable' => false,
        ]);
    }

    /**
     * @param list<\App\Integrations\Tmdb\TmdbMedia> $companions
     * @return array{?string,?string,array<int,string>,array<string,string>}
     */
    private function imageData(TmdbMediaDetails $details, array $companions): array
    {
        $hasSeasonPoster = array_filter($details->seasons, static fn ($season): bool => $season->posterPath !== null) !== [];
        $hasCompanionPoster = array_filter($companions, static fn ($media): bool => $media->posterPath !== null) !== [];
        if ($details->posterPath === null && $details->backdropPath === null && !$hasSeasonPoster && !$hasCompanionPoster) {
            return [null, null, [], []];
        }

        try {
            $configuration = $this->tmdb->configuration();
        } catch (TmdbException) {
            return [null, null, [], []];
        }

        $selector = new TmdbImageSizeSelector();
        $builder = new TmdbImageUrlBuilder($configuration);
        $posterSize = $selector->poster($configuration->posterSizes);
        $compactPosterSize = $selector->compactPoster($configuration->posterSizes);
        $backdropSize = $selector->backdrop($configuration->backdropSizes);

        $seasonPosterUrls = [];
        $companionPosterUrls = [];
        if ($compactPosterSize !== null) {
            foreach ($details->seasons as $season) {
                $url = $builder->posterUrl($season->posterPath, $compactPosterSize);
                if ($url !== null) {
                    $seasonPosterUrls[$season->seasonNumber] = $url;
                }
            }
            foreach ($companions as $media) {
                $url = $builder->posterUrl($media->posterPath, $compactPosterSize);
                if ($url !== null) {
                    $companionPosterUrls[$media->mediaType . ':' . $media->sourceId] = $url;
                }
            }
        }

        return [
            $posterSize === null ? null : $builder->posterUrl($details->posterPath, $posterSize),
            $backdropSize === null ? null : $builder->backdropUrl($details->backdropPath, $backdropSize),
            $seasonPosterUrls,
            $companionPosterUrls,
        ];
    }

    private function tmdbError(TmdbException $exception): Response
    {
        return match ($exception->category) {
            'not_found' => $this->error(404, 'Título não encontrado', 'Essa história ainda não está aqui.'),
            'not_configured' => $this->error(503, 'Detalhes indisponíveis', 'O catálogo não está disponível neste ambiente.'),
            'rate_limited' => $this->error(503, 'Detalhes temporariamente indisponíveis', 'Muitas consultas foram realizadas. Tente novamente em instantes.'),
            default => $this->error(503, 'Detalhes temporariamente indisponíveis', 'Não foi possível consultar o catálogo agora. Tente novamente mais tarde.'),
        };
    }

    private function error(int $status, string $title, string $message): Response
    {
        return $this->render([
            'title' => $title . ' — Flickary',
            'details' => null,
            'posterUrl' => null,
            'backdropUrl' => null,
            'errorTitle' => $title,
            'errorMessage' => $message,
            'userMedia' => null,
            'statusOptions' => UserMediaStatus::options(),
            'messages' => $this->session?->consumeFlash() ?? [],
            'progressCounts' => [],
            'historyRequestKey' => null,
            'historySummary' => null,
            'releaseState' => MediaReleaseState::Unknown->value,
            'today' => date('Y-m-d'),
            'scheduleItem' => null,
            'userPreference' => null,
            'isAnime' => false,
            'pageMeta' => null,
            'shareData' => null,
            'hasShareActions' => false,
            'seasonPosterUrls' => [],
            'companionItems' => [],
            'companionPosterUrls' => [],
            'partialCacheable' => false,
        ], $status);
    }

    private function render(array $data, int $status = 200): Response
    {
        return Response::html($this->view->render('pages/media-detail', [
            'currentRoute' => 'search',
            'auth' => $this->auth,
            'csrf' => $this->csrf,
            'searchQuery' => '',
            ...$data,
        ]), $status);
    }
}
