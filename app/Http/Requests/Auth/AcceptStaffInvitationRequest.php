<?php

namespace App\Http\Requests\Auth;

use App\Domain\Staff\DTOs\AcceptStaffInvitationData;
use Illuminate\Foundation\Http\FormRequest;

class AcceptStaffInvitationRequest extends FormRequest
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
            'token' => ['required', 'string', 'max:256'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function toDto(): AcceptStaffInvitationData
    {
        return AcceptStaffInvitationData::fromArray([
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
            'token' => [
                'description' => 'Plain token from the invitation link. It is checked against its stored SHA-256 hash.',
                'example' => 'invitation-token-from-email',
            ],
            'name' => [
                'description' => 'Full name of the invited user.',
                'example' => 'Mona Adel',
            ],
            'password' => [
                'description' => 'Password of the new account. Minimum 8 characters; must be sent together with `password_confirmation`.',
                'example' => 'secret-password',
            ],
        ];
    }
}
