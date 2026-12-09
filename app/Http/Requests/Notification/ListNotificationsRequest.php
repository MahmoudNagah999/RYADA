<?php

namespace App\Http\Requests\Notification;

use App\Domain\Notification\DTOs\ListUserNotificationsData;
use Illuminate\Foundation\Http\FormRequest;

class ListNotificationsRequest extends FormRequest
{
    private const DEFAULT_PER_PAGE = 25;

    private const MAX_PER_PAGE = 100;

    /**
     * The relation always scopes every query to the authenticated user, so anyone
     * with a valid token may list their own bell.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'unread' => ['sometimes', 'boolean'],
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
            'unread' => [
                'description' => 'Set to `true` to return only unread notifications.',
                'example' => true,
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

    public function toData(): ListUserNotificationsData
    {
        return new ListUserNotificationsData(
            unreadOnly: $this->boolean('unread'),
            perPage: min($this->integer('per_page', self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE),
        );
    }
}
