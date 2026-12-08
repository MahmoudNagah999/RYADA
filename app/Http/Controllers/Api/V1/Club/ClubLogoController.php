<?php

namespace App\Http\Controllers\Api\V1\Club;

use App\Domain\Club\Actions\RemoveClubLogoAction;
use App\Domain\Club\Actions\UpdateClubLogoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Club\UpdateClubLogoRequest;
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
class ClubLogoController extends Controller
{
    #[Endpoint(
        'Upload club logo',
        'Upload a new logo as a multipart file named `logo`. The file is stored first and the database is updated in a transaction; the old file is deleted after the commit. Allowed types: jpg, jpeg, png, webp; max 2 MB; SVG is rejected. Permission: `club.update` (Owner only).'
    )]
    #[ResponseFromFile('.scribe/responses/club/logo-upload-200.json', 200, description: 'The club with its new `logo_url`.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `club.update` (only the Owner has it).')]
    #[ResponseFromFile('.scribe/responses/errors/validation-422.json', 422, description: 'Validation failed (wrong type, too large or missing file).')]
    public function store(UpdateClubLogoRequest $request, UpdateClubLogoAction $action): ClubResource
    {
        $club = $request->user()->club;

        Gate::authorize('update', $club);

        return new ClubResource($action->execute($club, $request->file('logo')));
    }

    #[Endpoint(
        'Remove club logo',
        'Remove the current logo and return the club with `logo_url` set to `null`. It is a no-op when there is no logo. Permission: `club.update` (Owner only).'
    )]
    #[ResponseFromFile('.scribe/responses/club/logo-removed-200.json', 200, description: 'The club without a logo.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `club.update` (only the Owner has it).')]
    public function destroy(Request $request, RemoveClubLogoAction $action): ClubResource
    {
        $club = $request->user()->club;

        Gate::authorize('update', $club);

        return new ClubResource($action->execute($club));
    }
}
