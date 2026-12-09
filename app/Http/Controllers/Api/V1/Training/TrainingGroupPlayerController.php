<?php

namespace App\Http\Controllers\Api\V1\Training;

use App\Domain\Player\Models\Player;
use App\Domain\Training\Actions\AddPlayerToTrainingGroupAction;
use App\Domain\Training\Actions\RemovePlayerFromTrainingGroupAction;
use App\Domain\Training\Models\TrainingGroup;
use App\Domain\Training\Models\TrainingGroupPlayer;
use App\Http\Requests\Training\AddTrainingGroupPlayerRequest;
use App\Http\Resources\TrainingGroupPlayerResource;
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
    'Training',
    'Training groups, their members and attendance. Reading groups needs `training_groups.view` (Owner, Staff, Coach); managing needs `training_groups.manage` (Owner, Staff); attendance needs `attendance.view` / `attendance.record` and, for a Coach, only the groups they coach. Referee has no access. A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
)]
class TrainingGroupPlayerController
{
    #[Endpoint(
        'List training group players',
        'Return the current members of the group sorted by player name. An id from another club is `404`. Permission: `training_groups.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/training-groups/players-index-200.json', 200, description: 'The group members.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `training_groups.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s group.')]
    public function index(Request $request, int $group): AnonymousResourceCollection
    {
        $model = TrainingGroup::query()->findOrFail($group);
        Gate::authorize('view', $model);

        $members = TrainingGroupPlayer::query()
            ->with('player')
            ->where('training_group_id', $model->id)
            ->get()
            ->sortBy(fn (TrainingGroupPlayer $member) => $member->player->name)
            ->values();

        return TrainingGroupPlayerResource::collection($members);
    }

    #[Endpoint(
        'Add a player to a training group',
        'Add a club player who is enrolled in the group sport. The group must be active. Repeating an existing membership returns `200`; a new membership returns `201`. Permission: `training_groups.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/training-groups/player-201.json', 201, description: 'The created group membership.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `training_groups.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s group or player.')]
    #[ResponseFromFile('.scribe/responses/training-groups/player-validation-422.json', 422, description: 'The player id is invalid for this club.')]
    #[ResponseFromFile('.scribe/responses/training-groups/group-inactive-422.json', 422, description: 'The group is inactive.')]
    #[ResponseFromFile('.scribe/responses/training-groups/player-not-enrolled-422.json', 422, description: 'The player is not enrolled in the group sport.')]
    public function store(AddTrainingGroupPlayerRequest $request, int $group, AddPlayerToTrainingGroupAction $action): JsonResponse
    {
        $model = TrainingGroup::query()->findOrFail($group);
        $player = Player::query()->findOrFail($request->integer('player_id'));

        $membership = $action->execute($model, $player)->load('player');

        return (new TrainingGroupPlayerResource($membership))
            ->response()
            ->setStatusCode($membership->wasRecentlyCreated ? 201 : 200);
    }

    #[Endpoint(
        'Remove a player from a training group',
        'Remove the player from the group. This is allowed even when the group is inactive. An unknown group, player or membership returns `404`. Permission: `training_groups.manage`.'
    )]
    #[ScribeResponse(status: 204, description: 'The player was removed; the response has no body.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `training_groups.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown group, player or membership.')]
    public function destroy(Request $request, int $group, int $player, RemovePlayerFromTrainingGroupAction $action): Response
    {
        $model = TrainingGroup::query()->findOrFail($group);
        Gate::authorize('update', $model);

        $action->execute($model, $player);

        return response()->noContent();
    }
}
