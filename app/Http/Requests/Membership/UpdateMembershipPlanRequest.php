<?php

namespace App\Http\Requests\Membership;

use App\Domain\Membership\Models\MembershipPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateMembershipPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $plan = MembershipPlan::query()->find((int) $this->route('plan'));

        // Unknown (or other-club) plan: let the controller answer 404.
        return $user !== null && ($plan === null || Gate::forUser($user)->allows('update', $plan));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'sport_id' => ['prohibited'],
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:100000000'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:60'],
            'is_active' => ['required', 'boolean'],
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
                'description' => 'Not allowed on update; the sport of a plan never changes. Sending it fails validation.',
            ],
            'name' => [
                'description' => 'Plan name, unique per sport within the club.',
                'example' => 'Monthly Karate',
            ],
            'price_cents' => [
                'description' => 'Price in integer cents (0 to 100,000,000).',
                'example' => 60000,
            ],
            'duration_months' => [
                'description' => 'Duration in months (1 to 60).',
                'example' => 1,
            ],
            'is_active' => [
                'description' => 'Whether the plan can be subscribed to.',
                'example' => true,
            ],
        ];
    }
}
