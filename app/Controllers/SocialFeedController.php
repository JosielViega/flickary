<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Media\TmdbSnapshotImageService;
use App\Social\FollowStore;
use App\Social\SocialActivityLikeResult;
use App\Social\SocialActivityLikeStore;
use App\Social\SocialFeedReader;

final class SocialFeedController
{
    private const PER_PAGE = 30;

    public function __construct(
        private readonly View $view,
        private readonly Auth $auth,
        private readonly Csrf $csrf,
        private readonly SocialFeedReader $feed,
        private readonly FollowStore $follows,
        private readonly SocialActivityLikeStore $likes,
        private readonly TmdbSnapshotImageService $images,
    ) {
    }

    public function like(Request $request, string $id): Response
    {
        $userId = $this->auth->id();
        if ($userId === null) {
            return Response::redirect('/login', 303);
        }
        if (!$this->csrf->verify($request->input('_token'))) {
            return Response::html('A sessão de formulário expirou.', 403);
        }
        $historyId = $this->historyId($id);
        if ($historyId === null) {
            return $this->notFound($id);
        }

        $result = $this->likes->likeVisibleActivity($userId, $historyId);
        if ($result === SocialActivityLikeResult::Hidden) {
            return $this->notFound($id);
        }

        return Response::redirect($this->socialLocation($request->input('page')), 303);
    }

    public function unlike(Request $request, string $id): Response
    {
        $userId = $this->auth->id();
        if ($userId === null) {
            return Response::redirect('/login', 303);
        }
        if (!$this->csrf->verify($request->input('_token'))) {
            return Response::html('A sessão de formulário expirou.', 403);
        }
        $historyId = $this->historyId($id);
        if ($historyId === null) {
            return $this->notFound($id);
        }

        $this->likes->unlike($userId, $historyId);

        return Response::redirect($this->socialLocation($request->input('page')), 303);
    }

    public function index(Request $request): Response
    {
        $userId = $this->auth->id();
        if ($userId === null) {
            return Response::redirect('/login', 303);
        }

        $page = $this->page($request->query('page', 1));
        $activities = $this->feed->paginateForViewer($userId, $page, self::PER_PAGE);

        return Response::html($this->view->render('pages/social-feed', [
            'title' => 'Social · Flickary',
            'currentRoute' => 'social',
            'auth' => $this->auth,
            'csrf' => $this->csrf,
            'activities' => $activities,
            'followsAnyone' => $this->follows->countFollowing($userId) > 0,
            'posterUrls' => $this->posterUrls($activities->items),
            'partialCacheable' => false,
        ]));
    }

    /** @param list<\App\Social\SocialActivity> $activities */
    private function posterUrls(array $activities): array
    {
        $urls = [];
        foreach ($activities as $activity) {
            $url = $this->images->poster($activity->posterPath);
            if ($url !== null) {
                $urls[$activity->historyId] = $url;
            }
        }

        return $urls;
    }

    private function page(mixed $value): int
    {
        $page = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);

        return $page === false ? 1 : (int) $page;
    }

    private function historyId(string $value): ?int
    {
        if ($value === '' || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : (int) $id;
    }

    private function socialLocation(mixed $page): string
    {
        $parsed = filter_var($page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);

        return $parsed === false ? '/social' : '/social?page=' . (int) $parsed;
    }

    private function notFound(string $id): Response
    {
        return Response::html($this->view->render('pages/404', [
            'title' => 'Atividade não encontrada',
            'path' => '/social/atividades/' . $id,
            'currentRoute' => 'social',
            'auth' => $this->auth,
            'csrf' => $this->csrf,
            'partialCacheable' => false,
        ]), 404);
    }
}
