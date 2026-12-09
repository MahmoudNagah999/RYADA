<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Domain\Staff\Actions\ChangeStaffRoleAction;
use App\Domain\Staff\Actions\ListStaffAction;
use App\Domain\Staff\Actions\RemoveStaffAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\ChangeStaffRoleRequest;
use App\Http\Requests\Staff\ListStaffRequest;
use App\Http\Resources\StaffResource;
use App\Models\User;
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
class StaffController extends Controller
{
    #[Endpoint(
        'List staff',
        'Paginated list of the club users. Default sort is name ascending; `per_page` defaults to 25 and is capped at 100. Permission: `staff.view` (Owner and Staff); Coach and Referee get `403`.'
    )]
    #[ResponseFromFile('.scribe/responses/staff/index-200.json', 200, description: 'A page of club users.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `staff.view`.')]
    public function index(ListStaffRequest $request, ListStaffAction $action): AnonymousResourceCollection
    {
        /** @var User $actor */
        $actor = $request->user();

        Gate::authorize('viewAny', User::class);

        return StaffResource::collection($action->execute($actor, $request->toDto()));
    }

    #[Endpoint(
        'Change a staff role',
        'Change a staff member\'s role to `coach`, `staff` or `referee`. The Owner role cannot be assigned (`staff.owner_role_not_assignable`) or changed (`staff.cannot_change_owner_role`). Promoting a user to Coach checks the coach plan limit (`403 plan.coaches_limit_reached`). An unknown or other club\'s user is `404`. Permission: `staff.manage` (Owner only).'
    )]
    #[ResponseFromFile('.scribe/responses/staff/update-role-200.json', 200, description: 'The user with the new role.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `staff.manage` (or the coach plan limit was reached).')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s user.')]
    #[ResponseFromFile('.scribe/responses/staff/change-role-422.json', 422, description: 'The Owner role cannot be assigned or changed, or `role` failed validation.')]
    public function updateRole(
        ChangeStaffRoleRequest $request,
        int $user,
        ChangeStaffRoleAction $action,
    ): StaffResource {
        /** @var User $actor */
        $actor = $request->user();

        $staffMember = User::query()
            ->where('club_id', $actor->club_id)
            ->findOrFail($user);

        Gate::authorize('manage', $staffMember);

        $updated = $action->execute($actor, $staffMember, $request->toDto());

        return new StaffResource($updated->load('roles'));
    }

    #[Endpoint(
        'Remove a staff member',
        'Permanently remove a user from the club: deletes the tokens, notifications, roles and the user row. You cannot remove yourself (`staff.cannot_remove_self`) or an Owner (`staff.cannot_remove_owner`), and the club must keep at least one Owner (`staff.last_owner_required`). Unknown or other club\'s user is `404`. Permission: `staff.manage` (Owner only).'
    )]
    #[ScribeResponse(status: 204, description: 'No content. The user was removed.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `staff.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s user.')]
    #[ResponseFromFile('.scribe/responses/staff/remove-422.json', 422, description: 'Removing yourself, the Owner or the last Owner is not allowed.')]
    public function destroy(Request $request, int $user, RemoveStaffAction $action): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $staffMember = User::query()
            ->where('club_id', $actor->club_id)
            ->findOrFail($user);

        Gate::authorize('manage', $staffMember);

        $action->execute($actor, $staffMember);

        return response()->noContent();
    }
}
