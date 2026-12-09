<?php

namespace App\Http\Requests\Training;

use App\Domain\Training\Models\TrainingGroup;
use Illuminate\Support\Facades\Gate;

class UpdateTrainingGroupRequest extends TrainingGroupFormRequest
{
    /**
     * For an unknown (or other club's) group this returns true so the controller answers 404.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $group = TrainingGroup::query()->find((int) $this->route('group'));

        return $group === null || Gate::forUser($user)->allows('update', $group);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->sharedRules(), [
            'sport_id' => ['prohibited'],
            'is_active' => ['required', 'boolean'],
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
                'description' => 'Not allowed on update; the sport of a group never changes.',
                'example' => 3,
            ],
            'is_active' => [
                'description' => 'Whether the group is active.',
                'example' => true,
            ],
        ];
    }
}
