<?php

namespace App\Http\Requests\Payment;

use App\Domain\Payment\DTOs\RecordPaymentData;
use App\Domain\Payment\Enums\PaymentMethod;
use App\Domain\Payment\Models\Payment;
use App\Domain\PlayerSubscription\Models\PlayerSubscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RecordPaymentRequest extends FormRequest
{
    /**
     * For an unknown (or other club's) subscription this returns true so the controller
     * answers 404. The subscription is scoped by the tenant middleware.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $subscription = PlayerSubscription::query()->find((int) $this->route('subscription'));

        return $subscription === null || Gate::forUser($user)->allows('create', Payment::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'amount_cents' => ['required', 'integer', 'min:1', 'max:100000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'reference' => ['sometimes', 'nullable', 'string', 'max:100'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Documentation for Scribe (request body).
     *
     * @return array<string, array{description: string, example?: mixed}>
     */
    public function bodyParameters(): array
    {
        return [
            'amount_cents' => [
                'description' => 'Payment amount as integer cents (1–100,000,000), not greater than the outstanding balance.',
                'example' => 25000,
            ],
            'method' => [
                'description' => 'Payment method: `cash`, `card`, `bank_transfer`, or `mobile_wallet`.',
                'example' => 'cash',
            ],
            'paid_on' => [
                'description' => 'Optional payment date in `Y-m-d` format. Defaults to today in the subscriptions timezone and cannot be in the future.',
                'example' => '2026-11-20',
            ],
            'reference' => [
                'description' => 'Optional payment reference (maximum 100 characters).',
                'example' => 'REF-EXAMPLE-001',
            ],
            'note' => [
                'description' => 'Optional note (maximum 255 characters).',
                'example' => 'Monthly dues',
            ],
        ];
    }

    public function toData(int $subscriptionId, ?int $recordedBy): RecordPaymentData
    {
        return new RecordPaymentData(
            subscriptionId: $subscriptionId,
            amountCents: $this->integer('amount_cents'),
            method: PaymentMethod::from($this->string('method')->toString()),
            paidOn: $this->filled('paid_on') ? $this->string('paid_on')->toString() : null,
            reference: $this->filled('reference') ? $this->string('reference')->toString() : null,
            note: $this->filled('note') ? $this->string('note')->toString() : null,
            recordedBy: $recordedBy,
        );
    }
}
