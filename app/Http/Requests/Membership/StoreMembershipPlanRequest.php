<?php

namespace App\Http\Requests\Membership;

use App\Domain\Membership\Models\MembershipPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreMembershipPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('create', MembershipPlan::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'sport_id' => ['required', 'integer', 'exists:sports,id'],
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:100000000'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:60'],
            'is_active' => ['sometimes', 'boolean'],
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
            'sport_id' => [
                'description' => 'Id of a sport the club offers and that is active. The name is unique per sport.',
                'example' => 3,
            ],
            'name' => [
                'description' => 'Plan name, unique per sport within the club.',
                'example' => 'Monthly Karate',
            ],
            'price_cents' => [
                'description' => 'Price in integer cents (0 to 100,000,000). EGP only for now.',
                'example' => 50000,
            ],
            'duration_months' => [
                'description' => 'Duration in months (1 to 60).',
                'example' => 1,
            ],
            'is_active' => [
                'description' => 'Whether the plan can be subscribed to. Defaults to `true`.',
                'example' => true,
            ],
        ];
    }
}
