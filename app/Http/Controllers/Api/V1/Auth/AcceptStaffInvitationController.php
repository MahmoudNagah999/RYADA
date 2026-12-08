<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Staff\Actions\AcceptStaffInvitationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptStaffInvitationRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;
use Knuckles\Scribe\Attributes\Unauthenticated;

#[Group('Auth', 'Register a club, authenticate, read the current user and log out.')]
class AcceptStaffInvitationController extends Controller
{
    #[Endpoint(
        'Accept a staff invitation',
        'Public endpoint. The `token` comes from the invitation link sent by email. Creates the user in the inviting club, assigns the invited role (Coach, Staff or Referee), checks the coach plan limit for a Coach, marks the invitation as accepted and returns a token. An expired, used or revoked token returns `422` with code `staff.invitation_invalid`; an already registered email returns `422` with code `staff.email_taken`; the coach plan limit returns `403` with code `plan.coaches_limit_reached`. Rate limited to 10 requests/hour per IP.'
    )]
    #[Unauthenticated]
    #[BodyParam('password_confirmation', 'string', 'Must match `password`.', true, 'secret-password')]
    #[ResponseFromFile('.scribe/responses/auth/accept-invitation-201.json', 201, description: 'The user joined the club. `meta` holds the token and its abilities.')]
    #[ResponseFromFile('.scribe/responses/auth/accept-invitation-422.json', 422, description: 'The invitation is invalid or expired, or the email is already registered.')]
    public function store(
        AcceptStaffInvitationRequest $request,
        AcceptStaffInvitationAction $action,
    ): JsonResponse {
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
