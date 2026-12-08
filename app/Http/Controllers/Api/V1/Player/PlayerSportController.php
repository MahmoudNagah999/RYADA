<?php

namespace App\Http\Controllers\Api\V1\Player;

use App\Domain\Player\Models\Player;
use App\Domain\Sport\Actions\EnrollPlayerInSportAction;
use App\Domain\Sport\Actions\UnenrollPlayerFromSportAction;
use App\Domain\Sport\Models\PlayerSport;
use App\Domain\Sport\Models\Sport;
use App\Http\Requests\Player\EnrollPlayerSportRequest;
use App\Http\Resources\PlayerSportResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Players',
    'Manage players and their sport enrollments. Reading needs `players.view` (Owner, Staff, Coach); writing needs `players.manage` (Owner, Staff, Coach); Referee has no access. A player counts once toward the SaaS player limit even when enrolled in several sports. A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
)]
class PlayerSportController
{
    #[Endpoint(
        'List a player\'s sports',
        'Return the sports the player is enrolled in, sorted by slug. An id that belongs to another club is `404`. Permission: `players.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/players/sports-index-200.json', 200, description: 'The sports of the player.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `players.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s player.')]
    public function index(Request $request, int $player): AnonymousResourceCollection
    {
        $model = Player::query()->findOrFail($player);
        Gate::authorize('view', $model);

        $enrollments = PlayerSport::query()
            ->with('sport')
            ->where('player_id', $model->id)
            ->get()
            ->sortBy(fn (PlayerSport $enrollment) => $enrollment->sport->slug)
            ->values();

        return PlayerSportResource::collection($enrollments);
    }

    #[Endpoint(
        'Enroll a player in a sport',
        'Enroll the player in a sport the club offers and that is active. Idempotent: enrolling again returns `200` with the existing row, a new enrollment returns `201`. A sport the club does not offer returns `422 player.sport_not_offered`; an inactive sport returns `422 sport.inactive`. Permission: `players.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/players/sport-enrolled.json', 201, description: 'The player was newly enrolled.')]
    #[ResponseFromFile('.scribe/responses/players/sport-enrolled.json', 200, description: 'The player was already enrolled; the existing row is returned.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `players.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s player.')]
    #[ResponseFromFile('.scribe/responses/players/enroll-422.json', 422, description: 'The sport is not offered by the club, is inactive, or `sport_id` failed validation.')]
    public function store(EnrollPlayerSportRequest $request, int $player, EnrollPlayerInSportAction $action): JsonResponse
    {
        $model = Player::query()->findOrFail($player);
        $sport = Sport::query()->findOrFail($request->integer('sport_id'));

        $enrollment = $action->execute($model, $sport)->load('sport');

        return (new PlayerSportResource($enrollment))
            ->response()
            ->setStatusCode($enrollment->wasRecentlyCreated ? 201 : 200);
    }

    #[Endpoint(
        'Unenroll a player from a sport',
        'Remove a sport enrollment. It is blocked while the player is still in a training group of that sport (`422 player.sport_has_groups`). A player who is not enrolled in the sport, or an id from another club, is `404`. Permission: `players.manage`.'
    )]
    #[ScribeResponse(status: 204, description: 'No content. The enrollment was removed.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `players.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown player, sport or enrollment.')]
    #[ResponseFromFile('.scribe/responses/players/unenroll-422.json', 422, description: 'The player is still in a training group of this sport.')]
    public function destroy(Request $request, int $player, int $sport, UnenrollPlayerFromSportAction $action): Response
    {
        $model = Player::query()->findOrFail($player);
        Gate::authorize('update', $model);

        $action->execute($model, $sport);

        return response()->noContent();
    }
}
