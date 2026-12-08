<?php

namespace App\Http\Requests\Staff;

use App\Domain\Auth\Enums\RoleName;
use App\Domain\Staff\DTOs\InviteStaffData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteStaffRequest extends FormRequest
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
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', 'string', Rule::enum(RoleName::class)],
        ];
    }

    public function toDto(): InviteStaffData
    {
        return InviteStaffData::fromArray([
            ...$this->validated(),
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * Documentation for Scribe (request body).
     *
     * @return array<string, array{description: string, example?: mixed}>
     */
    public function bodyParameters(): array
    {
        return [
            'email' => [
                'description' => 'Email of the invitee. It must not be registered yet, and the same email cannot already have a live pending invitation.',
                'example' => 'mona.adel@example.com',
            ],
            'role' => [
                'description' => 'Role assigned on acceptance: `coach`, `staff` or `referee`. The Owner role cannot be invited.',
                'example' => 'coach',
            ],
        ];
    }
}
