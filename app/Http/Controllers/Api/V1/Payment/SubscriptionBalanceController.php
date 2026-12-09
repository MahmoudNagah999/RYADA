<?php

namespace App\Http\Controllers\Api\V1\Payment;

use App\Domain\Payment\Actions\GetSubscriptionBalanceAction;
use App\Domain\Payment\Models\Payment;
use App\Domain\PlayerSubscription\Models\PlayerSubscription;
use App\Http\Resources\SubscriptionBalanceResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Payments',
    'Manage subscription payments and refunds. Viewing requires `payments.view`; recording and voiding require `payments.manage`; refunds require `payments.refund`. Owners have all permissions; Staff cannot refund; Coaches and Referees have no access. Amounts are integer cents and dates are `Y-m-d` in the subscriptions timezone. Suspended clubs receive `403 club.suspended`; expired club plans receive `402 subscription.expired`.'
)]
class SubscriptionBalanceController
{
    #[Endpoint(
        'Get a subscription balance',
        'Return the subscription total, recorded payments, refunds, net paid amount, outstanding amount, and computed payment status. A subscription from another club returns `404`. Requires `payments.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/payments/balance-200.json', 200, description: 'The subscription balance.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `payments.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club subscription.')]
    public function show(
        Request $request,
        int $subscription,
        GetSubscriptionBalanceAction $action,
    ): SubscriptionBalanceResource {
        $model = PlayerSubscription::query()->findOrFail($subscription);

        Gate::authorize('viewAny', Payment::class);

        return new SubscriptionBalanceResource($action->execute($model));
    }
}
