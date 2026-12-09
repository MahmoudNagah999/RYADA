<?php

namespace App\Http\Controllers\Api\V1\Payment;

use App\Domain\Payment\Actions\ListDueSubscriptionsAction;
use App\Http\Requests\Payment\ListDueSubscriptionsRequest;
use App\Http\Resources\DueSubscriptionResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Payments',
    'Manage subscription payments and refunds. Viewing requires `payments.view`; recording and voiding require `payments.manage`; refunds require `payments.refund`. Owners have all permissions; Staff cannot refund; Coaches and Referees have no access. Amounts are integer cents and dates are `Y-m-d` in the subscriptions timezone. Suspended clubs receive `403 club.suspended`; expired club plans receive `402 subscription.expired`.'
)]
class DueSubscriptionController
{
    #[Endpoint(
        'List subscriptions due for payment',
        'Return current club subscriptions that are expiring within the selected window, unpaid, or both (`type=all`, the default). Cancelled subscriptions are excluded. Results are ordered by end date; `expiring_within_days` defaults to 7 and `per_page` defaults to 25 (capped at 100). Requires `payments.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/payments/due-list-200.json', 200, description: 'The due subscriptions page with payment balances.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `payments.view`.')]
    #[ResponseFromFile('.scribe/responses/payments/query-validation-422.json', 422, description: 'A query filter is invalid.')]
    public function index(
        ListDueSubscriptionsRequest $request,
        ListDueSubscriptionsAction $action,
    ): AnonymousResourceCollection {
        return DueSubscriptionResource::collection($action->execute($request->toData()));
    }
}
