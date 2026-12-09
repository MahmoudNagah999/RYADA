<?php

namespace App\Http\Requests\Club;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClubProfileRequest extends FormRequest
{
    /**
     * Authorization happens in the controller against the Club model (ClubPolicy).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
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
            'name' => [
                'description' => 'Club display name. It replaces the current name; the slug never changes.',
                'example' => 'Nile Sports Club',
            ],
            'contact_email' => [
                'description' => 'Contact email. Send `null` to clear it.',
                'example' => 'info@example.com',
            ],
            'contact_phone' => [
                'description' => 'Contact phone, 8 to 15 digits with an optional leading `+`. Send `null` to clear it.',
                'example' => '+201000000000',
            ],
            'city' => [
                'description' => 'City. Send `null` to clear it.',
                'example' => 'Cairo',
            ],
            'address' => [
                'description' => 'Street address. Send `null` to clear it.',
                'example' => '12 Nile Street, Maadi',
            ],
        ];
    }
}
