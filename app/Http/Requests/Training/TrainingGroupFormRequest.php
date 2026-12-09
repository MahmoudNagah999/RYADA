<?php

namespace App\Http\Requests\Training;

use App\Domain\Training\DTOs\ScheduleSlotData;
use App\Domain\Training\Enums\DayOfWeek;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class TrainingGroupFormRequest extends FormRequest
{
    /**
     * Documentation for Scribe (request body).
     *
     * @return array<string, array{description: string, example?: mixed}>
     */
    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Group name, unique per sport within the club (`training_group.name_taken`).',
                'example' => 'Karate Beginners',
            ],
            'coach_id' => [
                'description' => 'Optional user id of the coach. The user must be a Coach in this club (`training_group.coach_invalid`).',
                'example' => 4,
            ],
            'schedules' => [
                'description' => 'Required weekly schedule array (0 to 21 slots). On `PUT` it replaces the whole schedule. Day 0 is Sunday and 6 is Saturday. Each slot must end after it starts and same-day slots must not overlap.',
                'example' => [
                    [
                        'day_of_week' => 1,
                        'start_time' => '16:00',
                        'end_time' => '17:30',
                    ],
                ],
            ],
            'schedules.*.day_of_week' => [
                'description' => 'Day of week: 0 is Sunday through 6 for Saturday.',
                'example' => 1,
            ],
            'schedules.*.start_time' => [
                'description' => 'Slot start time in `H:i` format.',
                'example' => '16:00',
            ],
            'schedules.*.end_time' => [
                'description' => 'Slot end time in `H:i` format; it must be after the start time.',
                'example' => '17:30',
            ],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function sharedRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'coach_id' => ['nullable', 'integer'],
            'schedules' => ['present', 'array', 'max:21'],
            'schedules.*.day_of_week' => ['required', 'integer', Rule::enum(DayOfWeek::class)],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * @return list<ScheduleSlotData>
     */
    public function scheduleSlots(): array
    {
        return collect($this->input('schedules', []))
            ->map(fn (array $slot) => new ScheduleSlotData(
                (int) $slot['day_of_week'],
                (string) $slot['start_time'],
                (string) $slot['end_time'],
            ))
            ->values()
            ->all();
    }

    public function coachId(): ?int
    {
        return $this->filled('coach_id') ? $this->integer('coach_id') : null;
    }
}
