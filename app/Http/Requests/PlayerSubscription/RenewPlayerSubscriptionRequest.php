<?php

namespace App\Http\Requests\PlayerSubscription;

use App\Domain\Membership\DTOs\MembershipDiscount;
use App\Domain\Membership\Enums\DiscountType;
use App\Domain\PlayerSubscription\Models\PlayerSubscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RenewPlayerSubscriptionRequest extends FormRequest
{
    /**
     * For an unknown (or other club's) subscription this returns true so the controller answers 404.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $subscription = PlayerSubscription::query()->find((int) $this->route('subscription'));

        return $subscription === null || Gate::forUser($user)->allows('renew', $subscription);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'discount' => ['sometimes', 'nullable', 'array'],
            'discount.type' => ['required_with:discount', 'string', Rule::in(['percent', 'fixed'])],
            'discount.value' => ['required_with:discount', 'integer', 'min:0'],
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
            'discount' => [
                'description' => 'Optional discount applied to the new subscription using the plan current price.',
                'example' => [
                    'type' => 'percent',
                    'value' => 10,
                ],
            ],
            'discount.type' => [
                'description' => 'Discount type: `percent` (value from 0 to 100) or `fixed` (value in cents, not greater than the plan price).',
                'example' => 'percent',
            ],
            'discount.value' => [
                'description' => 'Integer percent or fixed discount in cents, according to `discount.type`. Invalid values return `422 membership_plan.discount_invalid`.',
                'example' => 10,
            ],
        ];
    }

    public function toDiscount(): ?MembershipDiscount
    {
        if (! $this->filled('discount.type')) {
            return null;
        }

        $type = DiscountType::from($this->string('discount.type')->toString());
        $value = $this->integer('discount.value');

        return $type === DiscountType::Percent
            ? MembershipDiscount::percent($value)
            : MembershipDiscount::fixed($value);
    }
}
