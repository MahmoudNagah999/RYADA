<?php

namespace App\Http\Requests\Training;

use App\Domain\Training\Models\TrainingGroup;
use Illuminate\Support\Facades\Gate;

class StoreTrainingGroupRequest extends TrainingGroupFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && Gate::forUser($user)->allows('create', TrainingGroup::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->sharedRules(), [
            'sport_id' => ['required', 'integer', 'exists:sports,id'],
            'is_active' => ['sometimes', 'boolean'],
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
            ...parent::bodyParameters(),
            'sport_id' => [
                'description' => 'Id of a sport the club offers and that is active (`422 training_group.sport_not_offered`, `422 sport.inactive`).',
                'example' => 3,
            ],
            'is_active' => [
                'description' => 'Whether the group is active. Defaults to `true`.',
                'example' => true,
            ],
        ];
    }
}
