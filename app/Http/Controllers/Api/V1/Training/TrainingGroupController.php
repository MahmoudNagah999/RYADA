<?php

namespace App\Http\Controllers\Api\V1\Training;

use App\Domain\Training\Actions\CreateTrainingGroupAction;
use App\Domain\Training\Actions\ListTrainingGroupsAction;
use App\Domain\Training\Actions\UpdateTrainingGroupAction;
use App\Domain\Training\DTOs\CreateTrainingGroupData;
use App\Domain\Training\DTOs\UpdateTrainingGroupData;
use App\Domain\Training\Models\TrainingGroup;
use App\Http\Requests\Training\ListTrainingGroupsRequest;
use App\Http\Requests\Training\StoreTrainingGroupRequest;
use App\Http\Requests\Training\UpdateTrainingGroupRequest;
use App\Http\Resources\TrainingGroupResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Training',
    'Training groups, their members and attendance. Reading groups needs `training_groups.view` (Owner, Staff, Coach); managing needs `training_groups.manage` (Owner, Staff); attendance needs `attendance.view` / `attendance.record` and, for a Coach, only the groups they coach. Referee has no access. A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
)]
class TrainingGroupController
{
    #[Endpoint(
        'List training groups',
        'Return the club groups, sorted by sport and name. No pagination. Filter with `sport_id` and `is_active`. Permission: `training_groups.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/training-groups/groups-index-200.json', 200, description: 'The training groups of the club.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `training_groups.view`.')]
    #[ResponseFromFile('.scribe/responses/training-groups/query-validation-422.json', 422, description: 'A query filter has an invalid value.')]
    public function index(ListTrainingGroupsRequest $request, ListTrainingGroupsAction $action): AnonymousResourceCollection
    {
        $groups = $action->execute(
            $request->has('sport_id') ? $request->integer('sport_id') : null,
            $request->has('is_active') ? $request->boolean('is_active') : null,
        );

        return TrainingGroupResource::collection($groups);
    }

    #[Endpoint(
        'Create a training group',
        'Create a group for an active sport the club offers. The optional coach must be a Coach in this club. Schedules must not overlap. Rule errors include `training_group.sport_not_offered`, `sport.inactive`, `training_group.name_taken`, `training_group.coach_invalid`, `training_group.schedule_invalid` and `training_group.schedule_overlap`. Permission: `training_groups.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/training-groups/group-201.json', 201, description: 'The created training group.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `training_groups.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/validation-422.json', 422, description: 'Example request-validation error; business-rule failures also return `422`.')]
    public function store(StoreTrainingGroupRequest $request, CreateTrainingGroupAction $action): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $group = $action->execute(new CreateTrainingGroupData(
            clubId: $user->club_id,
            sportId: $request->integer('sport_id'),
            name: $request->string('name')->toString(),
            coachId: $request->coachId(),
            schedules: $request->scheduleSlots(),
            isActive: $request->has('is_active') ? $request->boolean('is_active') : true,
        ));

        return (new TrainingGroupResource($group->load(['sport', 'coach', 'schedules'])))
            ->response()
            ->setStatusCode(201);
    }

    #[Endpoint(
        'Get a training group',
        'Return one group from the current club. An id from another club is `404`. Permission: `training_groups.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/training-groups/group-200.json', 200, description: 'The training group.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `training_groups.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s group.')]
    public function show(Request $request, int $group): TrainingGroupResource
    {
        $model = TrainingGroup::query()->with(['sport', 'coach', 'schedules'])->findOrFail($group);
        Gate::authorize('view', $model);

        return new TrainingGroupResource($model);
    }

    #[Endpoint(
        'Update a training group',
        'Replace the group name, coach, active flag and full weekly schedule. The sport never changes (`sport_id` is prohibited). An id from another club is `404`. Permission: `training_groups.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/training-groups/group-200.json', 200, description: 'The updated training group.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `training_groups.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s group.')]
    #[ResponseFromFile('.scribe/responses/errors/validation-422.json', 422, description: 'Example request-validation error; business-rule failures also return `422`.')]
    public function update(UpdateTrainingGroupRequest $request, int $group, UpdateTrainingGroupAction $action): TrainingGroupResource
    {
        $model = TrainingGroup::query()->with('schedules')->findOrFail($group);

        $updated = $action->execute($model, new UpdateTrainingGroupData(
            name: $request->string('name')->toString(),
            coachId: $request->coachId(),
            isActive: $request->boolean('is_active'),
            schedules: $request->scheduleSlots(),
        ));

        return new TrainingGroupResource($updated->load(['sport', 'coach', 'schedules']));
    }
}
