<?php

namespace App\Http\Requests\Auth;

use App\Domain\Auth\DTOs\LoginData;
use App\Domain\Auth\Enums\TokenAbility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoginRequest extends FormRequest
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
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:255'],
            'abilities' => ['sometimes', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::enum(TokenAbility::class)],
        ];
    }

    public function toDto(): LoginData
    {
        /** @var array<int, string> $abilities */
        $abilities = $this->input('abilities', ['*']);

        return new LoginData(
            email: $this->string('email')->toString(),
            password: $this->string('password')->toString(),
            deviceName: $this->string('device_name', 'api')->toString(),
            abilities: $abilities,
        );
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
                'description' => 'Email address of the account.',
                'example' => 'owner@example.com',
            ],
            'password' => [
                'description' => 'Account password.',
                'example' => 'secret-password',
            ],
            'device_name' => [
                'description' => 'Label of the client device, used to name the token. Defaults to `api`.',
                'example' => 'mobile-app',
            ],
            'abilities' => [
                'description' => 'Optional list of token abilities: `read`, `write` or both. Omit it for a full-access token (`*`).',
                'example' => ['read'],
            ],
            'abilities.*' => [
                'description' => 'One token ability: `read` or `write`.',
                'example' => 'read',
            ],
        ];
    }
}
