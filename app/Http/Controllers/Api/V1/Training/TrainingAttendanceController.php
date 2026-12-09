<?php

namespace App\Http\Controllers\Api\V1\Training;

use App\Domain\Training\Actions\ListTrainingAttendanceAction;
use App\Domain\Training\Actions\RecordTrainingAttendanceAction;
use App\Domain\Training\DTOs\RecordAttendanceData;
use App\Domain\Training\Models\TrainingGroup;
use App\Http\Requests\Training\ListTrainingAttendanceRequest;
use App\Http\Requests\Training\RecordAttendanceRequest;
use App\Http\Resources\TrainingAttendanceResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Training',
    'Training groups, their members and attendance. Reading groups needs `training_groups.view` (Owner, Staff, Coach); managing needs `training_groups.manage` (Owner, Staff); attendance needs `attendance.view` / `attendance.record` and, for a Coach, only the groups they coach. Referee has no access. A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
)]
class TrainingAttendanceController
{
    #[Endpoint(
        'Get training attendance',
        'Return the group\'s current members sorted by name, each with attendance for the requested date or `null`. Former members are not included. Permission: `attendance.view`; a Coach can only view groups they coach.'
    )]
    #[ResponseFromFile('.scribe/responses/training-groups/attendance-200.json', 200, description: 'The attendance sheet for the date.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user cannot view attendance for this group.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s group.')]
    #[ResponseFromFile('.scribe/responses/training-groups/attendance-date-validation-422.json', 422, description: 'The date must use `Y-m-d`.')]
    public function index(ListTrainingAttendanceRequest $request, int $group, ListTrainingAttendanceAction $action): AnonymousResourceCollection
    {
        $model = TrainingGroup::query()->findOrFail($group);

        return TrainingAttendanceResource::collection(
            collect($action->execute($model, $request->string('date')->toString())),
        );
    }

    #[Endpoint(
        'Record training attendance',
        'Record or update attendance for 1 to 200 current group members. The operation is all-or-nothing, duplicate player ids are rejected, and future dates are not allowed. The response is the updated attendance sheet. Permission: `attendance.record`; a Coach can only record attendance for groups they coach.'
    )]
    #[ResponseFromFile('.scribe/responses/training-groups/attendance-recorded-200.json', 200, description: 'The attendance sheet after recording.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user cannot record attendance for this group.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s group.')]
    #[ResponseFromFile('.scribe/responses/training-groups/attendance-record-validation-422.json', 422, description: 'A record has an invalid status or the request body is invalid.')]
    #[ResponseFromFile('.scribe/responses/training-groups/attendance-date-in-future-422.json', 422, description: 'The attendance date is in the future.')]
    #[ResponseFromFile('.scribe/responses/training-groups/group-inactive-422.json', 422, description: 'The group is inactive.')]
    #[ResponseFromFile('.scribe/responses/training-groups/attendance-player-not-in-group-422.json', 422, description: 'A player is not a current member of the group.')]
    public function store(
        RecordAttendanceRequest $request,
        int $group,
        RecordTrainingAttendanceAction $record,
        ListTrainingAttendanceAction $list,
    ): AnonymousResourceCollection {
        $user = $request->user();
        abort_if($user === null, 401);

        $model = TrainingGroup::query()->findOrFail($group);
        $date = $request->string('date')->toString();

        $record->execute($model, new RecordAttendanceData(
            recordedBy: $user->id,
            date: $date,
            records: $request->attendanceRecords(),
        ));

        return TrainingAttendanceResource::collection(collect($list->execute($model, $date)));
    }
}
