<?php

namespace App\Http\Requests\Staff;

use App\Domain\Auth\Enums\RoleName;
use App\Domain\Staff\DTOs\ChangeStaffRoleData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStaffRoleRequest extends FormRequest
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
            'role' => ['required', 'string', Rule::enum(RoleName::class)],
        ];
    }

    public function toDto(): ChangeStaffRoleData
    {
        return ChangeStaffRoleData::fromArray($this->validated());
    }

    /**
     * Documentation for Scribe (request body).
     *
     * @return array<string, array{description: string, example?: mixed}>
     */
    public function bodyParameters(): array
    {
        return [
            'role' => [
                'description' => 'New role: `coach`, `staff` or `referee`. The Owner role cannot be assigned or changed here.',
                'example' => 'coach',
            ],
        ];
    }
}
