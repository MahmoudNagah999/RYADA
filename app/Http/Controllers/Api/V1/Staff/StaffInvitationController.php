<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Domain\Club\Models\Club;
use App\Domain\Staff\Actions\InviteStaffAction;
use App\Domain\Staff\Actions\RevokeStaffInvitationAction;
use App\Domain\Staff\Models\StaffInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\InviteStaffRequest;
use App\Http\Resources\StaffInvitationResource;
use App\Models\User;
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
    'Staff',
    'Manage the club users and invitations. Only the Owner can invite, change roles and remove staff (`staff.manage`); Staff can list staff and invitations (`staff.view`); Coach and Referee have no staff access. A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
)]
class StaffInvitationController extends Controller
{
    #[Endpoint(
        'List pending invitations',
        'Paginated list (25 per page) of invitations that are not accepted, not revoked and not expired, newest first. Permission: `staff.view` (Owner and Staff).'
    )]
    #[ResponseFromFile('.scribe/responses/staff/invitations-index-200.json', 200, description: 'A page of pending invitations.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `staff.view`.')]
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('viewAny', StaffInvitation::class);

        $invitations = StaffInvitation::query()
            ->where('club_id', $actor->club_id)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25);

        return StaffInvitationResource::collection($invitations);
    }

    #[Endpoint(
        'Invite a staff member',
        'Invite a `coach`, `staff` or `referee` by email. The plain token is sent only in the invitation link and stored as a SHA-256 hash; the email uses the recipient locale. A registered email returns `422 staff.email_taken`; the Owner role cannot be invited (`422 staff.owner_role_not_assignable`); a live pending invitation for the same email returns `409 staff.invitation_pending`, and a new invitation replaces an expired one. Permission: `staff.manage` (Owner only).'
    )]
    #[ResponseFromFile('.scribe/responses/staff/invitation-201.json', 201, description: 'The pending invitation.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `staff.manage`.')]
    #[ResponseFromFile('.scribe/responses/staff/invite-409.json', 409, description: 'A live pending invitation already exists for this email.')]
    #[ResponseFromFile('.scribe/responses/staff/invite-422.json', 422, description: 'The email is already registered, the Owner role was requested, or validation failed.')]
    public function store(InviteStaffRequest $request, InviteStaffAction $action): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('create', StaffInvitation::class);

        $club = Club::query()->findOrFail($actor->club_id);
        $invitation = $action->execute($club, $actor, $request->toDto());

        return (new StaffInvitationResource($invitation))
            ->response()
            ->setStatusCode(201);
    }

    #[Endpoint(
        'Revoke an invitation',
        'Revoke a pending invitation. Revoking an already revoked invitation is a no-op (`204`); an accepted invitation or another club\'s invitation is `404`. Permission: `staff.manage` (Owner only).'
    )]
    #[ScribeResponse(status: 204, description: 'No content. The invitation is revoked.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `staff.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown, accepted or other club\'s invitation.')]
    public function destroy(
        Request $request,
        int $invitation,
        RevokeStaffInvitationAction $action,
    ): Response {
        /** @var User $actor */
        $actor = $request->user();

        $staffInvitation = StaffInvitation::query()
            ->where('club_id', $actor->club_id)
            ->findOrFail($invitation);

        Gate::authorize('manage', $staffInvitation);

        $action->execute($actor, $staffInvitation);

        return response()->noContent();
    }
}
