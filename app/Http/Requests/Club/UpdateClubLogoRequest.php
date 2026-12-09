<?php

namespace App\Http\Requests\Club;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClubLogoRequest extends FormRequest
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
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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
            'logo' => [
                'description' => 'Logo image as a multipart file named `logo`: jpg, jpeg, png or webp, max 2 MB. SVG is not accepted.',
            ],
        ];
    }
}
