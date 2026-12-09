<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Club\Actions\RegisterClubAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Club\RegisterClubRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;
use Knuckles\Scribe\Attributes\Unauthenticated;

#[Group('Auth', 'Register a club, authenticate, read the current user and log out.')]
class RegisterClubController extends Controller
{
    #[Endpoint(
        'Register a club',
        'Creates the club and its first user (the Owner) in one transaction, assigns the Owner role, sends a welcome notification and returns a token. The new club has no SaaS plan yet, so it is not restricted. Rate limited to 10 requests/hour per IP.'
    )]
    #[Unauthenticated]
    #[ResponseFromFile('.scribe/responses/auth/register-club-201.json', 201, description: 'The club and its Owner were created. `meta` holds the token and its abilities.')]
    #[ResponseFromFile('.scribe/responses/auth/validation-422.json', 422, description: 'Validation failed (for example, the email is already registered).')]
    public function __invoke(RegisterClubRequest $request, RegisterClubAction $action): JsonResponse
    {
        $result = $action->execute($request->toDto());

        return (new UserResource($result->user->load('club')))
            ->additional(['meta' => [
                'token' => $result->token,
                'abilities' => $result->abilities,
            ]])
            ->response()
            ->setStatusCode(201);
    }
}
