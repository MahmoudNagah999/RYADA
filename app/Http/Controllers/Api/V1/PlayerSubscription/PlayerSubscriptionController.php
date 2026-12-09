<?php

namespace App\Http\Controllers\Api\V1\PlayerSubscription;

use App\Domain\Player\Models\Player;
use App\Domain\PlayerSubscription\Actions\CancelPlayerSubscriptionAction;
use App\Domain\PlayerSubscription\Actions\ListPlayerSubscriptionsAction;
use App\Domain\PlayerSubscription\Actions\RenewPlayerSubscriptionAction;
use App\Domain\PlayerSubscription\Actions\SubscribePlayerAction;
use App\Domain\PlayerSubscription\DTOs\CancelPlayerSubscriptionData;
use App\Domain\PlayerSubscription\DTOs\RenewPlayerSubscriptionData;
use App\Domain\PlayerSubscription\DTOs\SubscribePlayerData;
use App\Domain\PlayerSubscription\Models\PlayerSubscription;
use App\Http\Requests\PlayerSubscription\CancelPlayerSubscriptionRequest;
use App\Http\Requests\PlayerSubscription\ListPlayerSubscriptionsRequest;
use App\Http\Requests\PlayerSubscription\RenewPlayerSubscriptionRequest;
use App\Http\Requests\PlayerSubscription\StorePlayerSubscriptionRequest;
use App\Http\Resources\PlayerSubscriptionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Player subscriptions',
    'Manage subscriptions to club membership plans. Reading needs `player_subscriptions.view` (Owner, Staff, Coach); creating, renewing and cancelling need `player_subscriptions.manage` (Owner, Staff). Referee has no access. Status is computed from the dates and cancellation timestamp. Amounts are integer cents; date-time values are ISO 8601 UTC. A suspended club returns `403 club.suspended`; an expired SaaS plan returns `402 subscription.expired`.'
)]
class PlayerSubscriptionController
{
    #[Endpoint(
        "List a player's subscriptions",
        'Return the current club player subscriptions, paginated and sorted by the selected sort (default `-starts_on`). The player comes from the path; `player_id` is only a filter on `GET /player-subscriptions`. Permission: `player_subscriptions.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/player-list-200.json', 200, description: 'The player subscriptions page.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `player_subscriptions.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s player.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/query-validation-422.json', 422, description: 'A query filter has an invalid value.')]
    public function indexForPlayer(
        ListPlayerSubscriptionsRequest $request,
        int $player,
        ListPlayerSubscriptionsAction $action,
    ): AnonymousResourceCollection {
        $model = Player::query()->findOrFail($player);

        return PlayerSubscriptionResource::collection($action->execute($request->toData($model->id)));
    }

    #[Endpoint(
        'Subscribe a player to a membership plan',
        'Create a subscription for a player in this club. The plan must be active and its sport must be one the player is enrolled in. A non-cancelled overlapping subscription to the same plan is rejected. Price, currency and duration are snapshotted; the end date is exclusive. A plan id from another club fails validation with `422`. Permission: `player_subscriptions.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/create-201.json', 201, description: 'The created subscription with its price snapshot.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `player_subscriptions.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s player.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/validation-422.json', 422, description: 'The request is invalid, including a membership plan id outside this club.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/plan-inactive-422.json', 422, description: 'The membership plan is inactive.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/player-not-enrolled-422.json', 422, description: 'The player is not enrolled in the plan sport.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/overlap-422.json', 422, description: 'The player already has an overlapping subscription to this plan.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/discount-invalid-422.json', 422, description: 'The discount is invalid for the plan price.')]
    public function store(
        StorePlayerSubscriptionRequest $request,
        int $player,
        SubscribePlayerAction $action,
    ): JsonResponse {
        $model = Player::query()->findOrFail($player);

        $subscription = $action->execute(new SubscribePlayerData(
            playerId: $model->id,
            membershipPlanId: $request->integer('membership_plan_id'),
            startsOn: $request->filled('starts_on') ? $request->string('starts_on')->toString() : null,
            discount: $request->toDiscount(),
        ));

        return (new PlayerSubscriptionResource($subscription->load('membershipPlan.sport')))
            ->response()
            ->setStatusCode(201);
    }

    #[Endpoint(
        'List player subscriptions',
        'Return current club subscriptions, paginated with a default page size of 25 (maximum 100). Supports filters for player, membership plan and computed status, plus sort by `starts_on`, `ends_on` or `created_at`. Permission: `player_subscriptions.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/list-200.json', 200, description: 'The subscriptions page.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `player_subscriptions.view`.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/query-validation-422.json', 422, description: 'A query filter has an invalid value.')]
    public function index(
        ListPlayerSubscriptionsRequest $request,
        ListPlayerSubscriptionsAction $action,
    ): AnonymousResourceCollection {
        return PlayerSubscriptionResource::collection($action->execute($request->toData()));
    }

    #[Endpoint(
        'Get a player subscription',
        'Return one subscription from the current club, including its price snapshot and membership plan. An id from another club is `404`. Permission: `player_subscriptions.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/show-200.json', 200, description: 'The subscription.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `player_subscriptions.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s subscription.')]
    public function show(Request $request, int $subscription): PlayerSubscriptionResource
    {
        $model = PlayerSubscription::query()->with('membershipPlan.sport')->findOrFail($subscription);

        Gate::authorize('view', $model);

        return new PlayerSubscriptionResource($model);
    }

    #[Endpoint(
        'Renew a player subscription',
        'Create a new subscription using the plan current price, currency and duration. Its start date is the later of the previous end date and today; the previous subscription remains unchanged. Cancelled subscriptions cannot be renewed. Permission: `player_subscriptions.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/renew-201.json', 201, description: 'The new subscription linked to the previous one.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `player_subscriptions.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s subscription.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/cancelled-renew-422.json', 422, description: 'A cancelled subscription cannot be renewed.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/plan-inactive-422.json', 422, description: 'The membership plan is inactive.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/player-not-enrolled-422.json', 422, description: 'The player is not enrolled in the plan sport.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/overlap-422.json', 422, description: 'The renewed period overlaps another subscription to this plan.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/discount-invalid-422.json', 422, description: 'The discount is invalid for the plan price.')]
    public function renew(
        RenewPlayerSubscriptionRequest $request,
        int $subscription,
        RenewPlayerSubscriptionAction $action,
    ): JsonResponse {
        $model = PlayerSubscription::query()->findOrFail($subscription);

        $renewed = $action->execute($model, new RenewPlayerSubscriptionData($request->toDiscount()));

        return (new PlayerSubscriptionResource($renewed->load('membershipPlan.sport')))
            ->response()
            ->setStatusCode(201);
    }

    #[Endpoint(
        'Cancel a player subscription',
        'Cancel an active subscription, including one that has not started yet. Expired subscriptions cannot be cancelled; cancelling an already cancelled subscription is also rejected. Permission: `player_subscriptions.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/cancel-200.json', 200, description: 'The cancelled subscription.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `player_subscriptions.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club\'s subscription.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/already-cancelled-422.json', 422, description: 'The subscription is already cancelled.')]
    #[ResponseFromFile('.scribe/responses/player-subscriptions/not-cancellable-422.json', 422, description: 'Only an active subscription can be cancelled.')]
    public function cancel(
        CancelPlayerSubscriptionRequest $request,
        int $subscription,
        CancelPlayerSubscriptionAction $action,
    ): PlayerSubscriptionResource {
        $user = $request->user();
        abort_if($user === null, 401);

        $model = PlayerSubscription::query()->findOrFail($subscription);

        $cancelled = $action->execute($model, new CancelPlayerSubscriptionData($user->id));

        return new PlayerSubscriptionResource($cancelled->load('membershipPlan.sport'));
    }
}
