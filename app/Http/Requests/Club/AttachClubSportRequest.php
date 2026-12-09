<?php

namespace App\Http\Requests\Club;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AttachClubSportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->club !== null && Gate::forUser($user)->allows('update', $user->club);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'sport_id' => ['required', 'integer', 'exists:sports,id'],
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
                'description' => 'Id of a sport from `GET /sports`. Attaching an already attached sport returns `200` with the existing row instead of creating a duplicate.',
                'example' => 3,
            ],
        ];
    }
}
