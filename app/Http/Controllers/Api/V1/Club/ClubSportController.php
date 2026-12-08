<?php

namespace App\Http\Controllers\Api\V1\Club;

use App\Domain\Sport\Actions\AttachSportToClubAction;
use App\Domain\Sport\Actions\DetachSportFromClubAction;
use App\Domain\Sport\Cache\ClubSportList;
use App\Domain\Sport\DTOs\ClubSportView;
use App\Domain\Sport\Models\Sport;
use App\Http\Requests\Club\AttachClubSportRequest;
use App\Http\Resources\ClubSportResource;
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
    'Club',
    'Read and update the club profile, manage its logo and the sports it offers. The club comes from the token. Reading needs `club.view` (all roles); writing needs `club.update` (Owner only). A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
)]
class ClubSportController
{
    #[Endpoint(
        'List club sports',
        'Return the sports the club offers, sorted by slug. The list is cached per club for one hour; names and active flags come from the global catalog. Permission: `club.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/club/sports-index-200.json', 200, description: 'The sports the club offers.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    public function index(Request $request, ClubSportList $list): AnonymousResourceCollection
    {
        Gate::authorize('view', $request->user()->club);

        return ClubSportResource::collection($list->forCurrentClub());
    }

    #[Endpoint(
        'Attach a sport to the club',
        'Add a sport from the global catalog to the club. Idempotent: an already attached sport returns `200` with the existing row, a new one returns `201`. An inactive sport is rejected with `422 sport.inactive`. Permission: `club.update` (Owner only).'
    )]
    #[ResponseFromFile('.scribe/responses/club/sport-attached.json', 201, description: 'The sport was newly attached.')]
    #[ResponseFromFile('.scribe/responses/club/sport-attached.json', 200, description: 'The sport was already attached; the existing row is returned.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `club.update` (only the Owner has it).')]
    #[ResponseFromFile('.scribe/responses/errors/sport-inactive-422.json', 422, description: 'The sport is not available, or `sport_id` failed validation.')]
    public function store(AttachClubSportRequest $request, AttachSportToClubAction $action): JsonResponse
    {
        $club = $request->user()->club;
        $sport = Sport::query()->findOrFail($request->integer('sport_id'));

        $clubSport = $action->execute($club, $sport)->load('sport');

        return (new ClubSportResource(ClubSportView::fromModel($clubSport)))
            ->response()
            ->setStatusCode($clubSport->wasRecentlyCreated ? 201 : 200);
    }

    #[Endpoint(
        'Detach a sport from the club',
        'Remove a sport from the club. Fails with `422` while players are still enrolled (`player.sport_has_enrollments`), an active membership plan exists (`membership_plan.sport_has_active_plans`) or an active training group exists (`training_group.sport_has_groups`). An unknown or other club\'s sport is `404`. Permission: `club.update` (Owner only).'
    )]
    #[ScribeResponse(status: 204, description: 'No content. The sport was detached.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `club.update` (only the Owner has it).')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'The club does not offer this sport.')]
    #[ResponseFromFile('.scribe/responses/errors/sport-has-dependencies-422.json', 422, description: 'The sport still has enrollments, active membership plans or active training groups.')]
    public function destroy(Request $request, int $sport, DetachSportFromClubAction $action): Response
    {
        $club = $request->user()->club;
        Gate::authorize('update', $club);

        $action->execute($club, $sport);

        return response()->noContent();
    }
}
