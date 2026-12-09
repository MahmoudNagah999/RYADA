<?php

namespace App\Http\Requests\Payment;

use App\Domain\Payment\DTOs\ListDueSubscriptionsData;
use App\Domain\Payment\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ListDueSubscriptionsRequest extends FormRequest
{
    private const DEFAULT_PER_PAGE = 25;

    private const MAX_PER_PAGE = 100;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('viewAny', Payment::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'string', Rule::in(['expiring', 'unpaid', 'all'])],
            'expiring_within_days' => ['sometimes', 'integer', 'min:0', 'max:60'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * Documentation for Scribe (query string).
     *
     * @return array<string, array{description: string, example?: mixed}>
     */
    public function queryParameters(): array
    {
        return [
            'type' => [
                'description' => 'Which subscriptions to include: `expiring`, `unpaid`, or `all` (default).',
                'example' => 'expiring',
            ],
            'expiring_within_days' => [
                'description' => 'For expiring subscriptions, include end dates within this many days from today (0–60; default 7).',
                'example' => 7,
            ],
            'per_page' => [
                'description' => 'Results per page (default 25, maximum 100).',
                'example' => 25,
            ],
            'page' => [
                'description' => 'Page number, starting at 1.',
                'example' => 1,
            ],
        ];
    }

    public function toData(): ListDueSubscriptionsData
    {
        return new ListDueSubscriptionsData(
            type: $this->string('type', 'all')->toString(),
            expiringWithinDays: $this->integer('expiring_within_days', 7),
            perPage: min($this->integer('per_page', self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE),
            page: $this->integer('page', 1),
        );
    }
}
