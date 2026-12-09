<?php

namespace App\Http\Requests\Training;

use App\Domain\Training\DTOs\AttendanceRecordData;
use App\Domain\Training\Enums\AttendanceStatus;
use App\Domain\Training\Models\TrainingGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RecordAttendanceRequest extends FormRequest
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

        return $group === null || Gate::forUser($user)->allows('recordAttendance', $group);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'records' => ['required', 'array', 'min:1', 'max:200'],
            'records.*.player_id' => ['required', 'integer', 'distinct'],
            'records.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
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
            'date' => [
                'description' => 'Sheet date as `Y-m-d`. A future date is rejected (`422 attendance.date_in_future`).',
                'example' => '2026-02-10',
            ],
            'records' => [
                'description' => '1 to 200 records, each player once. The write is all or nothing; every player must be a member of the group (`422 attendance.player_not_in_group`).',
                'example' => [
                    [
                        'player_id' => 15,
                        'status' => 'present',
                    ],
                    [
                        'player_id' => 18,
                        'status' => 'absent',
                    ],
                ],
            ],
            'records.*.player_id' => [
                'description' => 'Id of a current member of this group.',
                'example' => 15,
            ],
            'records.*.status' => [
                'description' => '`present`, `absent` or `excused`.',
                'example' => 'present',
            ],
        ];
    }

    /**
     * @return list<AttendanceRecordData>
     */
    public function attendanceRecords(): array
    {
        return collect($this->input('records', []))
            ->map(fn (array $record) => new AttendanceRecordData(
                (int) $record['player_id'],
                AttendanceStatus::from((string) $record['status']),
            ))
            ->values()
            ->all();
    }
}
