<?php

namespace App\Http\Controllers\Runs;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Runs\RunShare;
use App\Services\Runs\RunSharePresenter;
use App\Services\Runs\RunShares;

/**
 * A shared run at its public link. No session and no API key: the token in
 * the URL is the key. A link that is unknown, revoked or expired answers 404,
 * so a stranger can't tell which tokens once worked.
 */
class PublicRunShareController extends Controller
{
    public function __construct(
        private readonly RunShares $shares,
        private readonly RunSharePresenter $presenter,
    ) {}

    /**
     * The run as the link shows it, counted as a view.
     */
    public function show(string $token)
    {
        $share = $this->available($token);

        RunShare::query()->whereKey($share->id)->increment('view_count', 1, ['last_viewed_at' => now()]);

        return ApiResponse::success(['run' => $this->presenter->present($share)]);
    }

    /**
     * The link's preview card, for the server that renders the page's HTML
     * to put in its head. Not counted as a view.
     */
    public function meta(string $token)
    {
        return ApiResponse::success(['meta' => $this->presenter->meta($this->available($token))]);
    }

    private function available(string $token): RunShare
    {
        $share = $this->shares->findActive($token);

        abort_if($share === null || $share->run === null, 404);

        return $share;
    }
}
