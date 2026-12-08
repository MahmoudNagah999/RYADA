<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Auth\Actions\LoginAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response as ScribeResponse;
use Knuckles\Scribe\Attributes\ResponseFromFile;
use Knuckles\Scribe\Attributes\Unauthenticated;

#[Group('Auth', 'Register a club, authenticate, read the current user and log out.')]
class AuthController extends Controller
{
    #[Endpoint(
        'Log in',
        'Exchange an email and password for a Sanctum token. Optional `abilities` (`read` and/or `write`) limit what the token can do; omit them to get a full-access token (`*`). Wrong password and unknown email both return `401` with code `auth.invalid_credentials` (no user enumeration). Rate limited to 5 requests/min per email and IP, and 20 requests/min per IP.'
    )]
    #[Unauthenticated]
    #[ResponseFromFile('.scribe/responses/auth/login-200.json', 200, description: 'Authenticated. `data` is the user, `meta` holds the token and its abilities.')]
    #[ResponseFromFile('.scribe/responses/auth/login-401.json', 401, description: 'Wrong email or password.')]
    #[ResponseFromFile('.scribe/responses/auth/validation-422.json', 422, description: 'Validation failed.')]
    public function login(LoginRequest $request, LoginAction $action): UserResource
    {
        $result = $action->execute($request->toDto());

        return (new UserResource($result->user->load('club')))
            ->additional(['meta' => [
                'token' => $result->token,
                'abilities' => $result->abilities,
            ]]);
    }

    #[Endpoint(
        'Log out',
        'Revoke the token used for this request. Allowed for any valid token, whatever its abilities or club. Returns `204` with no content.'
    )]
    #[ScribeResponse(status: 204, description: 'No content. The token used for this request is revoked.')]
    #[ResponseFromFile('.scribe/responses/auth/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    #[Endpoint(
        'Current user',
        'Return the authenticated user and their club. Works even when the club is suspended or its SaaS plan has expired; a token whose user has no club gets `403` with code `tenant.no_club`.'
    )]
    #[ResponseFromFile('.scribe/responses/auth/me-200.json', 200, description: 'The authenticated user.')]
    #[ResponseFromFile('.scribe/responses/auth/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/auth/me-403.json', 403, description: 'The user is not linked to a club.')]
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('club'));
    }
}
