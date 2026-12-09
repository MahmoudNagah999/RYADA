<?php

namespace App\Http\Controllers\Api\V1\Club;

use App\Domain\Club\Actions\UpdateClubProfileAction;
use App\Domain\Club\DTOs\UpdateClubProfileData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Club\UpdateClubProfileRequest;
use App\Http\Resources\ClubResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Club',
    'Read and update the club profile, manage its logo and the sports it offers. The club comes from the token. Reading needs `club.view` (all roles); writing needs `club.update` (Owner only). A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
)]
class ClubController extends Controller
{
    #[Endpoint(
        'Get club profile',
        'Return the club of the authenticated user. Permission: `club.view` (Owner, Staff, Coach and Referee).'
    )]
    #[ResponseFromFile('.scribe/responses/club/show-200.json', 200, description: 'The club of the authenticated user.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    public function show(Request $request): ClubResource
    {
        $club = $request->user()->club;

        Gate::authorize('view', $club);

        return new ClubResource($club);
    }

    #[Endpoint(
        'Update club profile',
        'Replace the club profile. Optional fields sent as `null` are cleared. `slug`, `status` and `logo_path` cannot be changed here (the slug is stable; the logo has its own endpoints). Permission: `club.update` (Owner only).'
    )]
    #[ResponseFromFile('.scribe/responses/club/update-200.json', 200, description: 'The updated club.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `club.update` (only the Owner has it).')]
    #[ResponseFromFile('.scribe/responses/errors/validation-422.json', 422, description: 'Validation failed.')]
    public function update(UpdateClubProfileRequest $request, UpdateClubProfileAction $action): ClubResource
    {
        $club = $request->user()->club;

        Gate::authorize('update', $club);

        $club = $action->execute($club, UpdateClubProfileData::fromArray($request->validated()));

        return new ClubResource($club);
    }
}
