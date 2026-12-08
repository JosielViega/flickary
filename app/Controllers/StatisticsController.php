<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\View;
use App\Media\UserMediaStatus;
use App\Personal\PersonalEmptyDiscoveryService;
use App\Statistics\StatisticsReader;

final class StatisticsController
{
    public function __construct(
        private readonly View $view,
        private readonly Auth $auth,
        private readonly Csrf $csrf,
        private readonly StatisticsReader $statistics,
        private readonly ?PersonalEmptyDiscoveryService $emptyDiscovery = null,
    ) {
    }

    public function index(): Response
    {
        $userId = $this->auth->id();
        if ($userId === null) {
            return Response::redirect('/login', 303);
        }

        $statistics = $this->statistics->readForUser($userId, date('Y-m-d'));

        return Response::html($this->view->render('pages/statistics', [
            'title' => 'Estatísticas — Flickary',
            'currentRoute' => 'statistics',
            'auth' => $this->auth,
            'csrf' => $this->csrf,
            'searchQuery' => '',
            'statistics' => $statistics,
            'statusOptions' => UserMediaStatus::options(),
            'emptyDiscovery' => $statistics->hasAnyData() ? null : $this->emptyDiscovery?->page(),
            'partialCacheable' => false,
        ]));
    }
}
