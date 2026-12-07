<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Administration\AdminAccess;
use App\Authentication\ConnectedProviderReader;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Profiles\ProfileStore;
use App\Profiles\ProfileUpdater;
use App\Profiles\ProfilePresentationService;
use App\Social\FollowStore;
use App\Social\FollowRequestStore;
use App\Core\PublicUrl;

final class ProfileController
{
    public function __construct(
        private readonly View $view,
        private readonly Auth $auth,
        private readonly Csrf $csrf,
        private readonly Session $session,
        private readonly ProfileStore $profiles,
        private readonly ConnectedProviderReader $providers,
        private readonly bool $facebookEnabled,
        private readonly ProfileUpdater $profileUpdater,
        private readonly FollowRequestStore $followRequests,
        private readonly ?AdminAccess $admins = null,
        private readonly ?ProfilePresentationService $presentation = null,
        private readonly ?FollowStore $follows = null,
        private readonly ?PublicUrl $publicUrl = null,
    ) {
    }

    public function show(): Response
    {
        $resolved = $this->resolveAuthenticatedProfile();
        if ($resolved instanceof Response) {
            return $resolved;
        }

        [$userId, $profile] = $resolved;

        return $this->page(
            $userId,
            $profile,
            providers: $this->providers->providersForUser($userId),
            messages: $this->session->consumeFlash(),
            pendingRequestCount: $this->followRequests->countIncoming($userId),
            isAdmin: $this->admins?->isAdmin($userId) === true,
        );
    }

    public function update(Request $request): Response
    {
        $resolved = $this->resolveAuthenticatedProfile(303);
        if ($resolved instanceof Response) {
            return $resolved;
        }

        [$userId, $profile] = $resolved;

        if (!$this->csrf->verify($request->input('_token'))) {
            return $this->page(
                $userId,
                $profile,
                errors: ['form' => 'Sua sessão de formulário expirou. Atualize a página e tente novamente.'],
                providers: $this->providers->providersForUser($userId),
                pendingRequestCount: $this->followRequests->countIncoming($userId),
                status: 403,
            );
        }

        [$form, $errors] = $this->validatedForm($request);
        if ($errors !== []) {
            return $this->page(
                $userId,
                $profile,
                form: $form,
                errors: $errors,
                providers: $this->providers->providersForUser($userId),
                pendingRequestCount: $this->followRequests->countIncoming($userId),
                status: 422,
            );
        }

        $this->profileUpdater->update(
            $userId, $form['display_name'], $form['bio'],
            (bool) $profile['is_private'], $form['is_private'],
            $form['share_watch_activity'],
        );
        $this->session->flash('success', 'Perfil atualizado com sucesso.');

        return Response::redirect('/perfil', 303);
    }

    private function resolveAuthenticatedProfile(int $redirectStatus = 302): array|Response
    {
        $userId = $this->auth->id();
        if ($userId === null) {
            return Response::redirect('/login', $redirectStatus);
        }

        $profile = $this->profiles->findByUserId($userId);
        if ($profile === null) {
            $this->auth->logout();
            $this->session->flash('error', 'Não foi possível recuperar seu perfil. Entre novamente para continuar.');

            return Response::redirect('/login', $redirectStatus);
        }

        return [$userId, $this->presentableProfile($profile)];
    }

    private function validatedForm(Request $request): array
    {
        $errors = [];
        $displayNameInput = $request->input('display_name');
        $displayName = is_string($displayNameInput) ? trim($displayNameInput) : '';
        if ($displayName === '') {
            $errors['display_name'] = 'Informe seu nome de exibição.';
        } elseif ($this->length($displayName) > 100) {
            $errors['display_name'] = 'O nome de exibição deve ter no máximo 100 caracteres.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/u', $displayName) === 1) {
            $errors['display_name'] = 'O nome de exibição contém caracteres não permitidos.';
        }

        $bioInput = $request->input('bio');
        $bio = is_string($bioInput) ? trim(str_replace(["\r\n", "\r"], "\n", $bioInput)) : '';
        if (!is_string($bioInput)) {
            $errors['bio'] = 'A bio deve ser um texto válido.';
        } elseif ($this->length($bio) > 500) {
            $errors['bio'] = 'A bio deve ter no máximo 500 caracteres.';
        } elseif (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $bio) === 1) {
            $errors['bio'] = 'A bio contém caracteres não permitidos.';
        }

        return [[
            'display_name' => $displayName,
            'bio' => $bio === '' ? null : $bio,
            'is_private' => $request->input('is_private') === '1',
            'share_watch_activity' => $request->input('share_watch_activity') === '1',
        ], $errors];
    }

    private function presentableProfile(array $profile): array
    {
        $createdAt = null;
        $createdAtValue = $profile['created_at'] ?? null;
        if (is_string($createdAtValue) && $createdAtValue !== '') {
            try {
                $createdAt = (new \DateTimeImmutable($createdAtValue))->format('Y-m-d');
            } catch (\Throwable) {
                // A data é metadado auxiliar; uma inconsistência não deve derrubar o perfil.
            }
        }

        return [
            'username' => (string) ($profile['username'] ?? ''),
            'display_name' => (string) ($profile['display_name'] ?? ''),
            'bio' => is_string($profile['bio'] ?? null) ? $profile['bio'] : null,
            'avatar_url' => $this->safeHttpsUrl($profile['avatar_url'] ?? null),
            'cover_url' => $this->safeHttpsUrl($profile['cover_url'] ?? null),
            'is_private' => (bool) ($profile['is_private'] ?? false),
            'share_watch_activity' => (bool) ($profile['share_watch_activity'] ?? false),
            'share_watch_activity_since' => is_string($profile['share_watch_activity_since'] ?? null)
                ? $profile['share_watch_activity_since']
                : null,
            'created_at' => $createdAt,
        ];
    }

    private function safeHttpsUrl(mixed $value): ?string
    {
        if (!is_string($value) || strlen($value) > 2048 || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return strtolower((string) parse_url($value, PHP_URL_SCHEME)) === 'https' ? $value : null;
    }

    private function page(
        int $userId,
        array $profile,
        ?array $form = null,
        array $errors = [],
        array $messages = [],
        array $providers = [],
        int $pendingRequestCount = 0,
        bool $isAdmin = false,
        int $status = 200,
    ): Response {
        $presentation = $this->presentation?->forUser($userId);
        $publicPath = '/u/' . rawurlencode((string) $profile['username']);
        $publicUrl = $this->publicUrl?->forPath($publicPath) ?? $publicPath;

        return Response::html($this->view->render('pages/profile', [
            'title' => 'Seu perfil · Flickary',
            'currentRoute' => 'profile',
            'auth' => $this->auth,
            'csrf' => $this->csrf,
            'profile' => $profile,
            'form' => $form ?? [
                'display_name' => $profile['display_name'],
                'bio' => $profile['bio'],
                'is_private' => $profile['is_private'],
                'share_watch_activity' => $profile['share_watch_activity'],
            ],
            'errors' => $errors,
            'messages' => $messages,
            'connectedProviders' => $providers,
            'facebookEnabled' => $this->facebookEnabled,
            'pendingRequestCount' => $pendingRequestCount,
            'isAdmin' => $isAdmin,
            'followersCount' => $this->follows?->countFollowers($userId) ?? 0,
            'followingCount' => $this->follows?->countFollowing($userId) ?? 0,
            'statistics' => $presentation?->statistics,
            'favorites' => $presentation?->favorites ?? [],
            'posterUrls' => $presentation?->posterUrls ?? [],
            'shareData' => [
                'title' => (string) $profile['display_name'] . ' (@' . (string) $profile['username'] . ') · Flickary',
                'text' => 'Conheça minha jornada no Flickary.',
                'url' => $publicUrl,
            ],
            'hasShareActions' => true,
            'partialCacheable' => false,
        ]), $status);
    }

    private function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }
}
