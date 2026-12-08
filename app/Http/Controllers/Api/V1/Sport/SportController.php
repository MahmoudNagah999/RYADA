<?php

namespace App\Http\Controllers\Api\V1\Sport;

use App\Domain\Sport\Cache\SportCatalog;
use App\Http\Resources\SportResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Sports',
    'The global sports catalog, managed by the platform super-admin. Clubs pick from this list when they attach a sport or enroll a player.'
)]
class SportController
{
    #[Endpoint(
        'List sports catalog',
        'Return the active sports in the global catalog, used to pick a `sport_id`. Names are translated with the request locale. Permission: `club.view`. A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
    )]
    #[ResponseFromFile('.scribe/responses/sports/index-200.json', 200, description: 'The active sports.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    public function index(Request $request, SportCatalog $catalog): AnonymousResourceCollection
    {
        Gate::authorize('view', $request->user()->club);

        return SportResource::collection($catalog->active());
    }
}
