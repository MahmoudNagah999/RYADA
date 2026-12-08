<?php

namespace App\Http\Controllers\Api\V1\Player;

use App\Domain\Player\Actions\CreatePlayerAction;
use App\Domain\Player\Actions\DeletePlayerAction;
use App\Domain\Player\Actions\ListPlayersAction;
use App\Domain\Player\Actions\UpdatePlayerAction;
use App\Domain\Player\Models\Player;
use App\Http\Controllers\Controller;
use App\Http\Requests\Player\ListPlayersRequest;
use App\Http\Requests\Player\StorePlayerRequest;
use App\Http\Requests\Player\UpdatePlayerRequest;
use App\Http\Resources\PlayerResource;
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
class PlayerController extends Controller
{
    #[Endpoint(
        'List players',
        'Paginated players of the club with filters and sorting. Default sort is `name`; `per_page` defaults to 25 and is capped at 100. Permission: `players.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/players/index-200.json', 200, description: 'A page of players.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `players.view`.')]
    public function index(ListPlayersRequest $request, ListPlayersAction $action): AnonymousResourceCollection
    {
        return PlayerResource::collection($action->execute($request->toData()));
    }

    #[Endpoint(
        'Create a player',
        'Create a player in the club. When `national_id` is given, `birth_date` and `gender` are derived from it and a conflicting value is rejected (`player.national_id_mismatch`); without it, both fields are required (`player.birth_data_required`). The SaaS player limit is checked inside a transaction (`403 plan.players_limit_reached`). Permission: `players.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/players/store-201.json', 201, description: 'The created player.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `players.manage` (or the player plan limit was reached).')]
    #[ResponseFromFile('.scribe/responses/players/create-422.json', 422, description: 'Validation failed, the national ID is invalid, mismatched or already used in the club, or birth data is missing.')]
    public function store(StorePlayerRequest $request, CreatePlayerAction $action): JsonResponse
    {
        $user = $request->user();

        $player = $action->execute($user->club, $request->toData());

        return (new PlayerResource($player))
            ->response()
            ->setStatusCode(201);
    }

    #[Endpoint(
        'Get a player',
        'Return one player of the club. An id that belongs to another club is `404`. Permission: `players.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/players/show-200.json', 200, description: 'The player.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `players.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s player.')]
    public function show(Request $request, int $player): PlayerResource
    {
        // Not implicit binding: the club scope needs CurrentClub, set by the tenant middleware.
        $model = Player::query()->findOrFail($player);

        Gate::authorize('view', $model);

        return new PlayerResource($model);
    }

    #[Endpoint(
        'Update a player',
        'Replace the player data. The national ID rules are the same as on create. An id that belongs to another club is `404`. Permission: `players.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/players/update-200.json', 200, description: 'The updated player.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `players.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s player.')]
    #[ResponseFromFile('.scribe/responses/players/create-422.json', 422, description: 'Validation failed or the national ID rules were violated.')]
    public function update(UpdatePlayerRequest $request, UpdatePlayerAction $action): PlayerResource
    {
        return new PlayerResource($action->execute($request->player(), $request->toData()));
    }

    #[Endpoint(
        'Delete a player',
        'Hard delete. The player\'s sport enrollments are deleted with it; a player who has any subscription (in any status) cannot be deleted (`422 player.has_subscriptions`). An id that belongs to another club is `404`. Permission: `players.manage`.'
    )]
    #[ScribeResponse(status: 204, description: 'No content. The player was deleted.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `players.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s player.')]
    #[ResponseFromFile('.scribe/responses/players/delete-422.json', 422, description: 'The player has subscriptions and cannot be deleted.')]
    public function destroy(Request $request, int $player, DeletePlayerAction $action): Response
    {
        $model = Player::query()->findOrFail($player);

        Gate::authorize('delete', $model);

        $action->execute($model);

        return response()->noContent();
    }
}
