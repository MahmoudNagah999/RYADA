<?php

namespace App\Http\Requests\Staff;

use App\Domain\Auth\Enums\RoleName;
use App\Domain\Staff\DTOs\ListStaffData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'role' => ['sometimes', 'string', Rule::enum(RoleName::class)],
            'search' => ['sometimes', 'string', 'max:255'],
            'sort' => ['sometimes', 'string', Rule::in(['name', 'email', 'created_at'])],
            'direction' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toDto(): ListStaffData
    {
        return ListStaffData::fromArray($this->validated());
    }

    /**
     * Documentation for Scribe (query string, not body).
     *
     * @return array<string, array{description: string, example?: mixed}>
     */
    public function queryParameters(): array
    {
        return [
            'role' => [
                'description' => 'Only users with this role: `owner`, `coach`, `staff` or `referee`.',
                'example' => 'coach',
            ],
            'search' => [
                'description' => 'Partial match on the name or the email.',
                'example' => 'mona',
            ],
            'sort' => [
                'description' => 'Sort column: `name`, `email` or `created_at`. Default `name`.',
                'example' => 'name',
            ],
            'direction' => [
                'description' => 'Sort direction: `asc` or `desc`. Default `asc`.',
                'example' => 'asc',
            ],
            'per_page' => [
                'description' => 'Page size (default 25, max 100).',
                'example' => 25,
            ],
            'page' => [
                'description' => 'Page number.',
                'example' => 1,
            ],
        ];
    }
}
