<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Integrations\Tmdb\TmdbAnimeClassifier;
use App\Integrations\Tmdb\TmdbCatalog;
use App\Integrations\Tmdb\TmdbException;
use App\Integrations\Tmdb\TmdbMediaDetails;
use App\Integrations\Tmdb\TmdbMediaId;
use App\Media\TmdbSnapshotImageService;
use App\Media\MediaReleasePolicy;
use App\Media\MediaReleaseState;
use App\Personal\PersonalEmptyDiscoveryService;
use App\Preferences\PersonalRating;
use App\Preferences\UserMediaPreferenceDraft;
use App\Preferences\UserMediaPreferenceStore;

final class UserMediaPreferenceController
{
    private readonly TmdbAnimeClassifier $animeClassifier;
    private readonly TmdbSnapshotImageService $images;

    public function __construct(
        private readonly View $view,
        private readonly Auth $auth,
        private readonly Csrf $csrf,
        private readonly Session $session,
        private readonly UserMediaPreferenceStore $preferences,
        private readonly TmdbCatalog $tmdb,
        ?TmdbAnimeClassifier $animeClassifier = null,
        ?TmdbSnapshotImageService $images = null,
        private readonly ?PersonalEmptyDiscoveryService $emptyDiscovery = null,
        private readonly ?MediaReleasePolicy $releasePolicy = null,
    ) {
        $this->animeClassifier = $animeClassifier ?? new TmdbAnimeClassifier();
        $this->images = $images ?? new TmdbSnapshotImageService($tmdb);
    }

    public function save(Request $request, string $rawId, string $mediaType): Response
    {
        $userId = $this->auth->id();
        if ($userId === null) {
            return Response::redirect('/login', 303);
        }
        $id = TmdbMediaId::parse($rawId);
        if ($id === null || !in_array($mediaType, ['movie', 'series'], true)) {
            return Response::html('Título não encontrado.', 404);
        }
        if (!$this->csrf->verify($request->input('_token'))) {
            return Response::html('Ação não autorizada.', 403);
        }

        try {
            $rating = PersonalRating::parse($request->input('rating'));
        } catch (\InvalidArgumentException) {
            return Response::html('Sua nota deve ser um número inteiro entre 1 e 10.', 422);
        }
        $favorite = $request->input('favorite') === '1';
        $existing = $this->preferences->findForUser($userId, 'tmdb', $mediaType, $id);
        $intent = $request->input('intent');

        if ($intent === 'favorite') {
            $rawFavorite = $request->input('favorite');
            if (!in_array($rawFavorite, ['0', '1'], true)) {
                return Response::html('Estado de favorito inválido.', 422);
            }
            $favorite = $rawFavorite === '1';
            if ($existing !== null) {
                $this->preferences->setFavorite($userId, 'tmdb', $mediaType, $id, $favorite);
            } elseif ($favorite) {
                $details = $this->details($mediaType, $id);
                if (!$details instanceof TmdbMediaDetails) {
                    return $this->preferenceFailure($mediaType, $id);
                }
                if ($details->adult === true) {
                    return Response::html('Título não encontrado.', 404);
                }
                $draft = UserMediaPreferenceDraft::fromDetails($details, $this->animeClassifier->details($details), true, null);
                if (!$this->preferences->create($userId, $draft)) {
                    $this->preferences->setFavorite($userId, 'tmdb', $mediaType, $id, true);
                }
            }
            $this->session->flash('success', $favorite ? 'Adicionado aos favoritos.' : 'Removido dos favoritos.');
            return Response::redirect($this->detailsPath($mediaType, $id), 303);
        }

        if ($intent === 'rating') {
            $details = null;
            if ($rating !== null) {
                $details = $this->details($mediaType, $id);
                if (!$details instanceof TmdbMediaDetails) {
                    return $this->preferenceFailure($mediaType, $id);
                }
                if ($details->adult === true) {
                    return Response::html('Título não encontrado.', 404);
                }
                if (($this->releasePolicy ?? new MediaReleasePolicy())->details($details) !== MediaReleaseState::Released) {
                    return $this->ratingUnavailable($mediaType, $id);
                }
            }
            if ($existing !== null) {
                $this->preferences->setRating($userId, 'tmdb', $mediaType, $id, $rating);
            } elseif ($rating !== null) {
                $draft = UserMediaPreferenceDraft::fromDetails($details, $this->animeClassifier->details($details), false, $rating);
                if (!$this->preferences->create($userId, $draft)) {
                    $this->preferences->setRating($userId, 'tmdb', $mediaType, $id, $rating);
                }
            }
            $this->session->flash('success', $rating === null ? 'Avaliação removida.' : 'Avaliação salva.');
            return Response::redirect($this->detailsPath($mediaType, $id), 303);
        }

        $ratingDetails = null;
        if ($rating !== null) {
            $ratingDetails = $this->details($mediaType, $id);
            if (!$ratingDetails instanceof TmdbMediaDetails) {
                return $this->preferenceFailure($mediaType, $id);
            }
            if ($ratingDetails->adult === true) {
                return Response::html('Título não encontrado.', 404);
            }
            if (($this->releasePolicy ?? new MediaReleasePolicy())->details($ratingDetails) !== MediaReleaseState::Released) {
                return $this->ratingUnavailable($mediaType, $id);
            }
        }

        if (!$favorite && $rating === null) {
            if ($existing !== null) {
                $this->preferences->delete($userId, 'tmdb', $mediaType, $id);
            }
            $this->session->flash('success', 'Preferências salvas.');
            return Response::redirect($this->detailsPath($mediaType, $id), 303);
        }

        if ($existing !== null) {
            $this->preferences->update($userId, 'tmdb', $mediaType, $id, $favorite, $rating);
            $this->session->flash('success', 'Preferências salvas.');
            return Response::redirect($this->detailsPath($mediaType, $id), 303);
        }

        $details = $ratingDetails ?? $this->details($mediaType, $id);
        if (!$details instanceof TmdbMediaDetails) {
            return $this->preferenceFailure($mediaType, $id);
        }
        if ($details->adult === true) {
            return Response::html('Título não encontrado.', 404);
        }

        $draft = UserMediaPreferenceDraft::fromDetails(
            $details,
            $this->animeClassifier->details($details),
            $favorite,
            $rating,
        );
        if (!$this->preferences->create($userId, $draft)) {
            $this->preferences->update($userId, 'tmdb', $mediaType, $id, $favorite, $rating);
        }
        $this->session->flash('success', 'Preferências salvas.');

        return Response::redirect($this->detailsPath($mediaType, $id), 303);
    }

    public function favorites(Request $request): Response
    {
        return $this->index($request, 'favorites');
    }

    public function ratings(Request $request): Response
    {
        return $this->index($request, 'ratings');
    }

    private function index(Request $request, string $mode): Response
    {
        $userId = $this->auth->id();
        if ($userId === null) {
            return Response::redirect('/login', 303);
        }

        $rawType = $request->query('tipo');
        $mediaType = match ($rawType) {
            'filmes' => 'movie',
            'series' => 'series',
            default => null,
        };
        $animeOnly = $rawType === 'anime';
        $typeFilter = in_array($rawType, ['filmes', 'series', 'anime'], true) ? $rawType : 'todos';
        $rawPage = $request->query('page');
        $page = is_string($rawPage) && preg_match('/^[1-9]\d{0,4}$/D', $rawPage) === 1 ? (int) $rawPage : 1;
        $pageData = $mode === 'favorites'
            ? $this->preferences->paginateFavorites($userId, $mediaType, $animeOnly, $page, 24)
            : $this->preferences->paginateRated($userId, $mediaType, $animeOnly, $page, 24);
        if ($page > $pageData->lastPage()) {
            $page = $pageData->lastPage();
            $pageData = $mode === 'favorites'
                ? $this->preferences->paginateFavorites($userId, $mediaType, $animeOnly, $page, 24)
                : $this->preferences->paginateRated($userId, $mediaType, $animeOnly, $page, 24);
        }

        $hasAnyItems = $mode === 'favorites'
            ? $this->preferences->countFavorites($userId) > 0
            : $this->preferences->countRated($userId) > 0;

        return Response::html($this->view->render('pages/preferences', [
            'title' => ($mode === 'favorites' ? 'Favoritos' : 'Avaliações') . ' — Flickary',
            'currentRoute' => 'library',
            'auth' => $this->auth,
            'csrf' => $this->csrf,
            'searchQuery' => '',
            'mode' => $mode,
            'pageData' => $pageData,
            'hasAnyItems' => $hasAnyItems,
            'typeFilter' => $typeFilter,
            'posterUrls' => $this->images->posters($pageData->items),
            'messages' => $this->session->consumeFlash(),
            'emptyDiscovery' => $hasAnyItems ? null : $this->emptyDiscovery?->page(),
            'partialCacheable' => false,
        ]));
    }

    private function detailsPath(string $mediaType, int $id): string
    {
        return ($mediaType === 'movie' ? '/filmes/' : '/series/') . $id;
    }

    private function details(string $mediaType, int $id): ?TmdbMediaDetails
    {
        try {
            $details = $mediaType === 'movie' ? $this->tmdb->movieDetails($id) : $this->tmdb->seriesDetails($id);
            return $details;
        } catch (TmdbException) {
            return null;
        }
    }

    private function preferenceFailure(string $mediaType, int $id): Response
    {
        $this->session->flash('error', 'Não foi possível salvar suas preferências agora. Tente novamente mais tarde.');
        return Response::redirect($this->detailsPath($mediaType, $id), 303);
    }

    private function ratingUnavailable(string $mediaType, int $id): Response
    {
        $this->session->flash('error', 'A avaliação fica disponível após a estreia confirmada.');
        return Response::redirect($this->detailsPath($mediaType, $id), 303);
    }
}
