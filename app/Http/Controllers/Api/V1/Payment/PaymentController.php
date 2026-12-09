<?php

namespace App\Http\Controllers\Api\V1\Payment;

use App\Domain\Payment\Actions\GetSubscriptionBalanceAction;
use App\Domain\Payment\Actions\ListPaymentsAction;
use App\Domain\Payment\Actions\RecordPaymentAction;
use App\Domain\Payment\Actions\RefundPaymentAction;
use App\Domain\Payment\Actions\VoidPaymentAction;
use App\Domain\Payment\DTOs\PaymentReceiptData;
use App\Domain\Payment\Models\Payment;
use App\Domain\PlayerSubscription\Models\PlayerSubscription;
use App\Http\Requests\Payment\ListPaymentsRequest;
use App\Http\Requests\Payment\RecordPaymentRequest;
use App\Http\Requests\Payment\RefundPaymentRequest;
use App\Http\Requests\Payment\VoidPaymentRequest;
use App\Http\Resources\PaymentReceiptResource;
use App\Http\Resources\PaymentRefundResource;
use App\Http\Resources\PaymentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\ResponseFromFile;

#[Group(
    'Payments',
    'Manage subscription payments and refunds. Viewing requires `payments.view`; recording and voiding require `payments.manage`; refunds require `payments.refund`. Owners have all permissions; Staff cannot refund; Coaches and Referees have no access. Amounts are integer cents and dates are `Y-m-d` in the subscriptions timezone. Suspended clubs receive `403 club.suspended`; expired club plans receive `402 subscription.expired`.'
)]
class PaymentController
{
    #[Endpoint(
        'List payments for a subscription',
        'Return the current club subscription payments, newest first, including voided payments and refund details. A subscription from another club returns `404`. Requires `payments.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/payments/list-200.json', 200, description: 'The subscription payment records.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `payments.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club subscription.')]
    public function index(
        ListPaymentsRequest $request,
        int $subscription,
        ListPaymentsAction $action,
    ): AnonymousResourceCollection {
        $model = PlayerSubscription::query()->findOrFail($subscription);

        return PaymentResource::collection($action->execute($model));
    }

    #[Endpoint(
        'Record a payment',
        'Record a payment in integer cents. The amount cannot exceed the subscription outstanding balance. `paid_on` defaults to today in the subscriptions timezone and cannot be in the future. Expired subscriptions may receive payments, but cancelled subscriptions may not. Requires `payments.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/payments/record-201.json', 201, description: 'The recorded payment and receipt number.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `payments.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club subscription.')]
    #[ResponseFromFile('.scribe/responses/payments/record-validation-422.json', 422, description: 'A request field is invalid.')]
    #[ResponseFromFile('.scribe/responses/payments/subscription-cancelled-422.json', 422, description: 'The subscription is cancelled.')]
    #[ResponseFromFile('.scribe/responses/payments/exceeds-outstanding-422.json', 422, description: 'The amount exceeds the outstanding balance.')]
    #[ResponseFromFile('.scribe/responses/payments/date-in-future-422.json', 422, description: 'The payment date is in the future.')]
    public function store(
        RecordPaymentRequest $request,
        int $subscription,
        RecordPaymentAction $action,
    ): JsonResponse {
        $user = $request->user();
        abort_if($user === null, 401);

        $model = PlayerSubscription::query()->findOrFail($subscription);

        $payment = $action->execute($request->toData($model->id, $user->id));

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(201);
    }

    #[Endpoint(
        'Get a payment receipt',
        'Return the receipt, club and player details, subscription snapshot, and current balance. A payment from another club returns `404`. Requires `payments.view`.'
    )]
    #[ResponseFromFile('.scribe/responses/payments/receipt-200.json', 200, description: 'The payment receipt.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `payments.view`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club payment.')]
    public function receipt(
        Request $request,
        int $payment,
        GetSubscriptionBalanceAction $balanceAction,
    ): PaymentReceiptResource {
        $model = Payment::query()
            ->with(['subscription.player', 'subscription.membershipPlan', 'subscription.club'])
            ->findOrFail($payment);

        Gate::authorize('view', $model);

        return new PaymentReceiptResource(
            new PaymentReceiptData($model, $balanceAction->execute($model->subscription)),
        );
    }

    #[Endpoint(
        'Void a payment',
        'Mark a payment as voided without deleting or changing its original amount. A payment can only be voided once and cannot be voided after any refund. Requires `payments.manage`.'
    )]
    #[ResponseFromFile('.scribe/responses/payments/void-200.json', 200, description: 'The voided payment.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `payments.manage`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club payment.')]
    #[ResponseFromFile('.scribe/responses/payments/void-validation-422.json', 422, description: 'A request field is invalid.')]
    #[ResponseFromFile('.scribe/responses/payments/already-voided-422.json', 422, description: 'The payment is already voided.')]
    #[ResponseFromFile('.scribe/responses/payments/void-has-refunds-422.json', 422, description: 'A payment with refunds cannot be voided.')]
    public function void(
        VoidPaymentRequest $request,
        int $payment,
        VoidPaymentAction $action,
    ): PaymentResource {
        $user = $request->user();
        abort_if($user === null, 401);

        $model = Payment::query()->findOrFail($payment);

        $voided = $action->execute($request->toData($model->id, $user->id));

        return new PaymentResource($voided->load('refunds'));
    }

    #[Endpoint(
        'Refund a payment',
        'Create an immutable refund in integer cents. The payment must not be voided, and the total refunded amount cannot exceed the payment amount. `refunded_on` defaults to today in the subscriptions timezone and cannot be in the future. Requires `payments.refund`.'
    )]
    #[ResponseFromFile('.scribe/responses/payments/refund-201.json', 201, description: 'The created refund record.')]
    #[ResponseFromFile('.scribe/responses/errors/unauthorized-401.json', 401, description: 'Missing or invalid token.')]
    #[ResponseFromFile('.scribe/responses/errors/forbidden-403.json', 403, description: 'The user lacks `payments.refund`.')]
    #[ResponseFromFile('.scribe/responses/errors/not-found-404.json', 404, description: 'Unknown or other club payment.')]
    #[ResponseFromFile('.scribe/responses/payments/refund-validation-422.json', 422, description: 'A request field is invalid.')]
    #[ResponseFromFile('.scribe/responses/payments/payment-voided-422.json', 422, description: 'A voided payment cannot be refunded.')]
    #[ResponseFromFile('.scribe/responses/payments/refund-exceeds-payment-422.json', 422, description: 'The refund exceeds the remaining refundable amount.')]
    #[ResponseFromFile('.scribe/responses/payments/date-in-future-422.json', 422, description: 'The refund date is in the future.')]
    public function refund(
        RefundPaymentRequest $request,
        int $payment,
        RefundPaymentAction $action,
    ): JsonResponse {
        $user = $request->user();
        abort_if($user === null, 401);

        $model = Payment::query()->findOrFail($payment);

        $refund = $action->execute($request->toData($model->id, $user->id));

        return (new PaymentRefundResource($refund))
            ->response()
            ->setStatusCode(201);
    }
}
