<?php

namespace App\Http\Controllers\Api\V1\Membership;

use App\Domain\Membership\Actions\CreateMembershipPlanAction;
use App\Domain\Membership\Actions\ListMembershipPlansAction;
use App\Domain\Membership\Actions\UpdateMembershipPlanAction;
use App\Domain\Membership\DTOs\CreateMembershipPlanData;
use App\Domain\Membership\DTOs\UpdateMembershipPlanData;
use App\Domain\Membership\Models\MembershipPlan;
use App\Http\Requests\Membership\ListMembershipPlansRequest;
use App\Http\Requests\Membership\StoreMembershipPlanRequest;
use App\Http\Requests\Membership\UpdateMembershipPlanRequest;
use App\Http\Resources\MembershipPlanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Membership plans',
    'Club-defined membership plans per sport. Reading needs `membership_plans.view` (Owner, Staff, Coach); writing needs `membership_plans.manage` (Owner, Staff); Referee has no access. Plans have no delete: deactivate them with `is_active`. A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
)]
class MembershipPlanController
{
    #[Endpoint(
        'List membership plans',
        'Return the club plans, sorted by sport and name. No pagination. Filter with `sport_id` and `is_active`. Permission: `membership_plans.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/membership-plans/index-200.json', 200, description: 'The membership plans of the club.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `membership_plans.view`.')]
    public function index(ListMembershipPlansRequest $request, ListMembershipPlansAction $action): AnonymousResourceCollection
    {
        $plans = $action->execute(
            $request->has('sport_id') ? $request->integer('sport_id') : null,
            $request->has('is_active') ? $request->boolean('is_active') : null,
        );

        return MembershipPlanResource::collection($plans);
    }

    #[Endpoint(
        'Create a membership plan',
        'Create a plan for a sport the club offers and that is active (`422 membership_plan.sport_not_offered`, `422 sport.inactive`). The name is unique per sport (`422 membership_plan.name_taken`). Permission: `membership_plans.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/membership-plans/store-201.json', 201, description: 'The created plan.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `membership_plans.manage`.')]
    #[ResponseFromFile('.scribe/responses/membership-plans/plan-422.json', 422, description: 'The sport is not offered or inactive, the name is taken, or validation failed.')]
    public function store(StoreMembershipPlanRequest $request, CreateMembershipPlanAction $action): JsonResponse
    {
        $plan = $action->execute(new CreateMembershipPlanData(
            sportId: $request->integer('sport_id'),
            name: $request->string('name')->toString(),
            priceCents: $request->integer('price_cents'),
            durationMonths: $request->integer('duration_months'),
            isActive: $request->has('is_active') ? $request->boolean('is_active') : true,
        ));

        return (new MembershipPlanResource($plan->load('sport')))
            ->response()
            ->setStatusCode(201);
    }

    #[Endpoint(
        'Get a membership plan',
        'Return one plan of the club. An id that belongs to another club is `404`. Permission: `membership_plans.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/membership-plans/show-200.json', 200, description: 'The plan.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `membership_plans.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s plan.')]
    public function show(Request $request, int $plan): MembershipPlanResource
    {
        $model = MembershipPlan::query()->with('sport')->findOrFail($plan);
        Gate::authorize('view', $model);

        return new MembershipPlanResource($model);
    }

    #[Endpoint(
        'Update a membership plan',
        'Replace `name`, `price_cents`, `duration_months` and `is_active`. The sport never changes (`sport_id` is `prohibited`). Editing a plan never changes existing subscriptions, which snapshot price, currency and duration. An id that belongs to another club is `404`. Permission: `membership_plans.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/membership-plans/update-200.json', 200, description: 'The updated plan.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `membership_plans.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s plan.')]
    #[ResponseFromFile('.scribe/responses/membership-plans/plan-422.json', 422, description: 'The name is taken, `sport_id` was sent, or validation failed.')]
    public function update(UpdateMembershipPlanRequest $request, int $plan, UpdateMembershipPlanAction $action): MembershipPlanResource
    {
        $model = MembershipPlan::query()->findOrFail($plan);

        $updated = $action->execute($model, new UpdateMembershipPlanData(
            name: $request->string('name')->toString(),
            priceCents: $request->integer('price_cents'),
            durationMonths: $request->integer('duration_months'),
            isActive: $request->boolean('is_active'),
        ));

        return new MembershipPlanResource($updated->load('sport'));
    }
}
