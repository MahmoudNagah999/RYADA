<?php

namespace App\Http\Requests\Training;

use App\Domain\Training\Models\TrainingGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ListTrainingGroupsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('viewAny', TrainingGroup::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'sport_id' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Documentation for Scribe (query string, not body).
     *
     * @return array<string, array{description: string, example?: mixed}>
     */
    public function queryParameters(): array
    {
        return [
            'sport_id' => [
                'description' => 'Only groups of this sport.',
                'example' => 3,
            ],
            'is_active' => [
                'description' => 'Filter by active flag: `1`/`0` (also accepts `true`/`false`).',
                'example' => true,
            ],
        ];
    }
}
